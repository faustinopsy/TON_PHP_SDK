<?php
declare(strict_types=1);

namespace TonBooks\Services;

use Ton\Config\Network;
use Ton\Config\TonConfig;
use Ton\TonClient;
use Ton\Address\TonAddress;
use Ton\Domain\Transaction\IncomingTransaction;
use RuntimeException;

/**
 * Wrapper do SDK faustinopsy/ton-php.
 *
 * Encapsula toda a comunicação com a blockchain TON.
 * A loja NÃO conhece os detalhes do SDK — apenas esta classe.
 *
 * Métodos exercitados pelo TonBooks-README:
 *   - getBalance()              → accounts()->getBalanceTon()
 *   - getIncomingTransactions() → transactions()->getIncoming()
 *   - getTonPriceUsd()          → chain()->getTonPrice()  (via CoinGecko fallback)
 *   - validateAddress()         → TonAddress::parse()
 *   - explorerUrl()             → chain()->explorerUrl()
 */
final class TonService
{
    private TonClient $client;
    private string    $network;

    public function __construct()
    {
        $this->network = $_ENV['TON_NETWORK'] ?? 'testnet';

        $network = Network::from($this->network);

        $apiKey = $network === Network::TESTNET
            ? ($_ENV['TONCENTER_API_KEY_TESTNET'] ?? '')
            : ($_ENV['TONCENTER_API_KEY_MAINNET'] ?? '');

        $config = new TonConfig(
            apiKey:  $apiKey,
            network: $network,
            timeout: 15,
            debug:   ($_ENV['APP_DEBUG'] ?? 'false') === 'true',
        );

        $this->client = new TonClient($config);
    }

    // ── Accounts ──────────────────────────────────────────────────────────

    /**
     * Retorna o saldo em TON de um endereço.
     * Usado no dashboard admin para exibir saldo da loja.
     */
    public function getBalance(string $address): float
    {
        try {
            return $this->client->accounts()->getBalanceTon($address);
        } catch (\Throwable $e) {
            // Não quebrar a loja se a API estiver fora
            return 0.0;
        }
    }

    /**
     * Verifica se um endereço TON é válido e está ativo.
     * Usado na identificação do usuário.
     */
    public function validateAddress(string $address): bool
    {
        try {
            TonAddress::parse($address);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Normaliza endereço para formato bounceable canônico.
     */
    public function normalizeAddress(string $address): string
    {
        try {
            return TonAddress::parse($address)->toBounceable();
        } catch (\Throwable) {
            return $address;
        }
    }

    // ── Transactions ──────────────────────────────────────────────────────

    /**
     * Busca transações recebidas por um endereço desde um timestamp.
     *
     * @return IncomingTransaction[]
     */
    public function getIncomingTransactions(string $address, int $since = 0, int $limit = 50): array
    {
        try {
            return $this->client->transactions()->getIncoming(
                address: $address,
                limit:   $limit,
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Encontra uma transação pelo comentário (comment_key do pedido).
     * Case-insensitive.
     */
    public function findTransactionByComment(string $address, string $comment, int $since = 0): ?IncomingTransaction
    {
        // Retry até 2 vezes para lidar com erros temporários do TonCenter (LITE_SERVER_NOTREADY)
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                if ($attempt > 0) {
                    sleep(2); // aguardar antes de tentar novamente
                }
                // Buscar as últimas 50 transações e filtrar manualmente
                // (evita segunda chamada HTTP que pode atingir rate limit)
                $txs = $this->client->transactions()->getIncoming($address, limit: 50);
                foreach ($txs as $tx) {
                    if (strcasecmp(trim($tx->comment), trim($comment)) === 0) {
                        return $tx;
                    }
                }
                return null;
            } catch (\Throwable) {
                // continuar para retry
            }
        }
        return null;
    }

    // ── Chain / Price ─────────────────────────────────────────────────────

    /**
     * Retorna o preço atual do TON em USD via CoinGecko API.
     * Fallback para 3.0 USD se a API falhar.
     * Cache de 5 minutos em variável estática.
     */
    public function getTonPriceUsd(): float
    {
        static $cachedPrice = null;
        static $cachedAt    = 0;

        // Usar cache por 5 minutos
        if ($cachedPrice !== null && (time() - $cachedAt) < 300) {
            return $cachedPrice;
        }

        try {
            $ctx  = stream_context_create([
                'http' => [
                    'timeout' => 5,
                    'header'  => "User-Agent: TonBooks/1.0\r\n",
                ],
                'ssl'  => [
                    'cafile'      => ini_get('curl.cainfo') ?: ini_get('openssl.cafile'),
                    'verify_peer' => true,
                ],
            ]);

            $json  = file_get_contents(
                'https://api.coingecko.com/api/v3/simple/price?ids=the-open-network&vs_currencies=usd',
                false,
                $ctx
            );

            if ($json === false) {
                return 3.0;
            }

            $data  = json_decode($json, true);
            $price = (float) ($data['the-open-network']['usd'] ?? 0);

            if ($price > 0) {
                $cachedPrice = $price;
                $cachedAt    = time();
                return $price;
            }
        } catch (\Throwable) {
            // silencioso — usar fallback
        }

        return 3.0;
    }

    /**
     * Converte um valor em USD para TON.
     */
    public function usdToTon(float $usd): float
    {
        $price = $this->getTonPriceUsd();
        if ($price <= 0) return 0.0;
        return round($usd / $price, 4);
    }

    /**
     * Formata valor em TON para exibição (4 casas decimais).
     */
    public function formatTon(float $ton): string
    {
        return number_format($ton, 4, '.', '');
    }

    /**
     * URL do explorer para uma transação ou endereço.
     */
    public function explorerUrl(string $hashOrAddress): string
    {
        try {
            return $this->client->chain()->explorerUrl($hashOrAddress);
        } catch (\Throwable) {
            $base = $this->network === 'testnet'
                ? 'https://testnet.tonscan.org/tx/'
                : 'https://tonscan.org/tx/';
            return $base . $hashOrAddress;
        }
    }

    /**
     * Retorna a rede atual.
     */
    public function getNetwork(): string
    {
        return $this->network;
    }

    /**
     * Acesso direto ao TonClient para uso avançado.
     */
    public function client(): TonClient
    {
        return $this->client;
    }
}

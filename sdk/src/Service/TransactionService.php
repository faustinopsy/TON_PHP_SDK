<?php
declare(strict_types=1);

namespace Ton\Service;

use Ton\Config\TonConfig;
use Ton\Domain\Transaction\IncomingTransaction;
use Ton\Domain\Transaction\TransactionReader;
use Ton\Transport\TransportInterface;

/**
 * API pública para leitura de histórico de transações.
 *
 * Uso:
 *   $txs = $ton->transactions()->getIncoming('EQ...', limit: 20);
 *   foreach ($txs as $tx) {
 *       echo $tx->comment . ' — ' . $tx->amountTon() . ' TON';
 *   }
 */
final class TransactionService
{
    private readonly TransactionReader $reader;

    public function __construct(
        TransportInterface       $transport,
        private readonly TonConfig $config,
    ) {
        $this->reader = new TransactionReader($transport);
    }

    /**
     * Retorna as transações recebidas mais recentes de um endereço.
     *
     * @return IncomingTransaction[]
     */
    public function getIncoming(string $address, int $limit = 20): array
    {
        return $this->reader->getIncoming($address, $limit);
    }

    /**
     * Procura uma transação pelo comentário exato (case-insensitive).
     * Útil para detecção de pagamento por memo (ex: "ORD-00042").
     */
    public function findByComment(string $address, string $comment, int $limit = 50): ?IncomingTransaction
    {
        $txs = $this->reader->getIncoming($address, $limit);

        foreach ($txs as $tx) {
            if (strcasecmp(trim($tx->comment), trim($comment)) === 0) {
                return $tx;
            }
        }

        return null;
    }

    /**
     * URL do explorer para um hash de transação.
     */
    public function explorerUrl(string $txHash): string
    {
        $base = $this->config->network->isTestnet()
            ? 'https://testnet.tonscan.org/tx/'
            : 'https://tonscan.org/tx/';

        return $base . $txHash;
    }
}

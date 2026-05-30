<?php
/**
 * Exemplo 3 — Transferir TON
 *
 * Demonstra o fluxo completo de envio de TON:
 *   unlock → transfer → verificar resultado
 *
 * ⚠️  ATENÇÃO: este exemplo envia TON REAL na testnet.
 *     Use apenas endereços de teste e valores pequenos (ex: 0.01 TON).
 *     Nunca coloque mnemônico de carteira mainnet aqui.
 *
 * Executar:
 *   TON_MNEMONIC_OWNER="palavra1 palavra2 ... palavra24" \
 *   TON_ADDRESS_ALICE="EQ..." \
 *   TONCENTER_API_KEY_TESTNET="sua_key" \
 *   php examples/03-transfer-ton.php
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Ton\TonClient;
use Ton\Config\TonConfig;
use Ton\Config\Network;
use Ton\Exception\TonException;
use Ton\Exception\WalletException;

// ── Configuração ──────────────────────────────────────────────────────────────
$apiKey   = getenv('TONCENTER_API_KEY_TESTNET') ?: '';
$mnemonic = getenv('TON_MNEMONIC_OWNER')        ?: '';
$destAddr = getenv('TON_ADDRESS_ALICE')          ?: '';

if (empty($apiKey) || empty($mnemonic) || empty($destAddr)) {
    echo "Defina as variáveis de ambiente antes de executar:" . PHP_EOL;
    echo "  TONCENTER_API_KEY_TESTNET" . PHP_EOL;
    echo "  TON_MNEMONIC_OWNER" . PHP_EOL;
    echo "  TON_ADDRESS_ALICE" . PHP_EOL;
    exit(1);
}

$config = new TonConfig(apiKey: $apiKey, network: Network::TESTNET);
$ton    = new TonClient($config);

echo "=== Exemplo 3 — Transferência TON ===" . PHP_EOL . PHP_EOL;

try {
    // ── 1. Desbloquear carteira a partir do mnemônico ─────────────────────────
    $wallet = $ton->wallet()->unlock($mnemonic);

    $fromAddress = $ton->wallet()->getAddressBounceable(testOnly: true);
    echo "Carteira origem : " . $fromAddress . PHP_EOL;

    // ── 2. Verificar saldo antes ──────────────────────────────────────────────
    $rawAddr    = $ton->wallet()->getAddress();
    $balancePre = $ton->accounts()->getBalanceTon($rawAddr);
    echo "Saldo antes     : " . number_format($balancePre, 4) . " TON" . PHP_EOL;
    echo "Destino         : " . $destAddr . PHP_EOL;
    echo "Valor           : 0.01 TON" . PHP_EOL;
    echo "Comentário      : teste SDK" . PHP_EOL . PHP_EOL;

    // ── 3. Enviar a transferência ─────────────────────────────────────────────
    $result = $ton->wallet()->transfer(
        to:      $destAddr,
        amount:  '0.01',
        comment: 'teste SDK',
        bounce:  false,
    );

    if ($result->isSuccess()) {
        echo "✅ Transferência enviada!" . PHP_EOL;
        echo "   Hash: " . $result->hash . PHP_EOL;
        echo "   Explorer: " . $ton->transactions()->explorerUrl($result->hash) . PHP_EOL;
    } else {
        echo "❌ Erro: " . $result->error . PHP_EOL;
    }

    // ── 4. Travar a carteira (boa prática — limpa a chave da memória) ─────────
    $ton->wallet()->lock();
    echo PHP_EOL . "Carteira travada (chave removida da memória)." . PHP_EOL;

} catch (WalletException $e) {
    echo "Erro de wallet: " . $e->getMessage() . PHP_EOL;
} catch (TonException $e) {
    echo "Erro SDK: " . $e->getMessage() . PHP_EOL;
}

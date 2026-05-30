<?php
/**
 * Exemplo 4 — Histórico de transações e detecção de pagamento
 *
 * Demonstra como listar transações recebidas e buscar uma pelo comentário.
 * Caso de uso principal: gateway de pagamento detectando "ORD-00042".
 *
 * Executar:
 *   TON_ADDRESS_TESTNET="EQ..." \
 *   TONCENTER_API_KEY_TESTNET="sua_key" \
 *   php examples/04-get-transaction-history.php
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Ton\TonClient;
use Ton\Config\TonConfig;
use Ton\Config\Network;
use Ton\Exception\TonException;

// ── Configuração ──────────────────────────────────────────────────────────────
$apiKey  = getenv('TONCENTER_API_KEY_TESTNET') ?: '';
$address = getenv('TON_ADDRESS_TESTNET')        ?: '';

if (empty($apiKey) || empty($address)) {
    echo "Defina TONCENTER_API_KEY_TESTNET e TON_ADDRESS_TESTNET." . PHP_EOL;
    exit(1);
}

$ton = new TonClient(new TonConfig(apiKey: $apiKey, network: Network::TESTNET));

echo "=== Exemplo 4 — Histórico de transações ===" . PHP_EOL;
echo "Endereço: " . $address . PHP_EOL . PHP_EOL;

try {
    // ── 1. Listar as últimas 10 transações recebidas ───────────────────────────
    $txs = $ton->transactions()->getIncoming($address, limit: 10);

    if (empty($txs)) {
        echo "Nenhuma transação recebida encontrada." . PHP_EOL;
    } else {
        echo "Últimas " . count($txs) . " transações recebidas:" . PHP_EOL;
        echo str_repeat('-', 60) . PHP_EOL;

        foreach ($txs as $tx) {
            $date    = date('Y-m-d H:i:s', $tx->timestamp);
            $comment = $tx->comment !== '' ? '"' . $tx->comment . '"' : '(sem comentário)';

            printf(
                "  %s | %s TON | de: %s\n             | comentário: %s\n             | hash: %s\n\n",
                $date,
                number_format($tx->amountTon(), 4),
                substr($tx->from, 0, 20) . '...',
                $comment,
                substr($tx->hash, 0, 16) . '...',
            );
        }
    }

    // ── 2. Buscar transação por comentário (caso de uso: gateway de pagamento) ─
    echo str_repeat('-', 60) . PHP_EOL;
    echo "Busca por comentário 'ORD-00001':" . PHP_EOL;

    $payment = $ton->transactions()->findByComment($address, 'ORD-00001', limit: 50);

    if ($payment !== null) {
        echo "  ✅ Pagamento encontrado!" . PHP_EOL;
        echo "  Valor : " . $payment->amountTon() . " TON" . PHP_EOL;
        echo "  Hash  : " . $payment->hash . PHP_EOL;
        echo "  URL   : " . $ton->transactions()->explorerUrl($payment->hash) . PHP_EOL;
    } else {
        echo "  ⏳ Nenhum pagamento com esse comentário ainda." . PHP_EOL;
    }

} catch (TonException $e) {
    echo "Erro: " . $e->getMessage() . PHP_EOL;
}

<?php
/**
 * Exemplo 5 — Verificar estado completo da wallet + info da chain
 *
 * Demonstra como checar se uma wallet está ativa (deployed), seu seqno,
 * e como obter informações do bloco mais recente da blockchain.
 *
 * Executar:
 *   TON_ADDRESS_TESTNET="EQ..." \
 *   TONCENTER_API_KEY_TESTNET="sua_key" \
 *   php examples/05-check-wallet-state.php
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

$config = new TonConfig(apiKey: $apiKey, network: Network::TESTNET);
$ton    = new TonClient($config);

echo "=== Exemplo 5 — Estado da wallet e blockchain ===" . PHP_EOL . PHP_EOL;

try {
    // ── 1. Estado da wallet ───────────────────────────────────────────────────
    $account = $ton->accounts()->getAccount($address);

    echo "Wallet:" . PHP_EOL;
    echo "  Endereço  : " . $address . PHP_EOL;
    echo "  Saldo     : " . number_format($account->balanceTon(), 4) . " TON" . PHP_EOL;
    echo "  Estado    : " . $account->state . PHP_EOL;
    echo "  Deployada : " . ($account->isActive() ? "✅ sim" : "❌ não (precisa enviar a 1ª tx)") . PHP_EOL;

    if (!$account->isActive()) {
        echo PHP_EOL;
        echo "  ⚠️  Carteira não inicializada." . PHP_EOL;
        echo "  Para ativar: envie pelo menos 0.05 TON e depois" . PHP_EOL;
        echo "  faça uma transferência de qualquer valor a partir dela." . PHP_EOL;
    }

    // ── 2. Seqno (necessário para montar transações) ──────────────────────────
    $seqno = $ton->chain()->getSeqno($address);
    echo PHP_EOL . "Seqno atual: " . $seqno . PHP_EOL;
    echo "  (cada transação enviada incrementa este número em 1)" . PHP_EOL;

    // ── 3. Info da blockchain ─────────────────────────────────────────────────
    $lastBlock = $ton->chain()->getLastBlockSeqno();
    echo PHP_EOL . "Blockchain:" . PHP_EOL;
    echo "  Último bloco: #" . $lastBlock . PHP_EOL;
    echo "  Rede        : " . $config->network->value . PHP_EOL;
    echo "  Endpoint    : " . $config->endpoint . PHP_EOL;

    // ── 4. URL do explorer ────────────────────────────────────────────────────
    echo PHP_EOL . "Links:" . PHP_EOL;
    echo "  Explorer  : " . $config->network->explorerUrl($address) . PHP_EOL;

} catch (TonException $e) {
    echo "Erro: " . $e->getMessage() . PHP_EOL;
}

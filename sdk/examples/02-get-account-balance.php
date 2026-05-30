<?php
/**
 * Exemplo 2 — Consultar saldo e estado de uma conta
 *
 * Demonstra como usar o TonClient para ler informações de qualquer endereço TON.
 * Não requer chave privada — apenas leitura pública.
 *
 * Pré-requisito: definir TONCENTER_API_KEY_TESTNET no ambiente ou editar abaixo.
 *
 * Executar: TONCENTER_API_KEY_TESTNET=sua_key php examples/02-get-account-balance.php
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Ton\TonClient;
use Ton\Config\TonConfig;
use Ton\Config\Network;
use Ton\Exception\TonException;

// ── Configuração ──────────────────────────────────────────────────────────────
$apiKey  = getenv('TONCENTER_API_KEY_TESTNET') ?: 'SUA_API_KEY_AQUI';
$address = getenv('TON_ADDRESS_TESTNET')
    ?: 'EQD__________________________________________0vo'; // endereço público de exemplo

$config = new TonConfig(
    apiKey:  $apiKey,
    network: Network::TESTNET,
    timeout: 10,
);

$ton = new TonClient($config);

echo "=== Exemplo 2 — Saldo e estado de conta ===" . PHP_EOL;
echo "Rede    : " . $config->network->value . PHP_EOL;
echo "Endereço: " . $address . PHP_EOL . PHP_EOL;

// ── 1. Saldo em nanoTON e TON ─────────────────────────────────────────────────
try {
    $balanceNano = $ton->accounts()->getBalance($address);
    $balanceTon  = $ton->accounts()->getBalanceTon($address);

    echo "Saldo:" . PHP_EOL;
    echo "  nanoTON : " . $balanceNano . PHP_EOL;
    echo "  TON     : " . number_format($balanceTon, 9) . PHP_EOL . PHP_EOL;

    // ── 2. Estado completo da conta ───────────────────────────────────────────
    $account = $ton->accounts()->getAccount($address);

    echo "Estado da conta:" . PHP_EOL;
    echo "  State   : " . $account->state . PHP_EOL;
    echo "  Ativo   : " . ($account->isActive() ? 'sim' : 'não') . PHP_EOL;
    if ($account->lastTx !== null) {
        echo "  Último lt: " . $account->lastTx . PHP_EOL;
    }

    // ── 3. URL do explorer ────────────────────────────────────────────────────
    $explorerUrl = $ton->accounts()->explorerUrl($address);
    echo PHP_EOL . "Ver no explorer: " . $explorerUrl . PHP_EOL;

} catch (TonException $e) {
    echo "Erro: " . $e->getMessage() . PHP_EOL;
    echo "Verifique se a API key está correta e se o endereço é válido." . PHP_EOL;
}

<?php
declare(strict_types=1);

/**
 * TonBooks — Teste de integração com o SDK.
 * Verifica se o TonService consegue se comunicar com a blockchain TON.
 *
 * Uso: php bin/test-sdk.php
 * Pré-requisito: .env com TONCENTER_API_KEY_TESTNET e TON_STORE_ADDRESS
 */

$rootDir = dirname(__DIR__);
require $rootDir . '/vendor/autoload.php';

if (file_exists($rootDir . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable($rootDir);
    $dotenv->load();
}

$_ENV['DB_DRIVER'] ??= 'sqlite';
$_ENV['DB_PATH']   ??= 'database/tonbooks.sqlite';

echo "=== TonBooks — Teste de integração com SDK ===" . PHP_EOL;
echo PHP_EOL;

try {
    $ton = new TonBooks\Services\TonService();

    $address = $_ENV['TON_STORE_ADDRESS'] ?? '';
    $network = $ton->getNetwork();

    echo "Rede: {$network}" . PHP_EOL;

    if (empty($address) || str_starts_with($address, 'EQ_seu')) {
        echo "⚠️  TON_STORE_ADDRESS não configurado no .env" . PHP_EOL;
        echo "   Configure um endereço TON válido para testar a leitura de saldo." . PHP_EOL;
    } else {
        echo "Endereço da loja: {$address}" . PHP_EOL;

        // Validar endereço
        $valid = $ton->validateAddress($address);
        echo "Endereço válido: " . ($valid ? '✅ sim' : '❌ não') . PHP_EOL;

        if ($valid) {
            // Normalizar
            $normalized = $ton->normalizeAddress($address);
            echo "Endereço normalizado: {$normalized}" . PHP_EOL;

            // Saldo
            $balance = $ton->getBalance($address);
            echo "Saldo atual: " . number_format($balance, 4) . " TON" . PHP_EOL;

            // Últimas transações
            $txs = $ton->getIncomingTransactions($address, limit: 5);
            echo "Últimas transações: " . count($txs) . " encontradas" . PHP_EOL;

            if (!empty($txs)) {
                $tx = $txs[0];
                echo "  Última TX: hash={$tx->hash}, amount={$tx->amount} TON, comment=\"{$tx->comment}\"" . PHP_EOL;
            }
        }
    }

    // Preço do TON
    $price = $ton->getTonPriceUsd();
    echo "Preço atual do TON: \${$price}" . PHP_EOL;

    // Conversão
    $usd = 9.90;
    $tonAmount = $ton->usdToTon($usd);
    echo "Conversão: \${$usd} USD = {$tonAmount} TON" . PHP_EOL;

    echo PHP_EOL;
    echo "✅ SDK funcionando corretamente" . PHP_EOL;
} catch (\Throwable $e) {
    echo PHP_EOL;
    echo "❌ Erro: " . $e->getMessage() . PHP_EOL;
    echo "   " . $e->getFile() . ':' . $e->getLine() . PHP_EOL;
    exit(1);
}

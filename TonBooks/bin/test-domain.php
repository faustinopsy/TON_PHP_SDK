<?php
declare(strict_types=1);

/**
 * TonBooks — Teste de domínio (Models).
 * Verifica que todos os Models funcionam sem exceptions.
 *
 * Uso: php bin/test-domain.php
 */

$rootDir = dirname(__DIR__);
require $rootDir . '/vendor/autoload.php';

if (file_exists($rootDir . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable($rootDir);
    $dotenv->load();
}

$_ENV['DB_DRIVER'] ??= 'sqlite';
$_ENV['DB_PATH']   ??= 'database/tonbooks.sqlite';

echo "=== TonBooks — Teste de domínio ===" . PHP_EOL;

$ok = true;

// Book
try {
    $books = TonBooks\Models\Book::all($rootDir);
    echo "✅ Book::all()       → " . count($books) . " livros no catálogo" . PHP_EOL;
    if (!empty($books)) {
        $first = $books[0];
        echo "   Primeiro: {$first->title} (US\$ {$first->priceUsd})" . PHP_EOL;
    }
} catch (\Throwable $e) {
    echo "❌ Book: " . $e->getMessage() . PHP_EOL;
    $ok = false;
}

// Database
try {
    $pdo = TonBooks\Core\Database::getInstance($rootDir);
    echo "✅ Database          → conectado" . PHP_EOL;
} catch (\Throwable $e) {
    echo "❌ Database: " . $e->getMessage() . PHP_EOL;
    echo "   Dica: rode 'php bin/migrate.php' antes" . PHP_EOL;
    $ok = false;
}

if (isset($pdo)) {
    // User
    try {
        $count = TonBooks\Models\User::count($pdo);
        echo "✅ User::count()     → {$count} usuários" . PHP_EOL;
    } catch (\Throwable $e) {
        echo "❌ User: " . $e->getMessage() . PHP_EOL;
        $ok = false;
    }

    // Order
    try {
        $orders = TonBooks\Models\Order::findRecent($pdo, 1);
        echo "✅ Order::findRecent → " . count($orders) . " pedidos" . PHP_EOL;
    } catch (\Throwable $e) {
        echo "❌ Order: " . $e->getMessage() . PHP_EOL;
        $ok = false;
    }

    // UserLibrary
    try {
        $owns = TonBooks\Models\UserLibrary::owns($pdo, 0, 'test');
        echo "✅ UserLibrary       → consultado (resultado: " . ($owns ? 'true' : 'false') . ")" . PHP_EOL;
    } catch (\Throwable $e) {
        echo "❌ UserLibrary: " . $e->getMessage() . PHP_EOL;
        $ok = false;
    }

    // DownloadToken
    try {
        $token = TonBooks\Models\DownloadToken::findByToken($pdo, 'token-inexistente');
        echo "✅ DownloadToken     → consultado (null = correto)" . PHP_EOL;
    } catch (\Throwable $e) {
        echo "❌ DownloadToken: " . $e->getMessage() . PHP_EOL;
        $ok = false;
    }
}

// OrderStatus enum
try {
    $status = TonBooks\Models\OrderStatus::PENDING;
    echo "✅ OrderStatus       → {$status->value} / {$status->label()}" . PHP_EOL;
} catch (\Throwable $e) {
    echo "❌ OrderStatus: " . $e->getMessage() . PHP_EOL;
    $ok = false;
}

echo PHP_EOL;
if ($ok) {
    echo "✅ Todos os Models funcionando" . PHP_EOL;
} else {
    echo "❌ Alguns Models falharam — verifique os erros acima" . PHP_EOL;
    exit(1);
}

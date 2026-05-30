<?php
declare(strict_types=1);

/**
 * TonBooks — Script de migração do banco de dados.
 * Executa o SQL de 001_initial.sql via PDO.
 *
 * Uso: php bin/migrate.php
 */

$rootDir = dirname(__DIR__);
require $rootDir . '/vendor/autoload.php';

// Carregar .env se existir
if (file_exists($rootDir . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable($rootDir);
    $dotenv->load();
}

// Defaults para desenvolvimento
$_ENV['DB_DRIVER'] ??= 'sqlite';
$_ENV['DB_PATH']   ??= 'database/tonbooks.sqlite';

echo "=== TonBooks — Migração do banco ===" . PHP_EOL;

try {
    $pdo = TonBooks\Core\Database::getInstance($rootDir);

    $sqlFile = $rootDir . '/database/migrations/001_initial.sql';

    if (!file_exists($sqlFile)) {
        echo "❌ Arquivo SQL não encontrado: {$sqlFile}" . PHP_EOL;
        exit(1);
    }

    $sql = file_get_contents($sqlFile);
    if ($sql === false) {
        echo "❌ Não foi possível ler o arquivo SQL." . PHP_EOL;
        exit(1);
    }

    // Remover comentários de linha e executar o SQL inteiro de uma vez
    // SQLite suporta múltiplos statements em um único exec()
    $cleanSql = preg_replace('/--[^\n]*\n/', "\n", $sql) ?? $sql;
    $pdo->exec($cleanSql);

    // Verificar tabelas criadas
    $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")
        ->fetchAll(PDO::FETCH_COLUMN);

    echo "✅ Banco criado com sucesso!" . PHP_EOL;
    echo "   Tabelas: " . implode(', ', $tables) . PHP_EOL;
    echo "   Arquivo: " . realpath($rootDir . '/' . ($_ENV['DB_PATH'] ?? 'database/tonbooks.sqlite')) . PHP_EOL;
} catch (Throwable $e) {
    echo "❌ Erro: " . $e->getMessage() . PHP_EOL;
    exit(1);
}

<?php
declare(strict_types=1);

namespace TonBooks\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Singleton de conexão PDO.
 * Suporta SQLite (padrão) e MySQL via variáveis de ambiente.
 */
final class Database
{
    private static ?PDO $instance = null;

    public static function getInstance(string $rootDir = ''): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $driver = $_ENV['DB_DRIVER'] ?? 'sqlite';

        try {
            if ($driver === 'mysql') {
                $dsn = sprintf(
                    'mysql:host=%s;dbname=%s;charset=utf8mb4',
                    $_ENV['DB_HOST'] ?? '127.0.0.1',
                    $_ENV['DB_NAME'] ?? 'tonbooks'
                );
                self::$instance = new PDO(
                    $dsn,
                    $_ENV['DB_USER'] ?? 'root',
                    $_ENV['DB_PASS'] ?? '',
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
            } else {
                // SQLite (padrão)
                $path = $rootDir !== ''
                    ? $rootDir . '/' . ($_ENV['DB_PATH'] ?? 'database/tonbooks.sqlite')
                    : ($_ENV['DB_PATH'] ?? 'database/tonbooks.sqlite');

                // Garantir que o diretório existe
                $dir = dirname($path);
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }

                self::$instance = new PDO(
                    'sqlite:' . $path,
                    null,
                    null,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]
                );

                // Ativar foreign keys no SQLite
                self::$instance->exec('PRAGMA foreign_keys = ON;');
                self::$instance->exec('PRAGMA journal_mode = WAL;');
            }
        } catch (PDOException $e) {
            throw new RuntimeException('Falha ao conectar ao banco: ' . $e->getMessage(), 0, $e);
        }

        return self::$instance;
    }

    /** Resetar instância (útil para testes) */
    public static function reset(): void
    {
        self::$instance = null;
    }
}

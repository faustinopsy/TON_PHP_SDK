<?php
declare(strict_types=1);

namespace TonBooks\Models;

use PDO;

/**
 * Entidade + Repository de usuários.
 * Usuários são identificados pelo endereço da carteira TON.
 */
final class User
{
    public function __construct(
        public readonly int    $id,
        public readonly string $walletAddress,
        public readonly ?string $email,
        public readonly int    $createdAt,
        public readonly int    $lastSeenAt
    ) {}

    // ── Factory ───────────────────────────────────────────────────────────

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            id:            (int) $row['id'],
            walletAddress: (string) $row['wallet_address'],
            email:         isset($row['email']) ? (string) $row['email'] : null,
            createdAt:     (int) $row['created_at'],
            lastSeenAt:    (int) $row['last_seen_at'],
        );
    }

    // ── Repository ────────────────────────────────────────────────────────

    public static function findByWallet(PDO $pdo, string $walletAddress): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE wallet_address = ? LIMIT 1');
        $stmt->execute([$walletAddress]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function create(PDO $pdo, string $walletAddress, ?string $email = null): self
    {
        $stmt = $pdo->prepare(
            'INSERT INTO users (wallet_address, email) VALUES (?, ?) RETURNING *'
        );
        $stmt->execute([$walletAddress, $email]);
        $row = $stmt->fetch();

        if (!$row) {
            // SQLite older versions may not support RETURNING — fallback
            $id  = (int) $pdo->lastInsertId();
            return self::findById($pdo, $id) ?? throw new \RuntimeException('User not found after insert');
        }

        return self::fromRow($row);
    }

    public static function touch(PDO $pdo, int $id): void
    {
        $pdo->prepare("UPDATE users SET last_seen_at = strftime('%s','now') WHERE id = ?")
            ->execute([$id]);
    }

    public static function updateEmail(PDO $pdo, int $id, string $email): void
    {
        $pdo->prepare('UPDATE users SET email = ? WHERE id = ?')
            ->execute([$email, $id]);
    }

    public static function count(PDO $pdo): int
    {
        return (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
}

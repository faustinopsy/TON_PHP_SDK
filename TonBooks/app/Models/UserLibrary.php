<?php
declare(strict_types=1);

namespace TonBooks\Models;

use PDO;

/**
 * Biblioteca pessoal do usuário — ebooks desbloqueados.
 */
final class UserLibrary
{
    public function __construct(
        public readonly int    $id,
        public readonly int    $userId,
        public readonly string $bookId,
        public readonly int    $orderId,
        public readonly int    $unlockedAt,
    ) {}

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            id:         (int)   $row['id'],
            userId:     (int)   $row['user_id'],
            bookId:     (string)$row['book_id'],
            orderId:    (int)   $row['order_id'],
            unlockedAt: (int)   $row['unlocked_at'],
        );
    }

    // ── Repository ────────────────────────────────────────────────────────

    public static function add(PDO $pdo, int $userId, string $bookId, int $orderId): void
    {
        // INSERT OR IGNORE para respeitar o UNIQUE(user_id, book_id)
        $pdo->prepare(
            'INSERT OR IGNORE INTO user_library (user_id, book_id, order_id) VALUES (?,?,?)'
        )->execute([$userId, $bookId, $orderId]);
    }

    /** @return self[] */
    public static function findByUser(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM user_library WHERE user_id = ? ORDER BY unlocked_at DESC');
        $stmt->execute([$userId]);
        return array_map(fn($r) => self::fromRow($r), $stmt->fetchAll());
    }

    public static function owns(PDO $pdo, int $userId, string $bookId): bool
    {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM user_library WHERE user_id = ? AND book_id = ?');
        $stmt->execute([$userId, $bookId]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    /** @return string[] IDs dos livros do usuário */
    public static function bookIds(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare('SELECT book_id FROM user_library WHERE user_id = ?');
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}

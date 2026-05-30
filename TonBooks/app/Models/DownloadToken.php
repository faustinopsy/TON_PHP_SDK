<?php
declare(strict_types=1);

namespace TonBooks\Models;

use PDO;

/**
 * Token de download — 48h de validade, máximo 3 downloads.
 */
final class DownloadToken
{
    public function __construct(
        public readonly int    $id,
        public readonly int    $userId,
        public readonly int    $orderId,
        public readonly string $bookId,
        public readonly string $token,
        public readonly int    $downloadCount,
        public readonly int    $maxDownloads,
        public readonly int    $createdAt,
        public readonly int    $expiresAt,
    ) {}

    public function isExpired(): bool
    {
        return time() > $this->expiresAt;
    }

    public function isExhausted(): bool
    {
        return $this->downloadCount >= $this->maxDownloads;
    }

    public function isValid(): bool
    {
        return !$this->isExpired() && !$this->isExhausted();
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            id:            (int)   $row['id'],
            userId:        (int)   $row['user_id'],
            orderId:       (int)   $row['order_id'],
            bookId:        (string)$row['book_id'],
            token:         (string)$row['token'],
            downloadCount: (int)   $row['download_count'],
            maxDownloads:  (int)   $row['max_downloads'],
            createdAt:     (int)   $row['created_at'],
            expiresAt:     (int)   $row['expires_at'],
        );
    }

    // ── Repository ────────────────────────────────────────────────────────

    public static function create(
        PDO    $pdo,
        int    $userId,
        int    $orderId,
        string $bookId,
        int    $expiresAt,
        int    $maxDownloads = 3
    ): self {
        $token = bin2hex(random_bytes(32));

        $pdo->prepare(
            'INSERT INTO download_tokens (user_id, order_id, book_id, token, max_downloads, expires_at)
             VALUES (?,?,?,?,?,?)'
        )->execute([$userId, $orderId, $bookId, $token, $maxDownloads, $expiresAt]);

        $id = (int) $pdo->lastInsertId();
        return self::findById($pdo, $id) ?? throw new \RuntimeException('Token not found after insert');
    }

    public static function findByToken(PDO $pdo, string $token): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM download_tokens WHERE token = ? LIMIT 1');
        $stmt->execute([$token]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM download_tokens WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function findActiveForUserBook(PDO $pdo, int $userId, string $bookId): ?self
    {
        $now  = time();
        $stmt = $pdo->prepare(
            'SELECT * FROM download_tokens
             WHERE user_id = ? AND book_id = ?
               AND expires_at > ? AND download_count < max_downloads
             ORDER BY created_at DESC LIMIT 1'
        );
        $stmt->execute([$userId, $bookId, $now]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** @return self[] */
    public static function findByOrderBook(PDO $pdo, int $orderId, string $bookId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM download_tokens WHERE order_id = ? AND book_id = ?');
        $stmt->execute([$orderId, $bookId]);
        return array_map(fn($r) => self::fromRow($r), $stmt->fetchAll());
    }

    public static function consume(PDO $pdo, int $id): void
    {
        $pdo->prepare('UPDATE download_tokens SET download_count = download_count + 1 WHERE id = ?')
            ->execute([$id]);
    }

    /** Invalida tokens anteriores do mesmo livro/usuário */
    public static function revokeForUserBook(PDO $pdo, int $userId, string $bookId): void
    {
        $pdo->prepare(
            "UPDATE download_tokens SET expires_at = 0 WHERE user_id = ? AND book_id = ?"
        )->execute([$userId, $bookId]);
    }
}

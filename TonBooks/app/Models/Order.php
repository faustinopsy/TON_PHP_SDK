<?php
declare(strict_types=1);

namespace TonBooks\Models;

use PDO;

/**
 * Entidade Order + OrderItem + Repository.
 */
final class OrderItem
{
    public function __construct(
        public readonly int    $id,
        public readonly int    $orderId,
        public readonly string $bookId,
        public readonly float  $priceTon,
        public readonly float  $priceUsd,
    ) {}

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            id:       (int)   $row['id'],
            orderId:  (int)   $row['order_id'],
            bookId:   (string)$row['book_id'],
            priceTon: (float) $row['price_ton'],
            priceUsd: (float) $row['price_usd'],
        );
    }
}

final class Order
{
    /** @var OrderItem[] */
    public array $items = [];

    public function __construct(
        public readonly int         $id,
        public readonly int         $userId,
        public readonly float       $totalTon,
        public readonly float       $totalUsd,
        public readonly OrderStatus $status,
        public readonly string      $commentKey,
        public readonly ?string     $txHash,
        public readonly ?string     $buyerEmail,
        public readonly int         $createdAt,
        public readonly ?int        $paidAt,
        public readonly int         $expiresAt,
    ) {}

    public function isExpired(): bool
    {
        return $this->status === OrderStatus::PENDING && time() > $this->expiresAt;
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            id:          (int)   $row['id'],
            userId:      (int)   $row['user_id'],
            totalTon:    (float) $row['total_ton'],
            totalUsd:    (float) $row['total_usd'],
            status:      OrderStatus::from((string)$row['status']),
            commentKey:  (string)$row['comment_key'],
            txHash:      isset($row['tx_hash']) ? (string)$row['tx_hash'] : null,
            buyerEmail:  isset($row['buyer_email']) ? (string)$row['buyer_email'] : null,
            createdAt:   (int)   $row['created_at'],
            paidAt:      isset($row['paid_at']) ? (int)$row['paid_at'] : null,
            expiresAt:   (int)   $row['expires_at'],
        );
    }

    // ── Repository ────────────────────────────────────────────────────────

    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;

        $order = self::fromRow($row);
        $order->items = self::loadItems($pdo, $id);
        return $order;
    }

    /** @return Order[] */
    public static function findPending(PDO $pdo): array
    {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE status = 'PENDING' ORDER BY created_at DESC");
        $stmt->execute();
        return array_map(fn($r) => self::fromRow($r), $stmt->fetchAll());
    }

    /** @return Order[] */
    public static function findByStatus(PDO $pdo, ?string $status, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        if ($status) {
            $stmt = $pdo->prepare('SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC LIMIT ? OFFSET ?');
            $stmt->execute([$status, $perPage, $offset]);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM orders ORDER BY created_at DESC LIMIT ? OFFSET ?');
            $stmt->execute([$perPage, $offset]);
        }
        return array_map(fn($r) => self::fromRow($r), $stmt->fetchAll());
    }

    public static function countByStatus(PDO $pdo, ?string $status = null): int
    {
        if ($status) {
            return (int) $pdo->prepare('SELECT COUNT(*) FROM orders WHERE status = ?')
                ->execute([$status]) ? (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = '{$status}'")->fetchColumn() : 0;
        }
        return (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    }

    public static function sumRevenue(PDO $pdo): array
    {
        $row = $pdo->query("SELECT SUM(total_ton) as ton, SUM(total_usd) as usd FROM orders WHERE status IN ('PAID','DELIVERED')")->fetch();
        return ['ton' => (float)($row['ton'] ?? 0), 'usd' => (float)($row['usd'] ?? 0)];
    }

    /** @return Order[] */
    public static function findRecent(PDO $pdo, int $limit = 10): array
    {
        $stmt = $pdo->prepare("SELECT * FROM orders ORDER BY created_at DESC LIMIT ?");
        $stmt->execute([$limit]);
        return array_map(fn($r) => self::fromRow($r), $stmt->fetchAll());
    }

    public static function create(
        PDO    $pdo,
        int    $userId,
        float  $totalTon,
        float  $totalUsd,
        string $commentKey,
        string $buyerEmail,
        string $buyerIp,
        int    $expiresAt,
    ): self {
        $stmt = $pdo->prepare(
            'INSERT INTO orders (user_id, total_ton, total_usd, comment_key, buyer_email, buyer_ip, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $totalTon, $totalUsd, $commentKey, $buyerEmail, $buyerIp, $expiresAt]);
        $id = (int) $pdo->lastInsertId();
        return self::findById($pdo, $id) ?? throw new \RuntimeException('Order not found after insert');
    }

    public static function addItem(PDO $pdo, int $orderId, string $bookId, float $priceTon, float $priceUsd): void
    {
        $pdo->prepare('INSERT INTO order_items (order_id, book_id, price_ton, price_usd) VALUES (?,?,?,?)')
            ->execute([$orderId, $bookId, $priceTon, $priceUsd]);
    }

    public static function markAsPaid(PDO $pdo, int $id, string $txHash): void
    {
        $pdo->prepare("UPDATE orders SET status='PAID', tx_hash=?, paid_at=strftime('%s','now') WHERE id=?")
            ->execute([$txHash, $id]);
    }

    public static function updateStatus(PDO $pdo, int $id, OrderStatus $status): void
    {
        $pdo->prepare('UPDATE orders SET status=? WHERE id=?')
            ->execute([$status->value, $id]);
    }

    /** @return OrderItem[] */
    private static function loadItems(PDO $pdo, int $orderId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $stmt->execute([$orderId]);
        return array_map(fn($r) => OrderItem::fromRow($r), $stmt->fetchAll());
    }
}

<?php
declare(strict_types=1);

namespace TonBooks\Services;

use PDO;
use TonBooks\Models\Order;
use TonBooks\Models\OrderStatus;

/**
 * Detecta pagamentos TON via polling das transações recebidas.
 * Usa o SDK (via TonService) para buscar transações e comparar com o pedido.
 */
final class PaymentService
{
    private const AMOUNT_TOLERANCE = 0.99; // aceita até 1% a menos

    public function __construct(
        private readonly TonService $ton,
        private readonly PDO        $pdo,
    ) {}

    /**
     * Verifica se um pedido foi pago.
     * Retorna true se PAGO, false se ainda PENDING.
     * Marca como EXPIRED se o tempo tiver passado.
     */
    public function check(Order $order): bool
    {
        if ($order->status !== OrderStatus::PENDING) {
            return $order->status === OrderStatus::PAID
                || $order->status === OrderStatus::DELIVERED;
        }

        if ($order->isExpired()) {
            Order::updateStatus($this->pdo, $order->id, OrderStatus::EXPIRED);
            return false;
        }

        $storeAddress = $_ENV['TON_STORE_ADDRESS'] ?? '';
        if (empty($storeAddress)) {
            return false;
        }

        // Buscar transação pelo comentário exato do pedido
        $tx = $this->ton->findTransactionByComment(
            address: $storeAddress,
            comment: $order->commentKey,
        );

        if ($tx !== null && $this->matches($tx, $order)) {
            Order::markAsPaid($this->pdo, $order->id, $tx->hash);
            $this->logCheck($order->id, 1, 1);
            return true;
        }

        $this->logCheck($order->id, $tx !== null ? 1 : 0, 0);
        return false;
    }

    /** @param \Ton\Domain\Transaction\IncomingTransaction $tx */
    private function matches(mixed $tx, Order $order): bool
    {
        $amountMatch = (float) $tx->amountTon() >= ($order->totalTon * self::AMOUNT_TOLERANCE);
        return $amountMatch;
    }

    private function logCheck(int $orderId, int $txsFound, int $matched): void
    {
        try {
            $this->pdo->prepare(
                'INSERT INTO payment_checks (order_id, txs_found, matched) VALUES (?,?,?)'
            )->execute([$orderId, $txsFound, $matched]);
        } catch (\Throwable) {
            // Não falhar por causa do log
        }
    }
}

<?php
declare(strict_types=1);

namespace TonBooks\Models;

/**
 * Enum de status de pedido.
 */
enum OrderStatus: string
{
    case PENDING   = 'PENDING';
    case PAID      = 'PAID';
    case DELIVERED = 'DELIVERED';
    case EXPIRED   = 'EXPIRED';

    public function label(): string
    {
        return match($this) {
            self::PENDING   => 'Aguardando pagamento',
            self::PAID      => 'Pago',
            self::DELIVERED => 'Entregue',
            self::EXPIRED   => 'Expirado',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::PENDING   => 'badge-warning',
            self::PAID      => 'badge-info',
            self::DELIVERED => 'badge-success',
            self::EXPIRED   => 'badge-muted',
        };
    }

    public function isFinal(): bool
    {
        return $this === self::EXPIRED
            || $this === self::DELIVERED
            || $this === self::PAID;
    }
}

<?php
declare(strict_types=1);

namespace Ton\Domain\Account;

use Ton\Address\TonAddress;

/**
 * Value Object que representa o estado de uma conta na blockchain TON.
 */
final readonly class Account
{
    public function __construct(
        public TonAddress $address,
        public string     $balance,      // nanoTON como string (evita overflow int)
        public string     $state,        // 'active' | 'uninitialized' | 'frozen'
        public ?string    $code   = null,// cell hash do código do contrato (hex), se existir
        public ?string    $data   = null,// cell hash dos dados do contrato (hex), se existir
        public ?int       $lastTx = null,// lt da última transação
    ) {}

    /**
     * Saldo em TON (float). Usar apenas para exibição — aritmética em nanoTON.
     */
    public function balanceTon(): float
    {
        return (float) bcdiv($this->balance, '1000000000', 9);
    }

    public function isActive(): bool
    {
        return $this->state === 'active';
    }

    public function isUninitialized(): bool
    {
        return $this->state === 'uninitialized';
    }

    public function isFrozen(): bool
    {
        return $this->state === 'frozen';
    }

    /**
     * Constrói Account a partir do JSON retornado pela API TonCenter getAddressInformation.
     *
     * @param array<string, mixed> $data
     */
    public static function fromApiResponse(array $data, string $rawAddress): self
    {
        $result = $data['result'] ?? $data;

        return new self(
            address: TonAddress::parse($rawAddress),
            balance: (string) ($result['balance'] ?? '0'),
            state:   (string) ($result['state']   ?? 'uninitialized'),
            code:    ($result['code'] ?? '') !== '' ? (string) $result['code'] : null,
            data:    ($result['data'] ?? '') !== '' ? (string) $result['data'] : null,
            lastTx:  isset($result['last_transaction_id']['lt'])
                         ? (int) $result['last_transaction_id']['lt']
                         : null,
        );
    }
}

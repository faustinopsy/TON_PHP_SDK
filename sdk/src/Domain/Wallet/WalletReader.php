<?php
declare(strict_types=1);

namespace Ton\Domain\Wallet;

use Ton\Domain\Account\Account;
use Ton\Domain\Account\AccountReader;
use Ton\Transport\TransportInterface;

/**
 * Lê estado de uma wallet: saldo, seqno, estado do contrato.
 */
final class WalletReader
{
    private readonly AccountReader $accountReader;

    public function __construct(
        private readonly TransportInterface $transport,
    ) {
        $this->accountReader = new AccountReader($transport);
    }

    public function getAccount(string $address): Account
    {
        return $this->accountReader->getAccount($address);
    }

    public function getBalance(string $address): string
    {
        return $this->transport->getBalance($address);
    }

    public function getSeqno(string $address): int
    {
        return $this->transport->getSeqno($address);
    }

    public function isDeployed(string $address): bool
    {
        return $this->accountReader->getAccount($address)->isActive();
    }
}

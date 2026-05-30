<?php
declare(strict_types=1);

namespace Ton\Service;

use Ton\Config\TonConfig;
use Ton\Domain\Account\Account;
use Ton\Domain\Account\AccountReader;
use Ton\Transport\TransportInterface;

/**
 * API pública para operações de leitura de contas.
 *
 * Uso:
 *   $balance = $ton->accounts()->getBalance('EQ...');
 *   $account = $ton->accounts()->getAccount('EQ...');
 */
final class AccountService
{
    private readonly AccountReader $reader;

    public function __construct(
        TransportInterface       $transport,
        private readonly TonConfig $config,
    ) {
        $this->reader = new AccountReader($transport);
    }

    /**
     * Retorna o saldo em nanoTON como string.
     * Usar string para evitar overflow em sistemas 32-bit.
     */
    public function getBalance(string $address): string
    {
        return $this->reader->getBalance($address);
    }

    /**
     * Retorna o saldo em TON (float). Apenas para exibição.
     */
    public function getBalanceTon(string $address): float
    {
        $nano = $this->reader->getBalance($address);
        return (float) bcdiv($nano, '1000000000', 9);
    }

    /**
     * Retorna o estado completo da conta (saldo, state, código, etc.).
     */
    public function getAccount(string $address): Account
    {
        return $this->reader->getAccount($address);
    }

    /**
     * Verifica se uma conta está ativa (wallet contract deployado).
     */
    public function isActive(string $address): bool
    {
        return $this->reader->getAccount($address)->isActive();
    }

    /**
     * Retorna a URL do explorer para o endereço.
     */
    public function explorerUrl(string $address): string
    {
        return $this->config->network->explorerUrl($address);
    }
}

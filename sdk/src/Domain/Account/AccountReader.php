<?php
declare(strict_types=1);

namespace Ton\Domain\Account;

use Ton\Transport\TransportInterface;

/**
 * Lê informações de contas diretamente da blockchain via transport.
 * Responsabilidade única: traduzir chamadas de transporte em objetos de domínio.
 */
final class AccountReader
{
    public function __construct(
        private readonly TransportInterface $transport,
    ) {}

    /**
     * Retorna o estado completo de uma conta.
     */
    public function getAccount(string $address): Account
    {
        $data = $this->transport->getAccountInfo($address);
        return Account::fromApiResponse($data, $address);
    }

    /**
     * Retorna apenas o saldo em nanoTON como string.
     */
    public function getBalance(string $address): string
    {
        return $this->transport->getBalance($address);
    }
}

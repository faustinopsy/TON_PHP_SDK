<?php
declare(strict_types=1);

namespace Ton\Service;

use Ton\Transport\TransportInterface;

/**
 * API pública para informações gerais da blockchain.
 *
 * Uso:
 *   $info  = $ton->chain()->getMasterchainInfo();
 *   $seqno = $ton->chain()->getSeqno('EQ...');
 */
final class ChainService
{
    public function __construct(
        private readonly TransportInterface $transport,
    ) {}

    /**
     * Retorna informações do bloco mais recente da masterchain.
     *
     * @return array<string, mixed>
     */
    public function getMasterchainInfo(): array
    {
        return $this->transport->getMasterchainInfo();
    }

    /**
     * Retorna o número de sequência (seqno) atual de uma wallet.
     * Necessário para construção de transações — evita replay attacks.
     */
    public function getSeqno(string $address): int
    {
        return $this->transport->getSeqno($address);
    }

    /**
     * Retorna o número do último bloco da masterchain.
     */
    public function getLastBlockSeqno(): int
    {
        $info = $this->transport->getMasterchainInfo();
        return (int) ($info['result']['last']['seqno'] ?? 0);
    }
}

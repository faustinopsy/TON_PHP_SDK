<?php
declare(strict_types=1);

namespace Ton\Domain\Transaction;

use Ton\Transport\TransportInterface;

/**
 * Lê transações de uma conta via transport.
 * Usado pelo TransactionService para histórico e detecção de pagamento.
 */
final class TransactionReader
{
    public function __construct(
        private readonly TransportInterface $transport,
    ) {}

    /**
     * Retorna as transações mais recentes de um endereço.
     *
     * @return IncomingTransaction[]
     */
    public function getIncoming(string $address, int $limit = 20): array
    {
        $response = $this->transport->call('getTransactions', [
            'address' => $address,
            'limit'   => $limit,
        ]);

        $txs = $response['result'] ?? [];
        if (!is_array($txs)) {
            return [];
        }

        $result = [];
        foreach ($txs as $raw) {
            $tx = IncomingTransaction::fromApiResponse($raw);
            if ($tx !== null) {
                $result[] = $tx;
            }
        }

        return $result;
    }
}

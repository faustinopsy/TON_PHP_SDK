<?php
declare(strict_types=1);

namespace Ton\Transaction;

use Ton\Cell\BagOfCells;
use Ton\Cell\Cell;
use Ton\Domain\Transaction\TransactionResult;
use Ton\Exception\TransportException;
use Ton\Transport\TransportInterface;

/**
 * Serializa a Cell assinada para BOC e envia via transport.
 * Última etapa do pipeline de envio de transação.
 */
final class TransactionBroadcaster
{
    public function __construct(
        private readonly TransportInterface $transport,
    ) {}

    /**
     * Serializa $signedCell para BOC base64 e envia para a API.
     *
     * @throws TransportException
     */
    public function send(Cell $signedCell): TransactionResult
    {
        $bocBase64 = BagOfCells::toBase64($signedCell);
        $response  = $this->transport->sendBoc($bocBase64);

        return TransactionResult::fromApiResponse($response);
    }
}

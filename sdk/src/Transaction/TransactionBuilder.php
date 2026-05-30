<?php
declare(strict_types=1);

namespace Ton\Transaction;

use Ton\Cell\Cell;
use Ton\Domain\Wallet\WalletV4;

/**
 * Monta a Cell de transação completa (sem assinatura) para WalletV4.
 *
 * Fluxo:
 *   1. Message::internal() → innerCell
 *   2. WalletV4::buildTransferBody(innerCell, seqno, validUntil) → bodyCell
 *   3. TransactionSigner assina bodyCell.hash() e prepende a assinatura
 *   4. TransactionBroadcaster serializa para BOC e envia
 */
final class TransactionBuilder
{
    /**
     * Monta a transfer body cell do WalletV4 (ainda sem assinatura).
     *
     * @param string $to       Endereço destino (qualquer formato TON)
     * @param int    $amount   Valor em nanoTON
     * @param int    $seqno    Número de sequência atual da wallet
     * @param string $comment  Comentário de texto (memo), vazio = sem comentário
     * @param bool   $bounce   true = TON devolvido se destino não existir
     * @param int    $ttl      Segundos de validade da tx (padrão 60)
     */
    public function buildTransfer(
        string $to,
        int    $amount,
        int    $seqno,
        string $comment = '',
        bool   $bounce  = false,
        int    $ttl     = 60,
    ): Cell {
        $innerMsg = Message::internal(
            dest:    $to,
            amount:  $amount,
            bounce:  $bounce,
            comment: $comment !== '' ? $comment : null,
        )->toCell();

        return WalletV4::buildTransferBody(
            innerMsg:   $innerMsg,
            seqno:      $seqno,
            validUntil: time() + $ttl,
        );
    }
}

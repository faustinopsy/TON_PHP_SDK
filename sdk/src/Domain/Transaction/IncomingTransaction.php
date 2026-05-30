<?php
declare(strict_types=1);

namespace Ton\Domain\Transaction;

/**
 * Value Object que representa uma transação recebida (incoming message).
 * Usado para detecção de pagamento no TonBooks e similares.
 */
final readonly class IncomingTransaction
{
    public function __construct(
        public string  $hash,       // hash da transação (hex)
        public string  $from,       // endereço do remetente (raw workchain:hex)
        public string  $to,         // endereço do destinatário
        public int     $amount,     // valor em nanoTON
        public string  $comment,    // comentário de texto (memo), se presente
        public int     $timestamp,  // unix timestamp
        public int     $lt,         // logical time
    ) {}

    /**
     * Valor em TON (float). Usar apenas para exibição.
     */
    public function amountTon(): float
    {
        return $this->amount / 1_000_000_000;
    }

    /**
     * Constrói a partir do JSON bruto da API TonCenter getTransactions.
     * Retorna null se a transação não tiver mensagem incoming (saída pura).
     *
     * @param array<string, mixed> $raw
     */
    public static function fromApiResponse(array $raw): ?self
    {
        // A API retorna tanto txs de entrada quanto de saída.
        // Transações de entrada têm "in_msg" com source preenchido.
        $inMsg = $raw['in_msg'] ?? null;
        if (!is_array($inMsg) || empty($inMsg['source'])) {
            return null; // transação de saída — ignorar
        }

        $hash    = (string) ($raw['transaction_id']['hash'] ?? '');
        $from    = (string) $inMsg['source'];
        $to      = (string) ($inMsg['destination'] ?? '');
        $amount  = (int)    ($inMsg['value'] ?? 0);
        $lt      = (int)    ($raw['transaction_id']['lt'] ?? 0);
        $time    = (int)    ($raw['utime'] ?? 0);

        // Comentário: o payload da msg pode ser texto simples (op=0)
        // ou vazio se a msg não tiver comment
        $comment = self::extractComment($inMsg);

        return new self(
            hash:      $hash,
            from:      $from,
            to:        $to,
            amount:    $amount,
            comment:   $comment,
            timestamp: $time,
            lt:        $lt,
        );
    }

    /**
     * Extrai o comentário de texto de uma mensagem TON.
     * O campo "msg_data" pode conter "text" (API v2 já decodifica) ou "body" em base64.
     *
     * @param array<string, mixed> $msg
     */
    private static function extractComment(array $msg): string
    {
        // 1. Campo "message" já vem decodificado pela TonCenter API v2 — preferir sempre
        $message = $msg['message'] ?? '';
        if (is_string($message) && $message !== '') {
            return $message;
        }

        // 2. Fallback: msg_data.text vem em Base64 — decodificar
        $msgData = $msg['msg_data'] ?? [];
        if (is_array($msgData) && isset($msgData['text']) && (string) $msgData['text'] !== '') {
            $decoded = base64_decode((string) $msgData['text'], strict: true);
            if ($decoded !== false) {
                return $decoded;
            }
        }

        return '';
    }
}

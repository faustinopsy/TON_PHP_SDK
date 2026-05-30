<?php
declare(strict_types=1);

namespace Ton\Transaction;

use Ton\Address\TonAddress;
use Ton\Cell\Cell;
use Ton\Cell\CellBuilder;

/**
 * Monta uma Internal Message Cell da TON.
 *
 * Formato TL-B (simplificado para transfer comum):
 *   int_msg_info$0
 *   ihr_disabled:Bool    = true  (1)
 *   bounce:Bool          = flag
 *   bounced:Bool         = false (0)
 *   src:MsgAddress       = addr_none (00)
 *   dest:MsgAddress      = addr_std
 *   value:CurrencyCollection (Coins)
 *   ihr_fee:Coins        = 0
 *   fwd_fee:Coins        = 0
 *   created_lt:uint64    = 0
 *   created_at:uint32    = 0
 *   init:Maybe StateInit = 0 (none)
 *   body:Either Cell     = bit 0 (inline) ou 1 (ref)
 */
final class Message
{
    private function __construct(
        public readonly TonAddress $dest,
        public readonly int        $amount,    // nanoTON
        public readonly bool       $bounce,
        public readonly ?string    $comment,   // texto simples, null = sem comentário
    ) {}

    public static function internal(
        string|TonAddress $dest,
        int               $amount,
        bool              $bounce  = false,
        ?string           $comment = null,
    ): self {
        return new self(
            dest:    is_string($dest) ? TonAddress::parse($dest) : $dest,
            amount:  $amount,
            bounce:  $bounce,
            comment: $comment,
        );
    }

    /**
     * Serializa a mensagem interna como Cell.
     * Este Cell é passado como referência na transfer body do WalletV4.
     */
    public function toCell(): Cell
    {
        $builder = CellBuilder::new();

        // int_msg_info$0
        $builder->writeBit(0);                   // tag = 0 (internal)
        $builder->writeBit(1);                   // ihr_disabled = true
        $builder->writeBit($this->bounce ? 1:0); // bounce
        $builder->writeBit(0);                   // bounced = false
        $builder->writeAddress(null);            // src = addr_none (2 bits)
        $builder->writeAddress($this->dest);     // dest (267 bits)
        $builder->writeCoins($this->amount);     // value

        // Extras que ficam zerados em txs simples
        $builder->writeBit(0);                   // no extra currencies
        $builder->writeCoins(0);                 // ihr_fee = 0
        $builder->writeCoins(0);                 // fwd_fee = 0
        $builder->writeUint(0, 64);              // created_lt = 0
        $builder->writeUint(0, 32);              // created_at = 0
        $builder->writeBit(0);                   // init = nothing
        $builder->writeBit(0);                   // body inline (não ref)

        // Body: comentário como texto simples (op=0 + UTF-8)
        if ($this->comment !== null && $this->comment !== '') {
            $builder->writeUint(0, 32);           // op = 0x00000000
            $builder->writeBytes($this->comment);
        }

        return $builder->build();
    }
}

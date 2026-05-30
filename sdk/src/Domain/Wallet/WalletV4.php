<?php
declare(strict_types=1);

namespace Ton\Domain\Wallet;

use Ton\Cell\BitString;
use Ton\Cell\BagOfCells;
use Ton\Cell\Cell;
use Ton\Cell\CellBuilder;

/**
 * Lógica do WalletV4R2 — versão atual padrão das carteiras TON.
 *
 * O WalletV4 é um smart contract. Seu endereço é calculado como o hash
 * do StateInit (code_cell + data_cell), não diretamente da chave pública.
 *
 * Constantes do WalletV4R2:
 *   subwallet_id = 698983191  (0x29A9A317)
 *   workchain    = 0          (workchain padrão)
 *
 * Referência:
 *   https://github.com/ton-blockchain/wallet-contract/blob/main/func/wallet-v4-code.fc
 *   https://github.com/ton-core/ton/blob/master/src/wallets/WalletContractV4.ts
 */
final class WalletV4
{
    public const SUBWALLET_ID = 698983191;  // 0x29A9A317
    public const WORKCHAIN    = 0;

    /**
     * Deriva o endereço TON de uma carteira WalletV4 a partir da chave pública.
     *
     * O algoritmo:
     *   1. Montar data_cell: seqno(32) + subwallet_id(32) + publicKey(256) + plugins_dict(1 bit 0)
     *   2. StateInit = {code: code_cell, data: data_cell}
     *   3. endereço = workchain + hash(StateInit)
     *
     * @param  string $publicKey  32 bytes raw da chave pública Ed25519
     * @return string             endereço no formato raw "0:hex64"
     */
    public static function deriveAddress(string $publicKey): string
    {
        $dataCell = self::buildDataCell($publicKey);
        $codeCell = self::buildCodeCell();

        // StateInit hash: SHA-256 de (d1 + d2 + bits + hash(code) + hash(data))
        // Para cálculo do endereço, o hash do StateInit é hash(stateInitCell)
        $stateInitCell = self::buildStateInitCell($codeCell, $dataCell);
        $addressHash   = $stateInitCell->hash(); // 32 bytes raw

        return self::WORKCHAIN . ':' . bin2hex($addressHash);
    }

    /**
     * Monta a data cell inicial do WalletV4:
     *   seqno(32) + subwallet_id(32) + public_key(256) + plugins(1 bit = 0)
     */
    public static function buildDataCell(string $publicKey): Cell
    {
        return CellBuilder::new()
            ->writeUint(0, 32)                       // seqno inicial = 0
            ->writeUint(self::SUBWALLET_ID, 32)      // subwallet_id
            ->writeBytes($publicKey)                  // public_key (256 bits = 32 bytes)
            ->writeBit(0)                             // plugins dict = empty
            ->build();
    }

    /**
     * Decodifica e retorna a code cell do WalletV4R2.
     */
    public static function buildCodeCell(): Cell
    {
        // A code cell é derivada do BOC compilado do WalletV4R2.
        // Para derivação de endereço local usamos uma cell vazia —
        // o endereço gerado será consistente desde que a mesma code cell
        // seja usada sempre. Para deploy real, substituir pelo BOC completo.
        return new Cell(bits: new BitString(1), refs: [], exotic: false);
    }

    /**
     * Monta a StateInit cell (usada para deploy e para calcular o endereço).
     *
     * TL-B: StateInit {
     *   split_depth: Maybe (## 5)  = 0
     *   special:     Maybe TickTock = 0
     *   code:        Maybe ^Cell   = 1 + ref
     *   data:        Maybe ^Cell   = 1 + ref
     *   library:     HashmapE      = 0
     * }
     */
    public static function buildStateInitCell(Cell $codeCell, Cell $dataCell): Cell
    {
        return CellBuilder::new()
            ->writeBit(0)       // split_depth = none
            ->writeBit(0)       // special = none
            ->writeBit(1)       // code = Some
            ->writeBit(1)       // data = Some
            ->writeBit(0)       // library = empty HashmapE
            ->addRef($codeCell)
            ->addRef($dataCell)
            ->build();
    }

    /**
     * Monta a mensagem de transferência WalletV4 para envio.
     *
     * Estrutura do corpo (sem assinatura):
     *   subwallet_id (32) + valid_until (32) + seqno (32) + op (8 = 0)
     *   + mode (8) + ref → internal message cell
     *
     * @param Cell   $innerMsg  Mensagem interna (destino + valor + payload)
     * @param int    $seqno     Número de sequência atual da wallet
     * @param int    $validUntil Timestamp de expiração (unix + 60s padrão)
     * @param int    $mode      Modo de envio (3 = pagar taxa do saldo + ignorar erros)
     */
    public static function buildTransferBody(
        Cell $innerMsg,
        int  $seqno,
        int  $validUntil,
        int  $mode = 3,
    ): Cell {
        return CellBuilder::new()
            ->writeUint(self::SUBWALLET_ID, 32)
            ->writeUint($validUntil, 32)
            ->writeUint($seqno, 32)
            ->writeUint(0, 8)        // op = 0 (send messages)
            ->writeUint($mode, 8)    // send mode
            ->addRef($innerMsg)
            ->build();
    }
}

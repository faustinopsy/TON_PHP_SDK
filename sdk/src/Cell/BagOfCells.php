<?php
declare(strict_types=1);

namespace Ton\Cell;

use Ton\Exception\TonException;

/**
 * Serializa/deserializa uma árvore de Cells em BOC (Bag of Cells).
 *
 * O BOC é o formato binário que a API TonCenter aceita como transação.
 * A serialização segue o formato "generic BOC" da spec TL-B da TON.
 *
 * Formato do header BOC genérico (magic 0xB5EE9C72):
 *   4 bytes  — magic: 0xB5EE9C72
 *   1 byte   — flags: has_idx(1) | has_crc32c(1) | has_cache_bits(1) | flags(2) | size(3)
 *              Para serialização simples: 0x01 (size=1, sem índice, sem CRC)
 *   1 byte   — off_bytes: tamanho em bytes dos offsets (normalmente 1 ou 2)
 *   N bytes  — cells_count   (size bytes)
 *   N bytes  — roots_count   (size bytes, sempre 1 para transações)
 *   N bytes  — absent_count  (size bytes, sempre 0)
 *   N bytes  — tot_cells_size (off_bytes bytes)
 *   N bytes  — root_list: índices das células raiz (roots_count × size bytes)
 *   dados    — células serializadas em ordem BFS (raiz primeiro)
 *
 * Referência: https://docs.ton.org/develop/data-formats/cell-boc
 * Implementação de referência: @ton/core BagOfCells.ts
 */
final class BagOfCells
{
    private const MAGIC = "\xB5\xEE\x9C\x72";

    /**
     * Serializa uma Cell raiz para BOC e retorna em base64.
     * Este base64 é enviado direto para a API TonCenter (campo "boc").
     */
    public static function toBase64(Cell $root): string
    {
        return base64_encode(self::serialize($root));
    }

    /**
     * Serializa uma Cell raiz para bytes BOC raw.
     */
    public static function serialize(Cell $root): string
    {
        // 1. Coletar todas as células em ordem BFS, deduplicar por hash
        $ordered = [];   // Cell[] em ordem de visita (raiz → filhos)
        $hashMap = [];   // hash → índice

        self::collectCells($root, $ordered, $hashMap);

        $cellCount = count($ordered);

        // 2. Serializar cada célula individualmente
        $cellsBin = '';
        foreach ($ordered as $cell) {
            $cellsBin .= self::serializeCell($cell, $hashMap);
        }

        // 3. Calcular tamanhos para o header
        // size: número de bytes para representar cell_count (normalmente 1 para txs simples)
        $size     = self::bytesNeeded($cellCount);
        // off_bytes: número de bytes para representar tot_cells_size
        $offBytes = self::bytesNeeded(strlen($cellsBin));

        // 4. Montar header
        //    flags byte: b7=has_idx(0) b6=has_crc32c(0) b5=has_cache_bits(0)
        //                b4-b3=flags(00) b2-b0=size(N)
        $flagsByte = $size & 0x07;

        $rootIdx = 0; // raiz é sempre o índice 0

        $header  = self::MAGIC;
        $header .= chr($flagsByte);
        $header .= chr($offBytes);
        $header .= self::packUint($cellCount,          $size);     // cells_count
        $header .= self::packUint(1,                   $size);     // roots_count = 1
        $header .= self::packUint(0,                   $size);     // absent_count = 0
        $header .= self::packUint(strlen($cellsBin),   $offBytes); // tot_cells_size
        $header .= self::packUint($rootIdx,            $size);     // root_list[0]

        return $header . $cellsBin;
    }

    // ── Coleta BFS ────────────────────────────────────────────────────────────

    /**
     * Percorre a árvore em BFS, acumulando cada Cell única (por hash) em $ordered.
     * Garante que filhos aparecem DEPOIS dos pais — requisito do formato BOC.
     *
     * @param Cell[]          $ordered   saída: células em ordem de serialização
     * @param array<string,int> $hashMap saída: hash hex → índice em $ordered
     */
    private static function collectCells(Cell $cell, array &$ordered, array &$hashMap): void
    {
        $hash = $cell->hashHex();
        if (isset($hashMap[$hash])) {
            return; // já visitada (deduplicação)
        }

        // Primeiro registrar este nó…
        $hashMap[$hash] = count($ordered);
        $ordered[]      = $cell;

        // …depois descer nos filhos
        foreach ($cell->refs as $ref) {
            self::collectCells($ref, $ordered, $hashMap);
        }
    }

    // ── Serialização de célula individual ────────────────────────────────────

    /**
     * Serializa uma Cell no formato:
     *   1 byte  — d1: refs_descriptor
     *   1 byte  — d2: bits_descriptor
     *   N bytes — dados dos bits (com padding TON)
     *   M bytes — índices das refs (1 byte cada para ≤255 células)
     *
     * @param array<string,int> $hashMap
     */
    private static function serializeCell(Cell $cell, array $hashMap): string
    {
        $bitsLen = $cell->bits->getLength();

        // d1 = refs_count | (isExotic ? 8 : 0)
        $d1 = $cell->getRefCount() | ($cell->exotic ? 8 : 0);

        // d2 = floor(bits/8)*2 + (bits%8 != 0 ? 1 : 0)
        $d2 = intdiv($bitsLen, 8) * 2 + ($bitsLen % 8 !== 0 ? 1 : 0);

        $out  = chr($d1) . chr($d2);
        $out .= $cell->bits->toBytesWithPadding();

        foreach ($cell->refs as $ref) {
            $refIdx = $hashMap[$ref->hashHex()]
                ?? throw new TonException('BOC: ref cell not found in hashMap');
            $out .= chr($refIdx); // índice 1 byte (suficiente para ≤255 células)
        }

        return $out;
    }

    // ── Utilitários ───────────────────────────────────────────────────────────

    /** Quantos bytes são necessários para representar $value */
    private static function bytesNeeded(int $value): int
    {
        if ($value === 0) return 1;
        $n = 0;
        $v = $value;
        while ($v > 0) {
            $v >>= 8;
            $n++;
        }
        return $n;
    }

    /** Empacota $value em $bytes bytes big-endian */
    private static function packUint(int $value, int $bytes): string
    {
        $result = '';
        for ($i = $bytes - 1; $i >= 0; $i--) {
            $result .= chr(($value >> ($i * 8)) & 0xFF);
        }
        return $result;
    }
}

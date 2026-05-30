<?php
declare(strict_types=1);

namespace Ton\Cell;

use Ton\Exception\TonException;

/**
 * Uma Cell da blockchain TON.
 *
 * Estrutura:
 *   - Até 1023 bits de dados (BitString)
 *   - Até 4 referências a outras Cells
 *   - Um hash SHA-256 que a identifica unicamente
 *
 * A Cell é imutável após criação — use CellBuilder para construção.
 *
 * Referência (hash canônico): https://docs.ton.org/develop/data-formats/cell-boc
 */
final class Cell
{
    public const MAX_BITS = 1023;
    public const MAX_REFS = 4;

    /** @param Cell[] $refs */
    public function __construct(
        public readonly BitString $bits,
        public readonly array     $refs   = [],
        public readonly bool      $exotic = false,
    ) {
        if (count($this->refs) > self::MAX_REFS) {
            throw new TonException(
                'Cell cannot have more than ' . self::MAX_REFS . ' refs. Got: ' . count($this->refs)
            );
        }
    }

    /**
     * Hash SHA-256 canônico da Cell (32 bytes raw).
     *
     * O hash é calculado sobre a representação canônica:
     *   d1 (1 byte)  — número de refs + flag exotic
     *   d2 (1 byte)  — número de bytes de dados (com padding)
     *   dados        — bytes do BitString (sem padding TON aqui, raw)
     *   hashes refs  — concatenação dos hashes das Cells referenciadas
     *
     * Referência exata: https://docs.ton.org/develop/data-formats/cell-boc#cell-hash
     */
    public function hash(): string
    {
        return hash('sha256', $this->getRepr(), binary: true);
    }

    /** Hash em hex (64 chars) */
    public function hashHex(): string
    {
        return bin2hex($this->hash());
    }

    /**
     * Representação canônica para cálculo de hash (TVM spec).
     *
     * d1 = len(refs) | (isExotic ? 8 : 0)
     * d2 = floor(bits / 8) * 2 + (bits % 8 != 0 ? 1 : 0)
     */
    private function getRepr(): string
    {
        $bitsLen = $this->bits->getLength();

        $d1 = count($this->refs) | ($this->exotic ? 8 : 0);
        $d2 = intdiv($bitsLen, 8) * 2 + ($bitsLen % 8 !== 0 ? 1 : 0);

        $repr  = chr($d1) . chr($d2);
        $repr .= $this->bits->toBytesWithPadding();

        foreach ($this->refs as $ref) {
            $repr .= $ref->hash();
        }

        return $repr;
    }

    /** Número de bits de dados */
    public function getBitLength(): int
    {
        return $this->bits->getLength();
    }

    /** Número de referências */
    public function getRefCount(): int
    {
        return count($this->refs);
    }
}

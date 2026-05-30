<?php
declare(strict_types=1);

namespace Ton\Cell;

use Ton\Exception\TonException;

/**
 * Leitor sequencial de uma Cell — o inverso do CellBuilder.
 *
 * Mantém um cursor de leitura de bits e um cursor de referências.
 * Cada leitura avança o cursor correspondente.
 *
 * Uso:
 *   $slice = CellSlice::fromCell($cell);
 *   $op    = $slice->readUint(32);
 *   $addr  = $slice->readAddress();
 */
final class CellSlice
{
    private int $bitCursor = 0;
    private int $refCursor = 0;

    private function __construct(
        private readonly Cell $cell,
    ) {}

    public static function fromCell(Cell $cell): self
    {
        return new self($cell);
    }

    // ── Leitura de bits ───────────────────────────────────────────────────────

    /** Lê um único bit (0 ou 1) */
    public function readBit(): int
    {
        $bit = $this->cell->bits->getBit($this->bitCursor);
        $this->bitCursor++;
        return $bit;
    }

    /** Lê $bits bits como inteiro sem sinal (big-endian) */
    public function readUint(int $bits): int
    {
        $this->assertBitsAvailable($bits);

        $result = 0;
        for ($i = 0; $i < $bits; $i++) {
            $result = ($result << 1) | $this->readBit();
        }
        return $result;
    }

    /** Lê $bits bits como inteiro com sinal (complemento a dois) */
    public function readInt(int $bits): int
    {
        $unsigned = $this->readUint($bits);
        // Se o bit mais significativo é 1, é negativo
        if ($bits > 0 && ($unsigned >> ($bits - 1)) & 1) {
            return $unsigned - (1 << $bits);
        }
        return $unsigned;
    }

    /** Lê $n bytes como string binária */
    public function readBytes(int $n): string
    {
        $this->assertBitsAvailable($n * 8);

        $result = '';
        for ($i = 0; $i < $n; $i++) {
            $result .= chr($this->readUint(8));
        }
        return $result;
    }

    /**
     * Lê um endereço TON (addr_std = 267 bits).
     * Retorna null para addr_none.
     */
    public function readAddress(): ?string
    {
        $type = $this->readUint(2);

        if ($type === 0b00) {
            return null; // addr_none
        }

        if ($type !== 0b10) {
            throw new TonException("Unsupported address type: {$type}");
        }

        $anycast   = $this->readBit(); // anycast flag (deve ser 0)
        if ($anycast !== 0) {
            throw new TonException('Anycast addresses are not supported');
        }

        $workchain = $this->readInt(8);
        $hashBytes = $this->readBytes(32);

        // Retornar no formato raw: workchain:hex
        return $workchain . ':' . bin2hex($hashBytes);
    }

    /**
     * Lê um valor Coins (VarUInteger 16) em nanoTON.
     */
    public function readCoins(): int
    {
        $len = $this->readUint(4); // número de bytes
        if ($len === 0) {
            return 0;
        }

        $result = 0;
        for ($i = 0; $i < $len; $i++) {
            $result = ($result << 8) | $this->readUint(8);
        }
        return $result;
    }

    // ── Referências ───────────────────────────────────────────────────────────

    /** Lê a próxima referência como novo CellSlice */
    public function readRef(): self
    {
        if ($this->refCursor >= $this->cell->getRefCount()) {
            throw new TonException(
                'CellSlice: no more refs. refCursor=' . $this->refCursor .
                ', refs=' . $this->cell->getRefCount()
            );
        }
        return self::fromCell($this->cell->refs[$this->refCursor++]);
    }

    // ── Estado ────────────────────────────────────────────────────────────────

    public function remainingBits(): int
    {
        return $this->cell->getBitLength() - $this->bitCursor;
    }

    public function remainingRefs(): int
    {
        return $this->cell->getRefCount() - $this->refCursor;
    }

    public function isEnd(): bool
    {
        return $this->remainingBits() === 0 && $this->remainingRefs() === 0;
    }

    private function assertBitsAvailable(int $bits): void
    {
        if ($bits > $this->remainingBits()) {
            throw new TonException(
                "CellSlice: not enough bits. Need {$bits}, have {$this->remainingBits()}"
            );
        }
    }
}

<?php
declare(strict_types=1);

namespace Ton\Cell;

use Ton\Address\TonAddress;
use Ton\Exception\TonException;

/**
 * Builder fluente para construir Cells.
 *
 * Uso:
 *   $cell = CellBuilder::new()
 *       ->writeUint(698983191, 32)  // subwallet_id
 *       ->writeUint($validUntil, 32)
 *       ->writeUint($seqno, 32)
 *       ->writeUint(0, 8)           // op = 0 (send)
 *       ->addRef($innerCell)
 *       ->build();
 */
final class CellBuilder
{
    private BitString $bits;
    /** @var Cell[] */
    private array $refs = [];

    public function __construct()
    {
        $this->bits = new BitString(Cell::MAX_BITS);
    }

    public static function new(): self
    {
        return new self();
    }

    // ── Escrita de bits ───────────────────────────────────────────────────────

    public function writeBit(int $bit): self
    {
        $this->bits->writeBit($bit);
        return $this;
    }

    /** Escreve inteiro sem sinal de $bits bits */
    public function writeUint(int|string $value, int $bits): self
    {
        $this->bits->writeUint($value, $bits);
        return $this;
    }

    /** Escreve inteiro com sinal de $bits bits */
    public function writeInt(int $value, int $bits): self
    {
        $this->bits->writeInt($value, $bits);
        return $this;
    }

    /** Escreve buffer de bytes raw */
    public function writeBytes(string $bytes): self
    {
        $this->bits->writeBytes($bytes);
        return $this;
    }

    /**
     * Escreve um endereço TON (267 bits: addr_std).
     * Aceita TonAddress ou string em qualquer formato TON.
     */
    public function writeAddress(TonAddress|string|null $address): self
    {
        if ($address === null) {
            $this->bits->writeAddress(null);
            return $this;
        }

        if (is_string($address)) {
            $address = TonAddress::parse($address);
        }

        $this->bits->writeAddress($address->getHashBytes(), $address->getWorkchain());
        return $this;
    }

    /**
     * Escreve um valor em nanoTON no formato Coins (VarUInteger 16).
     * Aceita int (nanoTON) ou string decimal.
     */
    public function writeCoins(int|string $nanoTon): self
    {
        $value = is_string($nanoTon) ? (int) $nanoTon : $nanoTon;
        $this->bits->writeCoins($value);
        return $this;
    }

    /**
     * Escreve uma string UTF-8 como comentário (prefixada com op 0x00000000).
     * Formato padrão de comentário de transferência TON.
     */
    public function writeComment(string $text): self
    {
        $this->writeUint(0, 32); // op = 0x00000000 → texto simples
        $this->writeBytes($text);
        return $this;
    }

    // ── Referências ───────────────────────────────────────────────────────────

    /** Adiciona uma Cell como referência (máximo 4) */
    public function addRef(Cell $cell): self
    {
        if (count($this->refs) >= Cell::MAX_REFS) {
            throw new TonException(
                'CellBuilder: cannot add more than ' . Cell::MAX_REFS . ' refs'
            );
        }
        $this->refs[] = $cell;
        return $this;
    }

    // ── Build ─────────────────────────────────────────────────────────────────

    /** Constrói e retorna a Cell imutável */
    public function build(): Cell
    {
        return new Cell(
            bits:  $this->bits,
            refs:  $this->refs,
        );
    }

    // ── Inspeção ──────────────────────────────────────────────────────────────

    public function getBitsLength(): int  { return $this->bits->getLength(); }
    public function getRefCount(): int    { return count($this->refs); }
    public function availableBits(): int  { return Cell::MAX_BITS - $this->bits->getLength(); }
}

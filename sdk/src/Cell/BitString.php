<?php
declare(strict_types=1);

namespace Ton\Cell;

use Ton\Exception\TonException;

/**
 * Sequência de bits — unidade base de uma Cell na TON.
 *
 * Uma Cell pode ter até 1023 bits. Esta classe mantém os bits em um buffer
 * de bytes e um cursor de escrita. A leitura é feita via CellSlice.
 *
 * Referência: https://github.com/ton-core/ton-core/blob/master/src/boc/BitString.ts
 */
final class BitString
{
    private string $buffer;
    private int    $length;     // número de bits escritos
    private int    $capacity;   // capacidade máxima em bits

    public function __construct(int $capacity = 1023)
    {
        $this->capacity = $capacity;
        $this->buffer   = str_repeat("\x00", (int) ceil($capacity / 8));
        $this->length   = 0;
    }

    // ── Escrita ───────────────────────────────────────────────────────────────

    /** Escreve um único bit (0 ou 1) */
    public function writeBit(int $bit): void
    {
        if ($this->length >= $this->capacity) {
            throw new TonException(
                "BitString overflow: capacity is {$this->capacity} bits"
            );
        }

        if ($bit !== 0) {
            $byteIdx = intdiv($this->length, 8);
            $bitIdx  = 7 - ($this->length % 8);
            $b       = ord($this->buffer[$byteIdx]);
            $b      |= (1 << $bitIdx);
            $this->buffer[$byteIdx] = chr($b);
        }

        $this->length++;
    }

    /**
     * Escreve um inteiro sem sinal de $bits bits (big-endian).
     * Aceita int ou string hex (ex: "0x1A").
     */
    public function writeUint(int|string $value, int $bits): void
    {
        if (is_string($value)) {
            $value = hexdec(ltrim($value, '0x'));
        }

        if ($bits <= 0) {
            return;
        }

        for ($i = $bits - 1; $i >= 0; $i--) {
            $this->writeBit(($value >> $i) & 1);
        }
    }

    /**
     * Escreve um inteiro com sinal de $bits bits (complemento a dois, big-endian).
     */
    public function writeInt(int $value, int $bits): void
    {
        if ($bits === 1) {
            $this->writeBit($value & 1);
            return;
        }

        if ($value < 0) {
            // Complemento a dois: 2^bits + value
            $value = (1 << $bits) + $value;
        }

        $this->writeUint($value, $bits);
    }

    /** Escreve todos os bytes de um buffer binário */
    public function writeBytes(string $bytes): void
    {
        $len = strlen($bytes);
        for ($i = 0; $i < $len; $i++) {
            $this->writeUint(ord($bytes[$i]), 8);
        }
    }

    /**
     * Escreve um endereço TON no formato addr_std (267 bits total):
     *   2 bits  — tag (10 = addr_std)
     *   1 bit   — anycast = 0
     *   8 bits  — workchain (int8)
     *   256 bits— hash (32 bytes)
     *
     * Para addr_none (endereço nulo), escreve 00 (2 bits).
     *
     * @param string|null $hashBytes  32 bytes raw do hash do endereço; null = addr_none
     */
    public function writeAddress(?string $hashBytes, int $workchain = 0): void
    {
        if ($hashBytes === null) {
            $this->writeBit(0); // addr_none$00
            $this->writeBit(0);
            return;
        }

        if (strlen($hashBytes) !== 32) {
            throw new TonException(
                'Address hash must be 32 bytes. Got: ' . strlen($hashBytes)
            );
        }

        $this->writeBit(1);  // addr_std$10
        $this->writeBit(0);
        $this->writeBit(0);  // anycast = Maybe Anycast = none

        // workchain: int8 (signed)
        $wc = $workchain < 0 ? $workchain + 256 : $workchain;
        $this->writeUint($wc, 8);

        $this->writeBytes($hashBytes);
    }

    /**
     * Escreve uma Coins (nanoTON) em formato VarUInteger 16.
     * Formato: 4 bits de comprimento N, depois N bytes do valor.
     */
    public function writeCoins(int $nanoTon): void
    {
        if ($nanoTon === 0) {
            $this->writeUint(0, 4); // 0 bytes de dados
            return;
        }

        // Calcular quantos bytes são necessários
        $hex   = dechex($nanoTon);
        if (strlen($hex) % 2 !== 0) {
            $hex = '0' . $hex;
        }
        $bytes = hex2bin($hex);
        if ($bytes === false) {
            throw new TonException("Invalid hex when encoding Coins value: {$nanoTon}");
        }
        $len = strlen($bytes);

        $this->writeUint($len, 4);   // número de bytes (máx 15)
        $this->writeBytes($bytes);
    }

    // ── Leitura e acesso ──────────────────────────────────────────────────────

    /** Lê um bit na posição $index (0-indexed) */
    public function getBit(int $index): int
    {
        if ($index >= $this->length) {
            throw new TonException("BitString read out of bounds: index {$index}, length {$this->length}");
        }

        $byteIdx = intdiv($index, 8);
        $bitIdx  = 7 - ($index % 8);
        return (ord($this->buffer[$byteIdx]) >> $bitIdx) & 1;
    }

    public function getLength(): int  { return $this->length; }
    public function getCapacity(): int { return $this->capacity; }

    /**
     * Retorna os bytes do buffer com padding TON-canonical.
     *
     * O padding TON consiste em adicionar um bit 1 após o último bit de dados,
     * seguido de zeros até completar o byte. Isso permite ao leitor saber
     * exatamente quantos bits de dados existem.
     */
    public function toBytes(): string
    {
        $byteLen = (int) ceil($this->length / 8);
        return substr($this->buffer, 0, $byteLen);
    }

    /**
     * Retorna os bytes COM o padding TON (bit 1 + zeros) para serialização BOC.
     *
     * Cria um clone com capacidade suficiente para o padding,
     * independente da capacidade original.
     */
    public function toBytesWithPadding(): string
    {
        // Capacidade mínima = bits atuais + 8 (garante espaço para padding + alinhamento)
        $padCapacity = $this->length + 8;
        $clone = new self($padCapacity);
        // Copiar bits existentes
        for ($i = 0; $i < $this->length; $i++) {
            $clone->writeBit($this->getBit($i));
        }
        // Escrever o bit de padding
        $clone->writeBit(1);
        while ($clone->length % 8 !== 0) {
            $clone->writeBit(0);
        }
        return $clone->toBytes();
    }

    /** Número de bytes completos + 1 se houver bits incompletos */
    public function getByteLength(): int
    {
        return (int) ceil($this->length / 8);
    }

    /** true se todos os bits estão alinhados em byte (length % 8 === 0) */
    public function isAligned(): bool
    {
        return $this->length % 8 === 0;
    }
}

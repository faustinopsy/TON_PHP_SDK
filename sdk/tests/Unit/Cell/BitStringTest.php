<?php
declare(strict_types=1);

namespace Ton\Tests\Unit\Cell;

use PHPUnit\Framework\TestCase;
use Ton\Cell\BitString;
use Ton\Exception\TonException;

final class BitStringTest extends TestCase
{
    // ── writeBit / getBit ─────────────────────────────────────────────────────

    public function test_write_and_read_single_bit_one(): void
    {
        $bs = new BitString(8);
        $bs->writeBit(1);
        $this->assertSame(1, $bs->getBit(0));
        $this->assertSame(1, $bs->getLength());
    }

    public function test_write_and_read_single_bit_zero(): void
    {
        $bs = new BitString(8);
        $bs->writeBit(0);
        $this->assertSame(0, $bs->getBit(0));
    }

    public function test_write_multiple_bits_preserves_order(): void
    {
        $bs = new BitString(8);
        foreach ([1, 0, 1, 1, 0] as $bit) {
            $bs->writeBit($bit);
        }
        $this->assertSame(1, $bs->getBit(0));
        $this->assertSame(0, $bs->getBit(1));
        $this->assertSame(1, $bs->getBit(2));
        $this->assertSame(1, $bs->getBit(3));
        $this->assertSame(0, $bs->getBit(4));
    }

    public function test_overflow_throws(): void
    {
        $bs = new BitString(4);
        $bs->writeBit(1); $bs->writeBit(0); $bs->writeBit(1); $bs->writeBit(0);

        $this->expectException(TonException::class);
        $this->expectExceptionMessageMatches('/overflow/');
        $bs->writeBit(1);
    }

    public function test_read_out_of_bounds_throws(): void
    {
        $bs = new BitString(8);
        $bs->writeBit(1);

        $this->expectException(TonException::class);
        $bs->getBit(5);
    }

    // ── writeUint ─────────────────────────────────────────────────────────────

    public function test_write_uint_8_bits(): void
    {
        $bs = new BitString(8);
        $bs->writeUint(0b10110100, 8);

        $this->assertSame(8, $bs->getLength());
        // Verificar byte resultante
        $this->assertSame(chr(0b10110100), $bs->toBytes());
    }

    public function test_write_uint_4_bits_value_15(): void
    {
        $bs = new BitString(8);
        $bs->writeUint(15, 4); // 1111

        $this->assertSame(1, $bs->getBit(0));
        $this->assertSame(1, $bs->getBit(1));
        $this->assertSame(1, $bs->getBit(2));
        $this->assertSame(1, $bs->getBit(3));
    }

    public function test_write_uint_32_bits(): void
    {
        $bs    = new BitString(32);
        $value = 698983191; // WalletV4 subwallet_id
        $bs->writeUint($value, 32);

        $this->assertSame(32, $bs->getLength());
        $this->assertSame(pack('N', $value), $bs->toBytes());
    }

    public function test_write_uint_zero(): void
    {
        $bs = new BitString(8);
        $bs->writeUint(0, 8);
        $this->assertSame(str_repeat("\x00", 1), $bs->toBytes());
    }

    // ── writeInt ──────────────────────────────────────────────────────────────

    public function test_write_positive_int(): void
    {
        $bs = new BitString(8);
        $bs->writeInt(5, 8);
        $this->assertSame(chr(5), $bs->toBytes());
    }

    public function test_write_negative_int_twos_complement(): void
    {
        $bs = new BitString(8);
        $bs->writeInt(-1, 8); // complemento a dois de -1 = 0xFF

        $this->assertSame(chr(0xFF), $bs->toBytes());
    }

    // ── writeBytes ────────────────────────────────────────────────────────────

    public function test_write_bytes_round_trip(): void
    {
        $data = "\xDE\xAD\xBE\xEF";
        $bs   = new BitString(32);
        $bs->writeBytes($data);

        $this->assertSame($data, $bs->toBytes());
    }

    // ── writeAddress ──────────────────────────────────────────────────────────

    public function test_write_addr_none_uses_2_bits(): void
    {
        $bs = new BitString(16);
        $bs->writeAddress(null);

        $this->assertSame(2, $bs->getLength());
        $this->assertSame(0, $bs->getBit(0)); // tag 00
        $this->assertSame(0, $bs->getBit(1));
    }

    public function test_write_addr_std_uses_267_bits(): void
    {
        $bs   = new BitString(300);
        $hash = str_repeat("\xAB", 32);
        $bs->writeAddress($hash, 0);

        $this->assertSame(267, $bs->getLength());
    }

    public function test_write_addr_std_tag_is_10(): void
    {
        $bs   = new BitString(300);
        $hash = str_repeat("\x00", 32);
        $bs->writeAddress($hash, 0);

        $this->assertSame(1, $bs->getBit(0)); // tag bit 1
        $this->assertSame(0, $bs->getBit(1)); // tag bit 0 → addr_std = 10
        $this->assertSame(0, $bs->getBit(2)); // anycast = 0
    }

    public function test_write_addr_wrong_hash_length_throws(): void
    {
        $this->expectException(TonException::class);
        $bs = new BitString(300);
        $bs->writeAddress(str_repeat("\x00", 16)); // 16 bytes, precisa 32
    }

    // ── writeCoins ────────────────────────────────────────────────────────────

    public function test_write_coins_zero(): void
    {
        $bs = new BitString(32);
        $bs->writeCoins(0);
        $this->assertSame(4, $bs->getLength()); // só o length nibble
        $this->assertSame(0, $bs->getBit(0));   // length = 0
    }

    public function test_write_coins_1_ton(): void
    {
        $bs      = new BitString(64);
        $nanoTon = 1_000_000_000; // 1 TON
        $bs->writeCoins($nanoTon);

        // 1_000_000_000 = 0x3B9ACA00 = 4 bytes
        // 4 bits length (= 4) + 4×8 bits = 36 bits total
        $this->assertSame(36, $bs->getLength());
    }

    // ── padding ───────────────────────────────────────────────────────────────

    public function test_to_bytes_with_padding_adds_terminator(): void
    {
        $bs = new BitString(16);
        $bs->writeBit(1);
        $bs->writeBit(0);
        $bs->writeBit(1); // 3 bits

        // Com padding: 101 + 1 + 0000 = 10110000 = 0xB0
        $padded = $bs->toBytesWithPadding();
        $this->assertSame(1, strlen($padded));
        $this->assertSame(chr(0b10110000), $padded);
    }

    public function test_to_bytes_with_padding_aligned_adds_extra_byte(): void
    {
        $bs = new BitString(16);
        $bs->writeUint(0xAB, 8); // 8 bits exatos (alinhado)

        // Alinhado → padding = 0x80 num byte extra: 10000000
        $padded = $bs->toBytesWithPadding();
        $this->assertSame(2, strlen($padded));
        $this->assertSame("\xAB\x80", $padded);
    }

    // ── isAligned ─────────────────────────────────────────────────────────────

    public function test_is_aligned_after_8_bits(): void
    {
        $bs = new BitString(8);
        $bs->writeUint(0, 8);
        $this->assertTrue($bs->isAligned());
    }

    public function test_not_aligned_after_3_bits(): void
    {
        $bs = new BitString(8);
        $bs->writeBit(1); $bs->writeBit(0); $bs->writeBit(1);
        $this->assertFalse($bs->isAligned());
    }
}

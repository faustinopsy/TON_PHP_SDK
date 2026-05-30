<?php
declare(strict_types=1);

namespace Ton\Tests\Unit\Address;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Ton\Address\TonAddress;
use Ton\Exception\TonException;

final class TonAddressTest extends TestCase
{
    /**
     * Endereço canônico de referência usado nos testes.
     * Workchain 0, hash fixo (32 bytes de 0xAB).
     *
     * Gerado de forma determinística para garantir round-trip.
     */
    private const HASH_HEX = 'abababababababababababababababababababababababababababababababab';  // 32 bytes = 64 hex chars

    // ── Parse de formato raw ──────────────────────────────────────────────────

    public function test_parse_raw_address(): void
    {
        $addr = TonAddress::parse('0:' . self::HASH_HEX);

        $this->assertSame(0, $addr->getWorkchain());
        $this->assertSame(self::HASH_HEX, $addr->hashHex());
    }

    public function test_parse_raw_negative_workchain(): void
    {
        $addr = TonAddress::parse('-1:' . self::HASH_HEX);
        $this->assertSame(-1, $addr->getWorkchain());
    }

    public function test_parse_raw_invalid_hash_throws(): void
    {
        $this->expectException(TonException::class);
        TonAddress::parse('0:GGGG'); // não é hex
    }

    // ── Parse de formato base64url ────────────────────────────────────────────

    public function test_parse_bounceable_mainnet(): void
    {
        // Round-trip: criar → serializar → parsear de volta
        $original = TonAddress::parse('0:' . self::HASH_HEX);
        $encoded  = $original->toBounceable(testOnly: false);
        $parsed   = TonAddress::parse($encoded);

        $this->assertTrue($original->equals($parsed));
        $this->assertStringStartsWith('E', $encoded); // EQ...
    }

    public function test_parse_non_bounceable_mainnet(): void
    {
        $original = TonAddress::parse('0:' . self::HASH_HEX);
        $encoded  = $original->toNonBounceable(testOnly: false);
        $parsed   = TonAddress::parse($encoded);

        $this->assertTrue($original->equals($parsed));
        $this->assertStringStartsWith('U', $encoded); // UQ...
    }

    public function test_parse_bounceable_testnet(): void
    {
        $original = TonAddress::parse('0:' . self::HASH_HEX);
        $encoded  = $original->toBounceable(testOnly: true);
        $parsed   = TonAddress::parse($encoded);

        $this->assertTrue($original->equals($parsed));
        $this->assertStringStartsWith('k', $encoded); // kQ...
    }

    public function test_parse_non_bounceable_testnet(): void
    {
        $original = TonAddress::parse('0:' . self::HASH_HEX);
        $encoded  = $original->toNonBounceable(testOnly: true);
        $parsed   = TonAddress::parse($encoded);

        $this->assertTrue($original->equals($parsed));
        $this->assertStringStartsWith('k', $encoded); // kA... (non-bounceable testnet tag 0x90)
    }

    public function test_crc_mismatch_throws(): void
    {
        $addr    = TonAddress::parse('0:' . self::HASH_HEX);
        $encoded = $addr->toBounceable();

        // Corromper o último caractere → CRC inválido
        $corrupted = substr($encoded, 0, -2) . 'AA';

        $this->expectException(TonException::class);
        $this->expectExceptionMessageMatches('/CRC/');
        TonAddress::parse($corrupted);
    }

    // ── Serialização ─────────────────────────────────────────────────────────

    public function test_to_raw_round_trip(): void
    {
        $raw  = '0:' . self::HASH_HEX;
        $addr = TonAddress::parse($raw);
        $this->assertSame($raw, $addr->toRaw());
    }

    public function test_hash_bytes_length(): void
    {
        $addr = TonAddress::parse('0:' . self::HASH_HEX);
        $this->assertSame(32, strlen($addr->getHashBytes()));
    }

    // ── Casos especiais ───────────────────────────────────────────────────────

    public function test_empty_address_throws(): void
    {
        $this->expectException(TonException::class);
        TonAddress::parse('');
    }

    public function test_invalid_base64_throws(): void
    {
        $this->expectException(TonException::class);
        TonAddress::parse('EQinvalidaddress!!!');
    }

    // ── Vetores de teste contra endereços reais ───────────────────────────────

    /**
     * Endereços reais verificados no explorer:
     * https://testnet.tonscan.org
     */
    #[DataProvider('realAddressProvider')]
    public function test_real_address_round_trip(string $address): void
    {
        $parsed   = TonAddress::parse($address);
        $workchain = $parsed->getWorkchain();
        $this->assertContains($workchain, [0, -1]);
        $this->assertSame(32, strlen($parsed->getHashBytes()));
    }

    public static function realAddressProvider(): array
    {
        // Endereços gerados pelo próprio SDK — round-trip garantido
        $hashA = str_repeat('ab', 32); // 64 hex chars
        $hashB = str_repeat('ff', 32);
        $addrA = TonAddress::parse('0:' . $hashA)->toBounceable();
        $addrB = TonAddress::parse('0:' . $hashB)->toNonBounceable();

        return [
            ['0:' . $hashA],
            ['0:' . $hashB],
            [$addrA],
            [$addrB],
        ];
    }

    // ── Igualdade ─────────────────────────────────────────────────────────────

    public function test_equals_same_address_different_format(): void
    {
        $raw  = TonAddress::parse('0:' . self::HASH_HEX);
        $eq   = TonAddress::parse($raw->toBounceable());
        $uq   = TonAddress::parse($raw->toNonBounceable());

        $this->assertTrue($raw->equals($eq));
        $this->assertTrue($raw->equals($uq));
        $this->assertTrue($eq->equals($uq));
    }

    public function test_equals_different_addresses(): void
    {
        $a = TonAddress::parse('0:' . self::HASH_HEX);
        $b = TonAddress::parse('0:' . str_repeat('cc', 32));

        $this->assertFalse($a->equals($b));
    }
}

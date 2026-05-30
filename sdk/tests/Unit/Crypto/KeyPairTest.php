<?php
declare(strict_types=1);

namespace Ton\Tests\Unit\Crypto;

use PHPUnit\Framework\TestCase;
use Ton\Crypto\KeyPair;

final class KeyPairTest extends TestCase
{
    public function test_public_key_hex_returns_64_chars(): void
    {
        $kp = new KeyPair(
            secretKey: str_repeat("\x01", 64),
            publicKey: str_repeat("\x02", 32),
        );

        $this->assertSame(64, strlen($kp->publicKeyHex()));
        $this->assertSame(str_repeat('02', 32), $kp->publicKeyHex());
    }

    public function test_secret_key_hex_returns_128_chars(): void
    {
        $kp = new KeyPair(
            secretKey: str_repeat("\xAB", 64),
            publicKey: str_repeat("\xCD", 32),
        );

        $this->assertSame(128, strlen($kp->secretKeyHex()));
    }

    public function test_masked_public_key_hides_middle(): void
    {
        $kp = new KeyPair(
            secretKey: str_repeat("\x00", 64),
            publicKey: str_repeat("\xDE", 32),
        );

        $masked = $kp->maskedPublicKey();
        $this->assertStringContainsString('...', $masked);
        $this->assertStringStartsWith('dededede', $masked);
        $this->assertStringEndsWith('dededede', $masked);
    }

    public function test_mnemonic_is_null_by_default(): void
    {
        $kp = new KeyPair(
            secretKey: str_repeat("\x00", 64),
            publicKey: str_repeat("\x00", 32),
        );

        $this->assertNull($kp->mnemonic);
    }

    public function test_mnemonic_stored_when_provided(): void
    {
        $words = array_fill(0, 24, 'word');
        $kp    = new KeyPair(
            secretKey: str_repeat("\x00", 64),
            publicKey: str_repeat("\x00", 32),
            mnemonic:  $words,
        );

        $this->assertSame($words, $kp->mnemonic);
    }
}

<?php
declare(strict_types=1);

namespace Ton\Tests\Unit\Crypto;

use PHPUnit\Framework\TestCase;
use Ton\Crypto\Ed25519Signer;
use Ton\Exception\CryptoException;

final class Ed25519SignerTest extends TestCase
{
    // ── Vetores determinísticos ───────────────────────────────────────────────
    // Seed: 0x42 repetido 32 vezes
    // Gerado com: sodium_crypto_sign_seed_keypair(str_repeat(chr(0x42), 32))

    private const SEED_HEX = '4242424242424242424242424242424242424242424242424242424242424242';
    private const PK_HEX   = '2152f8d19b791d24453242e15f2eab6cb7cffa7b6a5ed30097960e069881db12';
    // sk = seed_hex (64 chars) + pk_hex (64 chars) = 128 chars
    private const SK_HEX   = '42424242424242424242424242424242424242424242424242424242424242422152f8d19b791d24453242e15f2eab6cb7cffa7b6a5ed30097960e069881db12';
    private const SIG_HEX  = '0c83007e0896a2c5b5471d8182a1e714c6554b759a631e9c50df67c3ca3304690a2f7ea87494946fa8cfc185ca90a7eb4a92d24e91cc1a1f1639c10ac406680a';
    private const MESSAGE   = 'hello ton';

    private Ed25519Signer $signer;

    protected function setUp(): void
    {
        $this->signer = new Ed25519Signer();
    }

    // ── sign() ────────────────────────────────────────────────────────────────

    public function test_sign_with_raw_bytes_produces_known_signature(): void
    {
        $sk  = hex2bin(self::SK_HEX);
        $sig = $this->signer->sign(self::MESSAGE, $sk);

        $this->assertSame(64, strlen($sig));
        $this->assertSame(self::SIG_HEX, bin2hex($sig));
    }

    public function test_sign_accepts_hex_secret_key(): void
    {
        $sig = $this->signer->sign(self::MESSAGE, self::SK_HEX);
        $this->assertSame(self::SIG_HEX, bin2hex($sig));
    }

    public function test_sign_different_messages_produce_different_signatures(): void
    {
        $sk   = hex2bin(self::SK_HEX);
        $sig1 = $this->signer->sign('message one', $sk);
        $sig2 = $this->signer->sign('message two', $sk);

        $this->assertNotSame(bin2hex($sig1), bin2hex($sig2));
    }

    public function test_sign_with_wrong_key_length_throws(): void
    {
        $this->expectException(CryptoException::class);
        $this->expectExceptionMessageMatches('/64 bytes/');
        $this->signer->sign('msg', str_repeat("\x00", 32)); // apenas 32 bytes, precisa de 64
    }

    // ── verify() ─────────────────────────────────────────────────────────────

    public function test_verify_valid_signature_returns_true(): void
    {
        $sig = hex2bin(self::SIG_HEX);
        $pk  = hex2bin(self::PK_HEX);

        $this->assertTrue($this->signer->verify($sig, self::MESSAGE, $pk));
    }

    public function test_verify_accepts_hex_public_key(): void
    {
        $sig = hex2bin(self::SIG_HEX);

        $this->assertTrue($this->signer->verify($sig, self::MESSAGE, self::PK_HEX));
    }

    public function test_verify_wrong_message_returns_false(): void
    {
        $sig = hex2bin(self::SIG_HEX);
        $pk  = hex2bin(self::PK_HEX);

        $this->assertFalse($this->signer->verify($sig, 'wrong message', $pk));
    }

    public function test_verify_tampered_signature_returns_false(): void
    {
        $sig    = hex2bin(self::SIG_HEX);
        $pk     = hex2bin(self::PK_HEX);
        $tampered = $sig ^ str_repeat("\x01", 64); // flip todos os bits

        $this->assertFalse($this->signer->verify($tampered, self::MESSAGE, $pk));
    }

    // ── derivePublicKey() ─────────────────────────────────────────────────────

    public function test_derive_public_key_from_secret_key(): void
    {
        $sk = hex2bin(self::SK_HEX);
        $pk = $this->signer->derivePublicKey($sk);

        $this->assertSame(self::PK_HEX, bin2hex($pk));
    }

    // ── generateKeyPair() ─────────────────────────────────────────────────────

    public function test_generate_keypair_returns_correct_sizes(): void
    {
        $kp = $this->signer->generateKeyPair();

        $this->assertSame(64, strlen($kp->secretKey));
        $this->assertSame(32, strlen($kp->publicKey));
    }

    public function test_generate_keypair_is_random(): void
    {
        $kp1 = $this->signer->generateKeyPair();
        $kp2 = $this->signer->generateKeyPair();

        $this->assertNotSame($kp1->publicKeyHex(), $kp2->publicKeyHex());
    }

    public function test_generated_keypair_can_sign_and_verify(): void
    {
        $kp  = $this->signer->generateKeyPair();
        $msg = 'test payload';
        $sig = $this->signer->sign($msg, $kp->secretKey);

        $this->assertTrue($this->signer->verify($sig, $msg, $kp->publicKey));
    }

    // ── keyPairFromSeed() ─────────────────────────────────────────────────────

    public function test_keypair_from_seed_is_deterministic(): void
    {
        $seed = hex2bin(self::SEED_HEX);
        $kp1  = $this->signer->keyPairFromSeed($seed);
        $kp2  = $this->signer->keyPairFromSeed($seed);

        $this->assertSame($kp1->publicKeyHex(), $kp2->publicKeyHex());
        $this->assertSame(self::PK_HEX, $kp1->publicKeyHex());
    }

    public function test_keypair_from_seed_wrong_length_throws(): void
    {
        $this->expectException(CryptoException::class);
        $this->expectExceptionMessageMatches('/32 bytes/');
        $this->signer->keyPairFromSeed(str_repeat("\x00", 16)); // 16 bytes, precisa de 32
    }
}

<?php
declare(strict_types=1);

namespace Ton\Tests\Unit\Crypto;

use PHPUnit\Framework\TestCase;
use Ton\Crypto\Mnemonic;
use Ton\Crypto\MnemonicValidator;
use Ton\Exception\CryptoException;

final class MnemonicTest extends TestCase
{
    // ── Vetor de teste determinístico ─────────────────────────────────────────
    // 24 palavras "abandon" → PBKDF2-SHA512 → seed → Ed25519
    // Calculado com: hash_pbkdf2('sha512', mnemonic, '', 100000, 64, binary=true)
    private const WORDS_24    = 'abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon abandon';
    private const EXPECTED_PK = '78413cb9ddf1e00c8e2bc47c9afefa98e1f1015f4a1a033ff8632b5886405ab3';
    private const EXPECTED_SEED = '17ad4489425c20a374bc46a2a65f9b697fd1c09c0b9e2c31d2a960c63ef35aab';

    // ── Mnemonic::toKeyPair() ─────────────────────────────────────────────────

    public function test_to_key_pair_produces_known_public_key(): void
    {
        $words = explode(' ', self::WORDS_24);
        $kp    = Mnemonic::toKeyPair($words);

        $this->assertSame(self::EXPECTED_PK, $kp->publicKeyHex());
    }

    public function test_to_key_pair_is_deterministic(): void
    {
        $words = explode(' ', self::WORDS_24);
        $kp1   = Mnemonic::toKeyPair($words);
        $kp2   = Mnemonic::toKeyPair($words);

        $this->assertSame($kp1->publicKeyHex(), $kp2->publicKeyHex());
        $this->assertSame($kp1->secretKeyHex(), $kp2->secretKeyHex());
    }

    public function test_to_key_pair_returns_correct_sizes(): void
    {
        $kp = Mnemonic::toKeyPair(explode(' ', self::WORDS_24));

        $this->assertSame(32, strlen($kp->publicKey),  'publicKey should be 32 bytes');
        $this->assertSame(64, strlen($kp->secretKey),  'secretKey should be 64 bytes');
    }

    public function test_to_key_pair_stores_mnemonic_words(): void
    {
        $words = explode(' ', self::WORDS_24);
        $kp    = Mnemonic::toKeyPair($words);

        $this->assertSame($words, $kp->mnemonic);
    }

    public function test_to_key_pair_secret_key_seed_matches_expected(): void
    {
        $kp   = Mnemonic::toKeyPair(explode(' ', self::WORDS_24));
        // Os primeiros 32 bytes do secretKey são o seed
        $seed = substr($kp->secretKey, 0, 32);

        $this->assertSame(self::EXPECTED_SEED, bin2hex($seed));
    }

    public function test_to_key_pair_secret_key_ends_with_public_key(): void
    {
        $kp = Mnemonic::toKeyPair(explode(' ', self::WORDS_24));
        // Convenção libsodium: secretKey[32..63] == publicKey
        $pkFromSk = substr($kp->secretKey, 32, 32);

        $this->assertSame($kp->publicKey, $pkFromSk);
    }

    // ── Mnemonic::fromString() ────────────────────────────────────────────────

    public function test_from_string_parses_space_separated(): void
    {
        $kpFromArray  = Mnemonic::toKeyPair(explode(' ', self::WORDS_24));
        $kpFromString = Mnemonic::fromString(self::WORDS_24);

        $this->assertSame($kpFromArray->publicKeyHex(), $kpFromString->publicKeyHex());
    }

    public function test_from_string_trims_extra_whitespace(): void
    {
        $padded = '  ' . self::WORDS_24 . '  ';
        $kp     = Mnemonic::fromString($padded);

        $this->assertSame(self::EXPECTED_PK, $kp->publicKeyHex());
    }

    // ── Mnemonic::toKeyPair() — erros ────────────────────────────────────────

    public function test_throws_on_less_than_24_words(): void
    {
        $this->expectException(CryptoException::class);
        $this->expectExceptionMessageMatches('/24 words/');
        Mnemonic::toKeyPair(['only', 'three', 'words']);
    }

    public function test_throws_on_more_than_24_words(): void
    {
        $this->expectException(CryptoException::class);
        $words = array_fill(0, 25, 'abandon');
        Mnemonic::toKeyPair($words);
    }

    public function test_throws_on_non_alpha_word(): void
    {
        $this->expectException(CryptoException::class);
        $words      = array_fill(0, 24, 'abandon');
        $words[5]   = 'inv4lid'; // contém número
        Mnemonic::toKeyPair($words);
    }

    public function test_throws_on_word_too_short(): void
    {
        $this->expectException(CryptoException::class);
        $words    = array_fill(0, 24, 'abandon');
        $words[0] = 'ab'; // apenas 2 chars
        Mnemonic::toKeyPair($words);
    }

    // ── MnemonicValidator::isValid() ─────────────────────────────────────────

    public function test_validator_rejects_wrong_count(): void
    {
        $this->assertFalse(MnemonicValidator::isValid(['only', 'two']));
    }

    public function test_validator_rejects_numeric_word(): void
    {
        $words    = array_fill(0, 24, 'abandon');
        $words[0] = '123';
        $this->assertFalse(MnemonicValidator::isValid($words));
    }

    public function test_different_mnemonics_produce_different_keys(): void
    {
        $words1 = array_fill(0, 24, 'abandon');
        $words2 = array_fill(0, 24, 'ability');

        $kp1 = Mnemonic::toKeyPair($words1);
        $kp2 = Mnemonic::toKeyPair($words2);

        $this->assertNotSame($kp1->publicKeyHex(), $kp2->publicKeyHex());
    }
}

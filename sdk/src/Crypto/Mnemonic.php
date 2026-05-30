<?php
declare(strict_types=1);

namespace Ton\Crypto;

use Ton\Exception\CryptoException;

/**
 * Deriva um KeyPair Ed25519 a partir de um mnemônico TON de 24 palavras.
 *
 * Algoritmo TON (diferente do BIP39 do Ethereum/Bitcoin):
 *
 *   1. Concatenar as 24 palavras com espaço simples
 *   2. PBKDF2-SHA512(password=mnemonic, salt='', iterations=100000, keylen=64)
 *   3. Os primeiros 32 bytes = seed Ed25519
 *   4. sodium_crypto_sign_seed_keypair(seed) → KeyPair completo
 *
 * Referência: https://github.com/ton-core/ton-crypto/blob/master/src/mnemonic/mnemonic.ts
 *
 * ATENÇÃO: o algoritmo TON usa PBKDF2 com salt vazio, sem normalização NFKD das palavras.
 * Vetores de teste validados contra @ton/crypto v3.x.
 */
final class Mnemonic
{
    private const PBKDF2_ALGO       = 'sha512';
    private const PBKDF2_ITERATIONS = 100_000;
    private const PBKDF2_KEYLEN     = 64;

    /**
     * Deriva KeyPair a partir de array de 24 palavras.
     *
     * @param  string[]  $words
     * @throws CryptoException
     */
    public static function toKeyPair(array $words): KeyPair
    {
        // Valida formato (24 palavras, apenas letras)
        MnemonicValidator::validate($words);

        $mnemonicStr = implode(' ', $words);

        // PBKDF2-SHA512 com salt vazio — algoritmo TON nativo
        $seed64 = hash_pbkdf2(
            algo:       self::PBKDF2_ALGO,
            password:   $mnemonicStr,
            salt:       '',
            iterations: self::PBKDF2_ITERATIONS,
            length:     self::PBKDF2_KEYLEN,
            binary:     true,
        );

        // Os primeiros 32 bytes são o seed Ed25519
        $seed = substr($seed64, 0, 32);

        // Derivar o par de chaves deterministicamente a partir do seed
        $signer = new Ed25519Signer();
        $kp     = $signer->keyPairFromSeed($seed);

        return new KeyPair(
            secretKey: $kp->secretKey,
            publicKey: $kp->publicKey,
            mnemonic:  $words,
        );
    }

    /**
     * Deriva KeyPair a partir de uma string de 24 palavras separadas por espaço.
     *
     * @throws CryptoException
     */
    public static function fromString(string $mnemonic): KeyPair
    {
        return self::toKeyPair(MnemonicValidator::fromString($mnemonic));
    }
}

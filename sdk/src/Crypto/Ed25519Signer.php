<?php
declare(strict_types=1);

namespace Ton\Crypto;

use Ton\Exception\CryptoException;

/**
 * Assina mensagens usando Ed25519 via extensão sodium nativa do PHP.
 *
 * A TON usa Ed25519 — diferente de Bitcoin/Ethereum que usam secp256k1.
 * sodium está disponível em PHP 7.2+ sem instalação adicional na maioria
 * das distribuições; no Windows, requer habilitar no php.ini.
 */
final class Ed25519Signer
{
    /**
     * Assina bytes raw com a chave secreta Ed25519.
     * Retorna a assinatura detached de 64 bytes.
     *
     * @param string $message   Bytes a assinar (não hex — bytes raw)
     * @param string $secretKey 64 bytes raw, ou hex de 128 chars
     * @return string           64 bytes raw da assinatura
     * @throws CryptoException
     */
    public function sign(string $message, string $secretKey): string
    {
        $secretKey = $this->normalizeSecretKey($secretKey);

        if ($secretKey === '') {
            throw new CryptoException('Secret key cannot be empty.');
        }

        try {
            return sodium_crypto_sign_detached($message, $secretKey);
        } catch (\SodiumException $e) {
            throw new CryptoException('Ed25519 signing failed: ' . $e->getMessage(), previous: $e);
        }
    }

    /**
     * Verifica uma assinatura Ed25519.
     *
     * @param string $signature 64 bytes raw da assinatura
     * @param string $message   Bytes originais assinados
     * @param string $publicKey 32 bytes raw, ou hex de 64 chars
     * @throws CryptoException
     */
    public function verify(string $signature, string $message, string $publicKey): bool
    {
        $publicKey = $this->normalizePublicKey($publicKey);

        if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            throw new CryptoException(
                'Signature must be ' . SODIUM_CRYPTO_SIGN_BYTES . ' bytes. Got: ' . strlen($signature)
            );
        }

        if ($publicKey === '') {
            throw new CryptoException('Public key cannot be empty.');
        }

        try {
            return sodium_crypto_sign_verify_detached($signature, $message, $publicKey);
        } catch (\SodiumException $e) {
            throw new CryptoException('Ed25519 verify failed: ' . $e->getMessage(), previous: $e);
        }
    }

    /**
     * Deriva a chave pública a partir da chave secreta estendida (64 bytes).
     * Na convenção libsodium, os últimos 32 bytes do secretKey são a publicKey.
     *
     * @param string $secretKey 64 bytes raw, ou hex de 128 chars
     * @return string           32 bytes raw da chave pública
     * @throws CryptoException
     */
    public function derivePublicKey(string $secretKey): string
    {
        $secretKey = $this->normalizeSecretKey($secretKey);
        return substr($secretKey, 32, 32);
    }

    /**
     * Gera um novo par de chaves Ed25519 aleatório usando sodium.
     */
    public function generateKeyPair(): KeyPair
    {
        $keypair   = sodium_crypto_sign_keypair();
        $secretKey = sodium_crypto_sign_secretkey($keypair); // 64 bytes
        $publicKey = sodium_crypto_sign_publickey($keypair); // 32 bytes

        return new KeyPair(
            secretKey: $secretKey,
            publicKey: $publicKey,
        );
    }

    /**
     * Constrói um KeyPair a partir de 32 bytes de seed (chave privada pura).
     * sodium_crypto_sign_seed_keypair deriva o par completo deterministicamente.
     *
     * @param string $seed 32 bytes raw
     * @throws CryptoException
     */
    public function keyPairFromSeed(string $seed): KeyPair
    {
        if (strlen($seed) !== SODIUM_CRYPTO_SIGN_SEEDBYTES) {
            throw new CryptoException(
                'Seed must be ' . SODIUM_CRYPTO_SIGN_SEEDBYTES . ' bytes. Got: ' . strlen($seed)
            );
        }

        try {
            $keypair   = sodium_crypto_sign_seed_keypair($seed);
            $secretKey = sodium_crypto_sign_secretkey($keypair);
            $publicKey = sodium_crypto_sign_publickey($keypair);
        } catch (\SodiumException $e) {
            throw new CryptoException('KeyPair from seed failed: ' . $e->getMessage(), previous: $e);
        }

        return new KeyPair(
            secretKey: $secretKey,
            publicKey: $publicKey,
        );
    }

    private function normalizeSecretKey(string $key): string
    {
        if (strlen($key) === 128 && ctype_xdigit($key)) {
            $decoded = hex2bin($key);
            if ($decoded === false) {
                throw new CryptoException('Secret key hex decoding failed.');
            }
            $key = $decoded;
        }

        if (strlen($key) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new CryptoException(
                'Secret key must be ' . SODIUM_CRYPTO_SIGN_SECRETKEYBYTES . ' bytes. Got: ' . strlen($key)
            );
        }

        return $key;
    }

    private function normalizePublicKey(string $key): string
    {
        if (strlen($key) === 64 && ctype_xdigit($key)) {
            $decoded = hex2bin($key);
            if ($decoded === false) {
                throw new CryptoException('Public key hex decoding failed.');
            }
            $key = $decoded;
        }

        if (strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new CryptoException(
                'Public key must be ' . SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES . ' bytes. Got: ' . strlen($key)
            );
        }

        return $key;
    }
}

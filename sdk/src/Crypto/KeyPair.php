<?php
declare(strict_types=1);

namespace Ton\Crypto;

/**
 * Value Object imutável que representa um par de chaves Ed25519.
 *
 * secretKey: 64 bytes raw — os primeiros 32 bytes são a chave privada,
 *            os últimos 32 bytes são a chave pública (convenção sodium/libsodium).
 * publicKey: 32 bytes raw — chave pública Ed25519.
 */
final readonly class KeyPair
{
    /**
     * @param string      $secretKey 64 bytes raw (Ed25519 extended secret key)
     * @param string      $publicKey 32 bytes raw
     * @param string[]|null $mnemonic  24 palavras originais, somente quando derivado de mnemônico
     */
    public function __construct(
        public string  $secretKey,
        public string  $publicKey,
        public ?array  $mnemonic = null,
    ) {}

    /** Chave pública em hex (64 chars) */
    public function publicKeyHex(): string
    {
        return bin2hex($this->publicKey);
    }

    /** Chave secreta completa em hex (128 chars) — usar apenas internamente */
    public function secretKeyHex(): string
    {
        return bin2hex($this->secretKey);
    }

    /**
     * Representação segura para logs: mostra apenas os primeiros e últimos 4 bytes
     * da chave pública — nunca expõe a chave privada.
     */
    public function maskedPublicKey(): string
    {
        $hex = $this->publicKeyHex();
        return substr($hex, 0, 8) . '...' . substr($hex, -8);
    }
}

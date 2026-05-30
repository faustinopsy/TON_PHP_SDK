<?php
declare(strict_types=1);

namespace Ton\Address;

use Ton\Exception\TonException;

/**
 * Parse e formatação de endereços TON.
 *
 * A TON usa endereços no formato: workchain:hash (raw)
 * ou codificados em base64url (user-friendly).
 *
 * Exemplos:
 *   Raw:      0:abc123...64chars
 *   Bounce:   EQAbc...48chars  (base64url, bounceable)
 *   NoBounce: UQAbc...48chars  (base64url, non-bounceable)
 *
 * Estrutura do encoding base64url (36 bytes totais):
 *   byte 0     — flags (tag): 0x11 bounce | 0x51 non-bounce | 0x91 test-bounce | 0x90 test-non-bounce
 *   byte 1     — workchain (signed int8)
 *   bytes 2-33 — hash de 32 bytes
 *   bytes 34-35— CRC-16/CCITT checksum (big-endian)
 */
final class TonAddress
{
    private function __construct(
        private readonly int    $workchain,
        private readonly string $hash,      // 32 bytes raw
    ) {}

    /**
     * Parse de qualquer formato de endereço TON.
     * Aceita: raw (0:abc...), EQ..., UQ..., endereços de testnet (kQ..., 0Q...)
     */
    public static function parse(string $address): self
    {
        $address = trim($address);

        if ($address === '') {
            throw new TonException('Address cannot be empty.');
        }

        // Formato raw: workchain:hex64
        if (str_contains($address, ':')) {
            return self::parseRaw($address);
        }

        // Formato base64url
        return self::parseBase64($address);
    }

    private static function parseRaw(string $address): self
    {
        [$workchainStr, $hex] = explode(':', $address, 2);

        if (!ctype_xdigit($hex) || strlen($hex) !== 64) {
            throw new TonException("Invalid raw address hash (must be 64 hex chars): {$address}");
        }

        $hashBytes = hex2bin($hex);
        if ($hashBytes === false) {
            throw new TonException("Invalid hex in raw address: {$address}");
        }

        return new self((int) $workchainStr, $hashBytes);
    }

    private static function parseBase64(string $address): self
    {
        // Normalizar: base64url → base64 padrão
        $padded  = $address . str_repeat('=', (4 - strlen($address) % 4) % 4);
        $decoded = base64_decode(strtr($padded, '-_', '+/'), strict: true);

        if ($decoded === false || strlen($decoded) !== 36) {
            throw new TonException("Invalid TON address encoding: {$address}");
        }

        // Verificar CRC
        $data        = substr($decoded, 0, 34);
        $crcReceived = (ord($decoded[34]) << 8) | ord($decoded[35]);
        $crcExpected = self::crc16($data);

        if ($crcReceived !== $crcExpected) {
            throw new TonException(
                "TON address CRC mismatch for: {$address} " .
                "(expected " . dechex($crcExpected) . ", got " . dechex($crcReceived) . ")"
            );
        }

        // byte 1 = workchain (signed int8)
        $workchain = ord($decoded[1]);
        $workchain = $workchain > 127 ? $workchain - 256 : $workchain;

        $hash = substr($decoded, 2, 32);

        return new self($workchain, $hash);
    }

    /**
     * Serializa como base64url bounceable (EQ... mainnet / kQ... testnet).
     * Padrão para contratos.
     */
    public function toBounceable(bool $testOnly = false): string
    {
        $tag = $testOnly ? 0x91 : 0x11;
        return $this->encode($tag);
    }

    /**
     * Serializa como base64url non-bounceable (UQ... mainnet / 0Q... testnet).
     * Para carteiras de usuário final.
     */
    public function toNonBounceable(bool $testOnly = false): string
    {
        $tag = $testOnly ? 0x90 : 0x51;
        return $this->encode($tag);
    }

    /**
     * Formato raw: workchain:hex64
     */
    public function toRaw(): string
    {
        return $this->workchain . ':' . bin2hex($this->hash);
    }

    public function hashHex(): string   { return bin2hex($this->hash); }
    public function getHashBytes(): string { return $this->hash; }
    public function getWorkchain(): int { return $this->workchain; }

    public function equals(self $other): bool
    {
        return $this->workchain === $other->workchain
            && $this->hash === $other->hash;
    }

    private function encode(int $tag): string
    {
        $workchainByte = chr($this->workchain < 0 ? $this->workchain + 256 : $this->workchain);
        $data = chr($tag) . $workchainByte . $this->hash;
        $crc  = self::crc16($data);
        $full = $data . pack('n', $crc);
        return rtrim(strtr(base64_encode($full), '+/', '-_'), '=');
    }

    /** CRC-16/CCITT (poly 0x1021, init 0x0000) */
    private static function crc16(string $data): int
    {
        $crc = 0;
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $crc ^= ord($data[$i]) << 8;
            for ($j = 0; $j < 8; $j++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }
        return $crc;
    }
}

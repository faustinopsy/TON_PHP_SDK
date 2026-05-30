<?php
declare(strict_types=1);

namespace Ton\Crypto;

use Ton\Exception\CryptoException;

/**
 * Valida mnemônicos no formato TON.
 *
 * A TON usa um esquema de mnemônico próprio — não é BIP39 padrão.
 * A validação oficial verifica:
 *   1. Exatamente 24 palavras
 *   2. Cada palavra é ASCII alfabética, mínimo 3 chars
 *   3. O HMAC-SHA512 do mnemônico com password gera um byte de check específico
 *
 * Referência: https://github.com/ton-core/ton-crypto/blob/master/src/mnemonic/mnemonic.ts
 */
final class MnemonicValidator
{
    private const HMAC_KEY = 'TON default seed';

    /**
     * Valida e retorna as 24 palavras, ou lança CryptoException.
     *
     * @param  string[]  $words
     * @return string[]
     * @throws CryptoException
     */
    public static function validate(array $words): array
    {
        if (count($words) !== 24) {
            throw new CryptoException(
                'TON mnemonic must have exactly 24 words. Got: ' . count($words)
            );
        }

        foreach ($words as $i => $word) {
            if (!ctype_alpha($word)) {
                throw new CryptoException(
                    "Mnemonic word at index {$i} must contain only letters. Got: '{$word}'"
                );
            }
            if (strlen($word) < 3) {
                throw new CryptoException(
                    "Mnemonic word at index {$i} is too short (min 3 chars). Got: '{$word}'"
                );
            }
        }

        return $words;
    }

    /**
     * Retorna true se as palavras formam um mnemônico TON válido com o check HMAC.
     * Implementa o mesmo algoritmo de isPasswordNeeded do @ton/crypto.
     *
     * @param string[] $words
     */
    public static function isValid(array $words): bool
    {
        if (count($words) !== 24) {
            return false;
        }

        foreach ($words as $word) {
            if (!ctype_alpha($word) || strlen($word) < 3) {
                return false;
            }
        }

        // Verificação HMAC: o primeiro byte do HMAC-SHA512 deve ser 0
        // para mnemônicos sem senha (padrão TON)
        $mnemonicStr = implode(' ', $words);
        $hmac        = hash_hmac('sha512', $mnemonicStr, self::HMAC_KEY, binary: true);

        return ord($hmac[0]) === 0;
    }

    /**
     * Parse de string com palavras separadas por espaço.
     *
     * @return string[]
     * @throws CryptoException
     */
    public static function fromString(string $mnemonic): array
    {
        $words = array_values(array_filter(
            explode(' ', trim($mnemonic)),
            static fn(string $w) => $w !== '',
        ));

        return self::validate($words);
    }
}

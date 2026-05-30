<?php
declare(strict_types=1);

namespace Ton\Transaction;

use Ton\Cell\Cell;
use Ton\Cell\CellBuilder;
use Ton\Crypto\Ed25519Signer;
use Ton\Exception\CryptoException;

/**
 * Assina uma transaction body Cell com Ed25519 e monta a Cell final assinada.
 *
 * Estrutura da Cell final (com assinatura):
 *   signature (512 bits = 64 bytes) || corpo da transação (bits + refs)
 *
 * A assinatura é calculada sobre o HASH da body cell (32 bytes).
 * Depois a assinatura é prependada como os primeiros 512 bits da Cell final.
 */
final class TransactionSigner
{
    public function __construct(
        private readonly Ed25519Signer $signer,
    ) {}

    /**
     * Assina o hash da $bodyCell e retorna uma nova Cell com:
     *   [signature (64 bytes) | dados originais do body | refs originais]
     *
     * @param Cell   $bodyCell  Cell montada pelo TransactionBuilder (sem assinatura)
     * @param string $secretKey 64 bytes raw da chave secreta Ed25519
     * @return Cell             Cell assinada, pronta para serializar em BOC
     * @throws CryptoException
     */
    public function sign(Cell $bodyCell, string $secretKey): Cell
    {
        // 1. Calcular o hash da body cell (32 bytes)
        $hash = $bodyCell->hash();

        // 2. Assinar o hash com Ed25519 → 64 bytes de assinatura
        $signature = $this->signer->sign($hash, $secretKey);

        // 3. Montar Cell final: signature (512 bits) + todos os bits do body + refs do body
        $builder = CellBuilder::new()
            ->writeBytes($signature);   // 64 bytes = 512 bits

        // Copiar os bits do body (reescrever bit a bit)
        $bits = $bodyCell->bits;
        for ($i = 0; $i < $bits->getLength(); $i++) {
            $builder->writeBit($bits->getBit($i));
        }

        // Copiar as refs do body
        foreach ($bodyCell->refs as $ref) {
            $builder->addRef($ref);
        }

        return $builder->build();
    }
}

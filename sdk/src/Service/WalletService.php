<?php
declare(strict_types=1);

namespace Ton\Service;

use Ton\Crypto\KeyPair;
use Ton\Crypto\Mnemonic;
use Ton\Domain\Transaction\TransactionResult;
use Ton\Domain\Wallet\WalletV4;
use Ton\Exception\WalletException;
use Ton\Transaction\TransactionBroadcaster;
use Ton\Transaction\TransactionBuilder;
use Ton\Transaction\TransactionSigner;
use Ton\Transport\TransportInterface;

/**
 * API pública para operações de wallet: unlock, transfer, deploy.
 *
 * Uso:
 *   $ton->wallet()->unlock('palavra1 palavra2 ... palavra24');
 *   $result = $ton->wallet()->transfer('EQ_destino', '1.5', 'pagamento');
 */
final class WalletService
{
    private ?KeyPair $keyPair = null;
    private ?string  $address = null;

    public function __construct(
        private readonly TransportInterface     $transport,
        private readonly TransactionBuilder     $builder,
        private readonly TransactionSigner      $signer,
        private readonly TransactionBroadcaster $broadcaster,
    ) {}

    /**
     * Desbloqueia a wallet a partir de mnemônico de 24 palavras.
     * As chaves ficam somente em memória — nunca persistidas.
     *
     * @param string|string[] $mnemonic  String "word1 ... word24" ou array de palavras
     */
    public function unlock(string|array $mnemonic): self
    {
        $words = is_string($mnemonic)
            ? array_values(array_filter(explode(' ', trim($mnemonic))))
            : $mnemonic;

        $this->keyPair = Mnemonic::toKeyPair($words);
        $this->address = WalletV4::deriveAddress($this->keyPair->publicKey);

        return $this;
    }

    /**
     * Desbloqueia a partir de chave privada (hex 64 chars) + chave pública (hex 64 chars).
     * Para uso em servidores onde o mnemônico não é armazenado.
     */
    public function unlockWithKeys(string $privateKeyHex, string $publicKeyHex): self
    {
        $priv = hex2bin($privateKeyHex);
        $pub  = hex2bin($publicKeyHex);

        if ($priv === false || $pub === false) {
            throw new WalletException('Invalid hex in private or public key.');
        }

        // Ed25519 secretKey = priv(32B) || pub(32B) = 64B total
        $this->keyPair = new KeyPair(secretKey: $priv . $pub, publicKey: $pub);
        $this->address = WalletV4::deriveAddress($pub);

        return $this;
    }

    /**
     * Transfere TON para um endereço.
     *
     * @param string $to      Endereço destino (qualquer formato TON)
     * @param string $amount  Valor em TON, ex: "1.5"
     * @param string $comment Comentário (memo), ex: "ORD-00042"
     * @param bool   $bounce  true = TON devolvido se destino não existir
     */
    public function transfer(
        string $to,
        string $amount,
        string $comment = '',
        bool   $bounce  = false,
    ): TransactionResult {
        $keyPair = $this->keyPair ?? throw new WalletException('Wallet is locked. Call unlock() first.');
        $address = $this->address ?? throw new WalletException('Wallet is locked. Call unlock() first.');

        $seqno   = $this->transport->getSeqno($address);
        $nanoTon = $this->toNanoTon($amount);

        $bodyCell   = $this->builder->buildTransfer(
            to:      $to,
            amount:  $nanoTon,
            seqno:   $seqno,
            comment: $comment,
            bounce:  $bounce,
        );

        $signedCell = $this->signer->sign($bodyCell, $keyPair->secretKey);

        return $this->broadcaster->send($signedCell);
    }

    /**
     * Retorna o endereço TON derivado da wallet desbloqueada (formato raw 0:hex).
     */
    public function getAddress(): string
    {
        return $this->address ?? throw new WalletException('Wallet is locked. Call unlock() first.');
    }

    /**
     * Retorna o endereço formatado como bounceable (EQ...).
     */
    public function getAddressBounceable(bool $testOnly = true): string
    {
        $address = $this->address ?? throw new WalletException('Wallet is locked. Call unlock() first.');
        return \Ton\Address\TonAddress::parse($address)->toBounceable(testOnly: $testOnly);
    }

    public function isUnlocked(): bool
    {
        return $this->keyPair !== null;
    }

    /**
     * Zera a chave da memória e remove referências.
     */
    public function lock(): void
    {
        if ($this->keyPair !== null) {
            // sodium_memzero zera os bytes antes do GC
            $key = $this->keyPair->secretKey;
            sodium_memzero($key);
        }
        $this->keyPair = null;
        $this->address = null;
    }

    // ── Privados ──────────────────────────────────────────────────────────────

    private function toNanoTon(string $amount): int
    {
        return (int) bcmul($amount, '1000000000', 0);
    }
}

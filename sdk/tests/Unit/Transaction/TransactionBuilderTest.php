<?php
declare(strict_types=1);

namespace Ton\Tests\Unit\Transaction;

use PHPUnit\Framework\TestCase;
use Ton\Cell\BagOfCells;
use Ton\Cell\CellSlice;
use Ton\Crypto\Ed25519Signer;
use Ton\Domain\Transaction\TransactionResult;
use Ton\Domain\Wallet\WalletV4;
use Ton\Transaction\Message;
use Ton\Transaction\TransactionBroadcaster;
use Ton\Transaction\TransactionBuilder;
use Ton\Transaction\TransactionSigner;
use Ton\Transport\MockTransport;

final class TransactionBuilderTest extends TestCase
{
    private TransactionBuilder $builder;
    private TransactionSigner  $signer;
    private Ed25519Signer      $ed25519;

    protected function setUp(): void
    {
        $this->ed25519 = new Ed25519Signer();
        $this->builder = new TransactionBuilder();
        $this->signer  = new TransactionSigner($this->ed25519);
    }

    // ── Message ───────────────────────────────────────────────────────────────

    public function test_message_internal_builds_cell(): void
    {
        $dest = '0:' . str_repeat('ab', 32);
        $msg  = Message::internal(dest: $dest, amount: 1_000_000_000);
        $cell = $msg->toCell();

        $this->assertGreaterThan(0, $cell->getBitLength());
    }

    public function test_message_with_comment_has_more_bits(): void
    {
        $dest    = '0:' . str_repeat('ab', 32);
        $noComment = Message::internal($dest, 1_000_000_000)->toCell();
        $withComment = Message::internal($dest, 1_000_000_000, comment: 'ORD-00042')->toCell();

        $this->assertGreaterThan($noComment->getBitLength(), $withComment->getBitLength());
    }

    public function test_message_bounce_flag_is_encoded(): void
    {
        $dest    = '0:' . str_repeat('ab', 32);
        $noBounce   = Message::internal($dest, 1_000, bounce: false)->toCell();
        $withBounce = Message::internal($dest, 1_000, bounce: true)->toCell();

        // Com bounce diferente → cells diferentes
        $this->assertNotSame($noBounce->hashHex(), $withBounce->hashHex());
    }

    // ── TransactionBuilder ────────────────────────────────────────────────────

    public function test_build_transfer_returns_cell(): void
    {
        $cell = $this->builder->buildTransfer(
            to:      '0:' . str_repeat('ff', 32),
            amount:  500_000_000,
            seqno:   5,
            comment: 'teste',
        );

        $this->assertGreaterThan(0, $cell->getBitLength());
        $this->assertSame(1, $cell->getRefCount()); // ref = inner message
    }

    public function test_build_transfer_encodes_subwallet_id(): void
    {
        $cell  = $this->builder->buildTransfer(
            to:     '0:' . str_repeat('ff', 32),
            amount: 100_000_000,
            seqno:  0,
        );

        $slice       = CellSlice::fromCell($cell);
        $subwalletId = $slice->readUint(32);

        $this->assertSame(WalletV4::SUBWALLET_ID, $subwalletId);
    }

    public function test_build_transfer_encodes_seqno(): void
    {
        $seqno = 42;
        $cell  = $this->builder->buildTransfer(
            to:     '0:' . str_repeat('ff', 32),
            amount: 100_000_000,
            seqno:  $seqno,
        );

        $slice = CellSlice::fromCell($cell);
        $slice->readUint(32); // subwallet_id
        $slice->readUint(32); // valid_until
        $readSeqno = $slice->readUint(32);

        $this->assertSame($seqno, $readSeqno);
    }

    public function test_different_seqnos_produce_different_cells(): void
    {
        $dest   = '0:' . str_repeat('ff', 32);
        $cell1  = $this->builder->buildTransfer($dest, 1_000_000, seqno: 1);
        $cell2  = $this->builder->buildTransfer($dest, 1_000_000, seqno: 2);

        $this->assertNotSame($cell1->hashHex(), $cell2->hashHex());
    }

    // ── TransactionSigner ─────────────────────────────────────────────────────

    public function test_signed_cell_has_512_extra_bits(): void
    {
        $kp   = $this->ed25519->generateKeyPair();
        $body = $this->builder->buildTransfer('0:' . str_repeat('ff', 32), 1_000_000, seqno: 0);

        $signed = $this->signer->sign($body, $kp->secretKey);

        // Cell assinada tem 512 bits (assinatura) + bits do body
        $expectedBits = 512 + $body->getBitLength();
        $this->assertSame($expectedBits, $signed->getBitLength());
    }

    public function test_signed_cell_signature_verifies(): void
    {
        $kp   = $this->ed25519->generateKeyPair();
        $body = $this->builder->buildTransfer('0:' . str_repeat('ff', 32), 1_000_000, seqno: 0);

        $signed = $this->signer->sign($body, $kp->secretKey);

        // Extrair os primeiros 64 bytes = assinatura
        $slice = CellSlice::fromCell($signed);
        $sigBytes = $slice->readBytes(64);

        // Verificar que a assinatura é válida para o hash da body cell
        $valid = $this->ed25519->verify($sigBytes, $body->hash(), $kp->publicKey);
        $this->assertTrue($valid);
    }

    public function test_different_keys_produce_different_signatures(): void
    {
        $kp1  = $this->ed25519->generateKeyPair();
        $kp2  = $this->ed25519->generateKeyPair();
        $body = $this->builder->buildTransfer('0:' . str_repeat('ff', 32), 1_000_000, seqno: 0);

        $signed1 = $this->signer->sign($body, $kp1->secretKey);
        $signed2 = $this->signer->sign($body, $kp2->secretKey);

        $this->assertNotSame($signed1->hashHex(), $signed2->hashHex());
    }

    // ── TransactionBroadcaster + MockTransport ────────────────────────────────

    public function test_broadcaster_sends_boc_and_returns_result(): void
    {
        $transport = new MockTransport();
        $transport->willReturn('sendBoc', [
            'ok'     => true,
            'result' => ['hash' => 'abc123def456'],
        ]);

        $broadcaster = new TransactionBroadcaster($transport);
        $kp          = $this->ed25519->generateKeyPair();
        $body        = $this->builder->buildTransfer('0:' . str_repeat('ff', 32), 1_000_000, 0);
        $signed      = $this->signer->sign($body, $kp->secretKey);

        $result = $broadcaster->send($signed);

        $this->assertTrue($result->isSuccess());
        $this->assertSame('abc123def456', $result->hash);
    }

    public function test_broadcaster_boc_starts_with_magic_prefix(): void
    {
        $captured  = null;
        $transport = new MockTransport();
        $transport->willReturn('sendBoc', ['ok' => true, 'result' => ['hash' => 'test']]);

        $broadcaster = new TransactionBroadcaster($transport);
        $kp          = $this->ed25519->generateKeyPair();
        $body        = $this->builder->buildTransfer('0:' . str_repeat('aa', 32), 500_000_000, 0);
        $signed      = $this->signer->sign($body, $kp->secretKey);

        $broadcaster->send($signed);

        // Verificar que o BOC enviado começa com "te6ccgE" (magic em base64)
        $sentBoc = $transport->callLog[0]['params']['boc'] ?? '';
        $this->assertStringStartsWith('te6ccgE', $sentBoc);
    }

    public function test_broadcaster_api_error_returns_failure_result(): void
    {
        $transport = new MockTransport();
        $transport->willReturn('sendBoc', [
            'ok'    => false,
            'error' => 'invalid BOC',
        ]);

        $broadcaster = new TransactionBroadcaster($transport);
        $kp          = $this->ed25519->generateKeyPair();
        $body        = $this->builder->buildTransfer('0:' . str_repeat('ff', 32), 100, 0);
        $signed      = $this->signer->sign($body, $kp->secretKey);

        $result = $broadcaster->send($signed);

        $this->assertFalse($result->isSuccess());
        $this->assertSame('invalid BOC', $result->error);
    }

    // ── TransactionResult ─────────────────────────────────────────────────────

    public function test_transaction_result_success(): void
    {
        $r = TransactionResult::success('deadbeef');
        $this->assertTrue($r->isSuccess());
        $this->assertSame('deadbeef', $r->hash);
        $this->assertNull($r->error);
    }

    public function test_transaction_result_failure(): void
    {
        $r = TransactionResult::failure('timeout');
        $this->assertFalse($r->isSuccess());
        $this->assertSame('timeout', $r->error);
    }

    // ── WalletV4 — derivação de endereço ─────────────────────────────────────

    public function test_walletv4_derives_address_deterministically(): void
    {
        $signer = new Ed25519Signer();
        $kp     = $signer->keyPairFromSeed(str_repeat("\x42", 32));

        $addr1 = WalletV4::deriveAddress($kp->publicKey);
        $addr2 = WalletV4::deriveAddress($kp->publicKey);

        $this->assertSame($addr1, $addr2);
        $this->assertStringStartsWith('0:', $addr1);
    }

    public function test_walletv4_different_keys_give_different_addresses(): void
    {
        $signer = new Ed25519Signer();
        $kp1    = $signer->keyPairFromSeed(str_repeat("\x01", 32));
        $kp2    = $signer->keyPairFromSeed(str_repeat("\x02", 32));

        $addr1 = WalletV4::deriveAddress($kp1->publicKey);
        $addr2 = WalletV4::deriveAddress($kp2->publicKey);

        $this->assertNotSame($addr1, $addr2);
    }
}

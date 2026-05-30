<?php
declare(strict_types=1);

namespace Ton\Tests\Unit\Cell;

use PHPUnit\Framework\TestCase;
use Ton\Cell\BagOfCells;
use Ton\Cell\Cell;
use Ton\Cell\CellBuilder;
use Ton\Cell\CellSlice;

final class BagOfCellsTest extends TestCase
{
    // ── Estrutura do BOC ──────────────────────────────────────────────────────

    public function test_serialized_boc_starts_with_magic(): void
    {
        $cell = CellBuilder::new()->writeUint(0, 8)->build();
        $boc  = BagOfCells::serialize($cell);

        $this->assertStringStartsWith("\xB5\xEE\x9C\x72", $boc);
    }

    public function test_to_base64_is_valid_base64(): void
    {
        $cell   = CellBuilder::new()->writeUint(42, 8)->build();
        $base64 = BagOfCells::toBase64($cell);

        $this->assertNotFalse(base64_decode($base64, strict: true));
    }

    public function test_empty_cell_serializes(): void
    {
        $cell = CellBuilder::new()->build();
        $boc  = BagOfCells::serialize($cell);

        $this->assertNotEmpty($boc);
        $this->assertGreaterThan(4, strlen($boc)); // pelo menos o magic
    }

    // ── Determinismo ─────────────────────────────────────────────────────────

    public function test_same_cell_produces_same_boc(): void
    {
        $build = static fn() => CellBuilder::new()
            ->writeUint(698983191, 32)
            ->writeUint(0xFFFFFFFF, 32)
            ->writeUint(5, 32)
            ->build();

        $boc1 = BagOfCells::serialize($build());
        $boc2 = BagOfCells::serialize($build());

        $this->assertSame($boc1, $boc2);
    }

    public function test_different_cells_produce_different_bocs(): void
    {
        $cell1 = CellBuilder::new()->writeUint(1, 8)->build();
        $cell2 = CellBuilder::new()->writeUint(2, 8)->build();

        $this->assertNotSame(
            BagOfCells::serialize($cell1),
            BagOfCells::serialize($cell2),
        );
    }

    // ── Cell com referências ──────────────────────────────────────────────────

    public function test_cell_with_one_ref_serializes(): void
    {
        $inner = CellBuilder::new()->writeUint(0xABCD, 16)->build();
        $outer = CellBuilder::new()->writeUint(0x01, 8)->addRef($inner)->build();

        $boc = BagOfCells::serialize($outer);

        // Deve conter o magic e ter comprimento razoável
        $this->assertStringStartsWith("\xB5\xEE\x9C\x72", $boc);
        $this->assertGreaterThan(10, strlen($boc));
    }

    public function test_cell_with_four_refs_serializes(): void
    {
        $refs = [];
        for ($i = 0; $i < 4; $i++) {
            $refs[] = CellBuilder::new()->writeUint($i, 8)->build();
        }

        $builder = CellBuilder::new()->writeUint(0, 8);
        foreach ($refs as $ref) {
            $builder->addRef($ref);
        }
        $root = $builder->build();

        $boc = BagOfCells::serialize($root);
        $this->assertStringStartsWith("\xB5\xEE\x9C\x72", $boc);
    }

    // ── Vetor de referência contra @ton/core ─────────────────────────────────

    /**
     * Célula vazia (0 bits, 0 refs):
     * hash SHA-256 da repr canônica deve ser conhecido.
     *
     * repr = d1(0x00) + d2(0x00) + padding(0x80) = 000080
     * hash = SHA256("000080") em bytes
     */
    public function test_empty_cell_hash_is_known(): void
    {
        $cell = CellBuilder::new()->build();
        // d1=0, d2=0, dados=padding(1 bit=0x80)
        $repr = "\x00\x00\x80";
        $expectedHash = hash('sha256', $repr, binary: true);

        $this->assertSame(bin2hex($expectedHash), $cell->hashHex());
    }

    /**
     * Célula com 8 bits = 0xFF:
     * d1=0, d2=2 (8 bits = 1 byte completo → d2=2), dados=0xFF, padding=0x80
     */
    public function test_single_byte_cell_hash(): void
    {
        $cell = CellBuilder::new()->writeUint(0xFF, 8)->build();

        // d1 = 0 (sem refs), d2 = 1*2=2 (8 bits, alinhado)
        // dados = 0xFF + padding byte 0x80
        $repr         = "\x00\x02\xFF\x80";
        $expectedHash = hash('sha256', $repr, binary: true);

        $this->assertSame(bin2hex($expectedHash), $cell->hashHex());
    }

    // ── CellBuilder + CellSlice round-trip ────────────────────────────────────

    public function test_builder_slice_roundtrip_uint32(): void
    {
        $value = 698983191;
        $cell  = CellBuilder::new()->writeUint($value, 32)->build();
        $slice = CellSlice::fromCell($cell);

        $this->assertSame($value, $slice->readUint(32));
        $this->assertTrue($slice->isEnd());
    }

    public function test_builder_slice_roundtrip_multiple_fields(): void
    {
        $cell = CellBuilder::new()
            ->writeUint(1, 8)
            ->writeUint(255, 8)
            ->writeUint(1000, 16)
            ->build();

        $slice = CellSlice::fromCell($cell);
        $this->assertSame(1,    $slice->readUint(8));
        $this->assertSame(255,  $slice->readUint(8));
        $this->assertSame(1000, $slice->readUint(16));
        $this->assertTrue($slice->isEnd());
    }

    public function test_builder_slice_roundtrip_with_ref(): void
    {
        $inner = CellBuilder::new()->writeUint(42, 8)->build();
        $outer = CellBuilder::new()->writeUint(7, 4)->addRef($inner)->build();

        $slice     = CellSlice::fromCell($outer);
        $val       = $slice->readUint(4);
        $innerSlice = $slice->readRef();

        $this->assertSame(7,  $val);
        $this->assertSame(42, $innerSlice->readUint(8));
    }

    public function test_builder_slice_roundtrip_coins(): void
    {
        $nanoTon = 1_500_000_000; // 1.5 TON
        $cell    = CellBuilder::new()->writeCoins($nanoTon)->build();
        $slice   = CellSlice::fromCell($cell);

        $this->assertSame($nanoTon, $slice->readCoins());
    }
}

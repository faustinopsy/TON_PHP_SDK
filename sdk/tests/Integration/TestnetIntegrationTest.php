<?php
declare(strict_types=1);

namespace Ton\Tests\Integration;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Ton\Address\TonAddress;
use Ton\Config\Network;
use Ton\Config\TonConfig;
use Ton\TonClient;

/**
 * Testes de integração contra a testnet TON real.
 *
 * Pré-requisitos:
 *   1. Copiar .env.example → .env e preencher as variáveis
 *   2. Definir TON_TESTNET=true no ambiente
 *
 * Executar:
 *   TON_TESTNET=true vendor/bin/phpunit tests/Integration
 *
 * Ou com o arquivo .env carregado:
 *   TON_TESTNET=true \
 *   TONCENTER_API_KEY_TESTNET=sua_key \
 *   TON_ADDRESS_TESTNET=EQ... \
 *   vendor/bin/phpunit tests/Integration
 */
#[Group('integration')]
final class TestnetIntegrationTest extends TestCase
{
    private TonClient $ton;
    private string    $testAddress;

    protected function setUp(): void
    {
        if (!getenv('TON_TESTNET')) {
            $this->markTestSkipped(
                'Testes de integração desativados. ' .
                'Defina TON_TESTNET=true para executar.'
            );
        }

        $apiKey = getenv('TONCENTER_API_KEY_TESTNET');
        if (!$apiKey) {
            $this->markTestSkipped(
                'TONCENTER_API_KEY_TESTNET não definida. ' .
                'Obtenha em @tontestnetapibot no Telegram.'
            );
        }

        $this->testAddress = getenv('TON_ADDRESS_TESTNET') ?: '';
        if (!$this->testAddress) {
            $this->markTestSkipped('TON_ADDRESS_TESTNET não definida.');
        }

        $this->ton = new TonClient(
            new TonConfig(
                apiKey:  $apiKey,
                network: Network::TESTNET,
                timeout: 15,
            )
        );
    }

    // ── Leitura de conta ──────────────────────────────────────────────────────

    public function test_get_balance_returns_string(): void
    {
        $balance = $this->ton->accounts()->getBalance($this->testAddress);

        $this->assertIsString($balance);
        $this->assertMatchesRegularExpression('/^\d+$/', $balance);
    }

    public function test_get_balance_ton_returns_float(): void
    {
        $ton = $this->ton->accounts()->getBalanceTon($this->testAddress);
        $this->assertIsFloat($ton);
        $this->assertGreaterThanOrEqual(0.0, $ton);
    }

    public function test_get_account_returns_valid_state(): void
    {
        $account = $this->ton->accounts()->getAccount($this->testAddress);

        $this->assertContains($account->state, ['active', 'uninitialized', 'frozen']);
        $this->assertSame(
            $this->testAddress,
            $account->address->toBounceable(testOnly: true)
        );
    }

    public function test_is_active_returns_bool(): void
    {
        $active = $this->ton->accounts()->isActive($this->testAddress);
        $this->assertIsBool($active);
    }

    // ── Chain info ────────────────────────────────────────────────────────────

    public function test_get_masterchain_info_returns_array(): void
    {
        $info = $this->ton->chain()->getMasterchainInfo();

        $this->assertIsArray($info);
        $this->assertArrayHasKey('ok', $info);
        $this->assertTrue($info['ok']);
    }

    public function test_get_last_block_seqno_is_positive(): void
    {
        $seqno = $this->ton->chain()->getLastBlockSeqno();
        $this->assertGreaterThan(0, $seqno);
    }

    public function test_get_seqno_returns_non_negative_int(): void
    {
        $seqno = $this->ton->chain()->getSeqno($this->testAddress);
        $this->assertGreaterThanOrEqual(0, $seqno);
    }

    // ── Endereços ─────────────────────────────────────────────────────────────

    public function test_address_parse_round_trip(): void
    {
        $addr    = TonAddress::parse($this->testAddress);
        $encoded = $addr->toBounceable(testOnly: true);

        // Parsear novamente e comparar
        $addr2 = TonAddress::parse($encoded);
        $this->assertTrue($addr->equals($addr2));
    }

    // ── Transações ────────────────────────────────────────────────────────────

    public function test_get_incoming_returns_array(): void
    {
        $txs = $this->ton->transactions()->getIncoming($this->testAddress, limit: 5);
        $this->assertIsArray($txs);
    }

    public function test_incoming_transactions_have_valid_structure(): void
    {
        $txs = $this->ton->transactions()->getIncoming($this->testAddress, limit: 5);

        foreach ($txs as $tx) {
            $this->assertIsString($tx->hash);
            $this->assertIsInt($tx->amount);
            $this->assertGreaterThanOrEqual(0, $tx->amount);
            $this->assertIsString($tx->comment);
            $this->assertIsInt($tx->timestamp);
        }
    }

    public function test_find_by_comment_returns_null_for_unknown(): void
    {
        $result = $this->ton->transactions()->findByComment(
            $this->testAddress,
            'ORD-INEXISTENTE-99999',
            limit: 20
        );

        $this->assertNull($result);
    }

    // ── Explorer URLs ─────────────────────────────────────────────────────────

    public function test_explorer_url_contains_address(): void
    {
        $url = $this->ton->accounts()->explorerUrl($this->testAddress);

        $this->assertStringContainsString('testnet.tonscan.org', $url);
        $this->assertStringContainsString($this->testAddress, $url);
    }

    public function test_transaction_explorer_url_format(): void
    {
        $url = $this->ton->transactions()->explorerUrl('abc123');

        $this->assertStringContainsString('testnet.tonscan.org/tx/', $url);
        $this->assertStringEndsWith('abc123', $url);
    }

    // ── TonClient factory ─────────────────────────────────────────────────────

    public function test_tonclient_accepts_string_api_key(): void
    {
        $apiKey = getenv('TONCENTER_API_KEY_TESTNET');
        $ton    = new TonClient($apiKey);

        $this->assertInstanceOf(TonClient::class, $ton);

        // Deve conseguir fazer ao menos uma chamada
        $balance = $ton->accounts()->getBalance($this->testAddress);
        $this->assertIsString($balance);
    }
}

<?php
declare(strict_types=1);

namespace Ton;

use Ton\Config\TonConfig;
use Ton\Crypto\Ed25519Signer;
use Ton\Service\AccountService;
use Ton\Service\ChainService;
use Ton\Service\TransactionService;
use Ton\Service\WalletService;
use Ton\Transaction\TransactionBroadcaster;
use Ton\Transaction\TransactionBuilder;
use Ton\Transaction\TransactionSigner;
use Ton\Transport\TonCenterTransport;

/**
 * Façade principal do SDK faustinopsy/ton-php.
 *
 * Uso mínimo (leitura):
 *   $ton     = new TonClient('SUA_API_KEY');
 *   $balance = $ton->accounts()->getBalance('EQ...');
 *
 * Uso com transferência:
 *   $ton = new TonClient('SUA_API_KEY');
 *   $ton->wallet()->unlock('palavra1 palavra2 ... palavra24');
 *   $result = $ton->wallet()->transfer('EQ_destino', '1.5', 'ORD-00042');
 *
 * Uso avançado (config completa):
 *   $config = new TonConfig(apiKey: 'key', network: Network::MAINNET, timeout: 15);
 *   $ton    = new TonClient($config);
 *
 * Usando variáveis de ambiente (.env):
 *   $ton = new TonClient(TonConfig::fromEnv());
 */
final class TonClient
{
    private readonly TonConfig              $config;
    private readonly TonCenterTransport     $transport;
    private readonly Ed25519Signer          $signer;
    private readonly TransactionBuilder     $txBuilder;
    private readonly TransactionSigner      $txSigner;
    private readonly TransactionBroadcaster $broadcaster;

    private ?AccountService     $accountService     = null;
    private ?WalletService      $walletService      = null;
    private ?TransactionService $transactionService = null;
    private ?ChainService       $chainService       = null;

    /**
     * @param TonConfig|string $config  TonConfig completo, ou string com a API key (usa testnet)
     */
    public function __construct(TonConfig|string $config)
    {
        $this->config = is_string($config)
            ? new TonConfig(apiKey: $config)
            : $config;

        $this->transport   = new TonCenterTransport($this->config);
        $this->signer      = new Ed25519Signer();
        $this->txBuilder   = new TransactionBuilder();
        $this->txSigner    = new TransactionSigner($this->signer);
        $this->broadcaster = new TransactionBroadcaster($this->transport);
    }

    /**
     * Operações de leitura de contas: saldo, estado, isActive.
     */
    public function accounts(): AccountService
    {
        return $this->accountService ??= new AccountService($this->transport, $this->config);
    }

    /**
     * Operações de wallet: unlock, transfer, getAddress, lock.
     */
    public function wallet(): WalletService
    {
        return $this->walletService ??= new WalletService(
            transport:   $this->transport,
            builder:     $this->txBuilder,
            signer:      $this->txSigner,
            broadcaster: $this->broadcaster,
        );
    }

    /**
     * Leitura de transações: histórico, busca por comentário, explorerUrl.
     */
    public function transactions(): TransactionService
    {
        return $this->transactionService ??= new TransactionService($this->transport, $this->config);
    }

    /**
     * Informações da blockchain: masterchain info, seqno, último bloco.
     */
    public function chain(): ChainService
    {
        return $this->chainService ??= new ChainService($this->transport);
    }

    /**
     * Configuração atual do cliente.
     */
    public function getConfig(): TonConfig
    {
        return $this->config;
    }
}

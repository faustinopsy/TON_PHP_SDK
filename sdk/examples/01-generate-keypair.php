<?php
/**
 * Exemplo 1 — Gerar um par de chaves Ed25519
 *
 * Demonstra como gerar um KeyPair aleatório e como derivar um
 * a partir de um mnemônico de 24 palavras (fluxo real de produção).
 *
 * Executar: php examples/01-generate-keypair.php
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Ton\Crypto\Ed25519Signer;
use Ton\Crypto\Mnemonic;
use Ton\Domain\Wallet\WalletV4;
use Ton\Address\TonAddress;

echo "=== Exemplo 1 — Par de chaves Ed25519 ===" . PHP_EOL . PHP_EOL;

// ── 1. Gerar par de chaves aleatório ─────────────────────────────────────────
$signer = new Ed25519Signer();
$kp     = $signer->generateKeyPair();

echo "Par de chaves aleatório:" . PHP_EOL;
echo "  Chave pública  : " . $kp->publicKeyHex() . PHP_EOL;
echo "  Chave privada  : [OCULTADA — nunca logar em produção]" . PHP_EOL;
echo "  Máscara segura : " . $kp->maskedPublicKey() . PHP_EOL . PHP_EOL;

// ── 2. Derivar endereço WalletV4 da chave pública ────────────────────────────
$rawAddress = WalletV4::deriveAddress($kp->publicKey);
$address    = TonAddress::parse($rawAddress);

echo "Endereço TON derivado (WalletV4):" . PHP_EOL;
echo "  Raw          : " . $rawAddress . PHP_EOL;
echo "  Testnet (kQ) : " . $address->toBounceable(testOnly: true)  . PHP_EOL;
echo "  Mainnet (EQ) : " . $address->toBounceable(testOnly: false) . PHP_EOL . PHP_EOL;

// ── 3. Derivar a partir de mnemônico (fluxo real) ────────────────────────────
echo "Derivação a partir de mnemônico:" . PHP_EOL;

// ATENÇÃO: em produção use suas próprias 24 palavras geradas pelo Tonkeeper
// ou pelo script scripts/keygen.js — nunca use este mnemônico de exemplo
$mnemonicExemplo = implode(' ', array_fill(0, 24, 'abandon'));

$kpMnemonic = Mnemonic::fromString($mnemonicExemplo);
$addrMnemonic = TonAddress::parse(WalletV4::deriveAddress($kpMnemonic->publicKey));

echo "  Mnemônico    : abandon × 24 (APENAS EXEMPLO — não use em produção)" . PHP_EOL;
echo "  Chave pública: " . $kpMnemonic->publicKeyHex() . PHP_EOL;
echo "  Endereço     : " . $addrMnemonic->toBounceable(testOnly: true) . PHP_EOL . PHP_EOL;

echo "⚠️  Para produção: gere mnemônicos com scripts/keygen.js (usa @ton/crypto oficial)" . PHP_EOL;

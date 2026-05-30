# ton-php — PHP SDK for The Open Network (TON)

> **Pacote:** `faustinopsy/ton-php`
> **Documento para IA agêntica e para o desenvolvedor:** contém tudo desde a criação
> de contas e chaves até a implementação completa, arquivo por arquivo.

---

## Índice

1. [Contexto — o que já existe e o que você vai construir](#1-contexto)
2. [Pré-requisitos do ambiente](#2-pré-requisitos-do-ambiente)
3. [Passo 0 — Criar carteiras e contas (dia 0, antes de escrever código)](#3-passo-0--criar-carteiras-e-contas)
4. [Passo 1 — Obter API key do TonCenter](#4-passo-1--obter-api-key-do-toncenter)
5. [Passo 2 — Obter TON de teste (faucet)](#5-passo-2--obter-ton-de-teste-faucet)
6. [Passo 3 — Verificar contas no explorer](#6-passo-3--verificar-contas-no-explorer)
7. [Arquitetura e decisões técnicas](#7-arquitetura-e-decisões-técnicas)
8. [Estrutura de diretórios completa](#8-estrutura-de-diretórios-completa)
9. [Variáveis de ambiente — referência completa](#9-variáveis-de-ambiente--referência-completa)
10. [Implementação — arquivo por arquivo](#10-implementação--arquivo-por-arquivo)
11. [Como a TON funciona por dentro](#11-como-a-ton-funciona-por-dentro)
12. [Criptografia — células, BOC e Ed25519](#12-criptografia--células-boc-e-ed25519)
13. [Testes](#13-testes)
14. [Ordem de implementação para IA agêntica](#14-ordem-de-implementação-para-ia-agêntica)
15. [Publicação no Packagist](#15-publicação-no-packagist)
16. [Diferencial vs olifanton/ton](#16-diferencial-vs-olifantonon)

---

## 1. Contexto

### O que já existe

| Biblioteca | Status | Problema |
|-----------|--------|---------|
| `olifanton/ton` | Ativa, PHP 8.1+ | Incompleta, pouca documentação em PT/EN, sem exemplos de freelancer/pagamento |
| `extraton/php-ton-client` | Abandonada 2021 | Baseada no EverScale (FreeTON antigo), incompatível com TON atual |
| `radianceteam/ton-client-php` | Abandonada 2022 | Depende de extensão FFI com binário externo |

### O que você vai construir

Uma SDK PHP moderna, com foco em **desenvolvedores que não conhecem blockchain**:
- API fluente e intuitiva (`$ton->wallet()->transfer(...)`)
- Sem dependência de extensões C compiladas
- HTTP puro via Guzzle + TonCenter API
- Documentação em português com exemplos reais
- Suporte a PHP 8.2+ com readonly, enums, fibers

### Oportunidade de grant

A TON Society tem uma issue aberta (nº 205) no repositório de grants pedindo exatamente um PHP SDK — confirmando que a lacuna é oficial e que existe potencial de financiamento. URL: https://github.com/ton-society/grants-and-bounties/issues/205

---

## 2. Pré-requisitos do ambiente

### No seu computador (desenvolvimento)

```bash
# Verificar PHP
php -v          # precisa ser 8.2+

# Verificar extensões necessárias
php -m | grep -E "^(gmp|bcmath|sodium|json|curl|hash)$"
# Precisa aparecer: gmp OU bcmath, sodium, json, curl, hash

# Se gmp não aparecer no Linux:
sudo apt install php8.2-gmp php8.2-bcmath php8.2-sodium

# Se gmp não aparecer no macOS:
brew install php
# gmp vem incluído na fórmula oficial

# Verificar Composer
composer --version  # precisa ser 2.x

# Verificar Node.js (apenas para scripts auxiliares de geração de chave)
node -v   # 18+ recomendado
```

### Por que `sodium` é necessário

A TON usa **Ed25519** para assinar transações — diferente do Bitcoin/Ethereum que usam secp256k1. A extensão `sodium` do PHP implementa Ed25519 nativamente. É a única extensão criptográfica obrigatória.

```bash
# Verificar se sodium está disponível
php -r "echo sodium_crypto_sign_keypair() ? 'sodium OK' : 'falhou';"
```

---

## 3. Passo 0 — Criar carteiras e contas

> **Este passo é feito antes de escrever qualquer código.**
> Você precisa de pelo menos 2 carteiras: uma para o "dono/admin" e uma para testes como "usuário".

### 3.1 Instalar Tonkeeper (carteira mobile — recomendado)

1. Baixar **Tonkeeper** na App Store ou Google Play
2. Abrir → "Criar nova carteira"
3. **GUARDAR as 24 palavras do mnemônico** em local seguro (papel, cofre, nunca foto)
4. Essa é sua carteira **mainnet**

### 3.2 Ativar modo testnet no Tonkeeper

```
Tonkeeper → Settings → Rolar até o rodapé
→ Tocar no logo do Tonkeeper 5 vezes rapidamente
→ Menu "Dev" aparece
→ "Switch to Testnet"
```

> Agora o Tonkeeper mostra saldo testnet. O endereço muda — anote o novo endereço testnet.

### 3.3 Gerar chaves via script Node.js (para uso no servidor/SDK)

O Tonkeeper guarda as chaves no celular. Para usar no SDK PHP você precisa da chave privada em texto. Use este script:

```bash
# Criar pasta temporária segura
mkdir -p ~/ton-keygen && cd ~/ton-keygen
npm init -y
npm install @ton/crypto @ton/core
```

```javascript
// keygen.js — executar UMA vez e guardar a saída em local seguro
const { mnemonicNew, mnemonicToPrivateKey } = require('@ton/crypto');

(async () => {
    // Gerar carteira OWNER (sua conta de admin/deploy)
    const ownerMnemonic = await mnemonicNew(24);
    const ownerKeys    = await mnemonicToPrivateKey(ownerMnemonic);

    console.log('\n=== CARTEIRA OWNER (admin/deploy) ===');
    console.log('Mnemônico (24 palavras):', ownerMnemonic.join(' '));
    console.log('Chave pública  :', Buffer.from(ownerKeys.publicKey).toString('hex'));
    console.log('Chave privada  :', Buffer.from(ownerKeys.secretKey).toString('hex').slice(0, 64));
    // ATENÇÃO: secretKey do @ton/crypto tem 64 bytes: primeiros 32 = privada, últimos 32 = pública

    // Gerar carteira ALICE (usuário de teste)
    const aliceMnemonic = await mnemonicNew(24);
    const aliceKeys     = await mnemonicToPrivateKey(aliceMnemonic);

    console.log('\n=== CARTEIRA ALICE (usuário de teste) ===');
    console.log('Mnemônico (24 palavras):', aliceMnemonic.join(' '));
    console.log('Chave pública  :', Buffer.from(aliceKeys.publicKey).toString('hex'));
    console.log('Chave privada  :', Buffer.from(aliceKeys.secretKey).toString('hex').slice(0, 64));

    console.log('\n⚠️  COPIE TUDO ACIMA PARA UM LOCAL SEGURO ANTES DE FECHAR O TERMINAL');
    console.log('⚠️  NUNCA COMPARTILHE A CHAVE PRIVADA OU O MNEMÔNICO');
})();
```

```bash
node keygen.js
```

**Saída esperada:**
```
=== CARTEIRA OWNER (admin/deploy) ===
Mnemônico (24 palavras): word1 word2 word3 ... word24
Chave pública  : a1b2c3d4...64chars
Chave privada  : e5f6g7h8...64chars   ← guardar no .env como TON_PRIVATE_KEY_OWNER

=== CARTEIRA ALICE (usuário de teste) ===
Mnemônico (24 palavras): word1 word2 ... word24
Chave pública  : i9j0k1l2...64chars
Chave privada  : m3n4o5p6...64chars   ← guardar no .env como TON_PRIVATE_KEY_ALICE
```

### 3.4 Calcular o endereço da carteira

O endereço TON **não é derivado diretamente da chave pública** como no Ethereum. Na TON, um endereço é o hash de um *wallet contract* que ainda precisa ser deployado. Este script calcula o endereço:

```javascript
// get-address.js
const { mnemonicToPrivateKey } = require('@ton/crypto');
const { WalletContractV4 }     = require('@ton/ton');

(async () => {
    // Substituir pelo mnemônico gerado acima
    const mnemonic = 'word1 word2 word3 ... word24'.split(' ');
    const keys     = await mnemonicToPrivateKey(mnemonic);

    const wallet = WalletContractV4.create({
        publicKey: keys.publicKey,
        workchain: 0,  // 0 = workchain padrão
    });

    console.log('Endereço TON (testnet):', wallet.address.toString({ testOnly: true }));
    console.log('Endereço TON (mainnet):', wallet.address.toString({ testOnly: false }));
    // O endereço físico é o mesmo — apenas o prefixo muda (EQ... testnet, UQ... mainnet)
})();
```

```bash
npm install @ton/ton
node get-address.js
```

**Guardar os endereços gerados.** Eles serão usados nas variáveis de ambiente e nos testes.

> **Por que o endereço começa com EQ ou UQ?**
> `EQ` = Bounceable (testnet/mainnet indiferente, padrão para contratos)
> `UQ` = Non-bounceable (mainnet, para wallets de usuário)
> O hash subjacente é o mesmo — só o encoding base64 muda.

### 3.5 Resumo de contas a criar

| Conta | Uso | Variável .env |
|-------|-----|--------------|
| `owner` | Deploy de contratos, admin | `TON_MNEMONIC_OWNER`, `TON_PRIVATE_KEY_OWNER` |
| `alice` | Usuário de teste | `TON_MNEMONIC_ALICE`, `TON_PRIVATE_KEY_ALICE` |
| `bob` | Segundo usuário para testar transferências | `TON_MNEMONIC_BOB`, `TON_PRIVATE_KEY_BOB` |

---

## 4. Passo 1 — Obter API key do TonCenter

O TonCenter é a principal API HTTP para a TON. A chave é obtida pelo bot `@toncenter` no Telegram — para testnet use `@tontestnetapibot`.

### Para testnet (uso imediato, gratuito)

```
1. Abrir Telegram
2. Buscar: @tontestnetapibot
3. Enviar: /start
4. Enviar: /getcredentials
5. Copiar a API key retornada
6. Guardar no .env como: TONCENTER_API_KEY_TESTNET=sua_key_aqui
```

### Para mainnet (quando for para produção)

```
1. Abrir Telegram
2. Buscar: @toncenterbot (atenção: sem "testnet")
3. Enviar: /start → /getcredentials
4. O plano gratuito permite 1 req/s (suficiente para testes)
5. Guardar no .env como: TONCENTER_API_KEY_MAINNET=sua_key_aqui
```

### Limites do plano gratuito

| Plano | Req/s | Custo |
|-------|-------|-------|
| Free  | 1 req/s | Gratuito |
| Basic | 10 req/s | ~0.5 TON/mês |
| Advanced | 50 req/s | ~2 TON/mês |

Para desenvolvimento e testes, o plano gratuito é suficiente.

---

## 5. Passo 2 — Obter TON de teste (faucet)

> Carteiras TON precisam ser "ativadas" com pelo menos 0.05 TON antes de poder enviar transações.

### Faucet oficial via Telegram bot

```
1. Abrir Telegram
2. Buscar: @testgiver_ton_bot
3. Enviar: /start
4. Enviar o endereço da sua carteira testnet (formato EQ...)
5. Receber 2 TON de teste automaticamente
```

### Faucet alternativo (Chainstack)

A Chainstack oferece faucet TON com até 1 TON testnet por dia, acessível via plataforma web, mini app do Telegram ou API.

```
https://faucet.chainstack.com/ton-testnet-faucet
```

### Faucet TONX (requer cadastro)

Disponível a cada 12 horas, requer cadastro no TONX API. Acesse: https://faucet.tonxapi.com/

### Verificar recebimento

```bash
# Verificar saldo via curl (substitua pelo seu endereço)
curl "https://testnet.toncenter.com/api/v2/getAddressBalance?address=EQ_SEU_ENDERECO" \
  -H "X-API-Key: SUA_API_KEY_TESTNET"

# Resposta esperada:
# {"ok":true,"result":"2000000000"}
# 2000000000 nanoTON = 2 TON
```

---

## 6. Passo 3 — Verificar contas no explorer

```
Testnet explorer: https://testnet.tonscan.org
Mainnet explorer: https://tonscan.org

# Cole o endereço no campo de busca
# Status "Inactive" = chave gerada mas wallet contract não deployado ainda (normal)
# Status "Active"   = wallet contract deployado, pronto para usar
```

> **Importante:** Na TON, uma carteira recém-criada fica "Inactive" até você **enviar** a primeira transação a partir dela (não apenas receber). O wallet contract é deployado automaticamente na primeira saída.

### Ativar (deploy) a carteira owner via script

```javascript
// activate-wallet.js — executa o deploy do wallet contract
const { mnemonicToPrivateKey } = require('@ton/crypto');
const { WalletContractV4, TonClient, internal } = require('@ton/ton');

(async () => {
    const mnemonic = process.env.TON_MNEMONIC_OWNER.split(' ');
    const keys     = await mnemonicToPrivateKey(mnemonic);

    const client = new TonClient({
        endpoint: 'https://testnet.toncenter.com/api/v2/jsonRPC',
        apiKey:   process.env.TONCENTER_API_KEY_TESTNET,
    });

    const wallet   = WalletContractV4.create({ publicKey: keys.publicKey, workchain: 0 });
    const contract = client.open(wallet);

    // Enviar 0 TON para si mesmo ativa o contrato
    await contract.sendTransfer({
        seqno:      await contract.getSeqno(),
        secretKey:  keys.secretKey,
        messages:   [
            internal({
                to:    wallet.address,
                value: '0.01',  // 0.01 TON para pagar o deploy
                bounce: false,
            })
        ]
    });

    console.log('Wallet deployada:', wallet.address.toString({ testOnly: true }));
    console.log('Verificar em: https://testnet.tonscan.org/address/' +
        wallet.address.toString({ testOnly: true }));
})();
```

```bash
TON_MNEMONIC_OWNER="palavra1 palavra2 ... palavra24" \
TONCENTER_API_KEY_TESTNET="sua_key" \
node activate-wallet.js
```

---

## 7. Arquitetura e decisões técnicas

### Por que HTTP e não ADNL/Liteserver?

A TON suporta 4 formas de conexão. Para um SDK PHP hospedado em shared hosting, apenas HTTP via TonCenter é viável:

| Método | Requer | Viável em shared hosting? |
|--------|--------|--------------------------|
| HTTP API (TonCenter) | Apenas Guzzle | ✅ Sim |
| ADNL direto | Extensão C | ❌ Não |
| Tonlib | Binário externo | ❌ Não |
| Liteserver próprio | VPS dedicado | ❌ Não para MVP |

### Particularidades críticas da TON vs outras blockchains

| Conceito | Ethereum | TON |
|---------|----------|-----|
| Assinatura | ECDSA secp256k1 | **Ed25519** (sodium) |
| Serialização | RLP | **Cell / BOC** (bag of cells) |
| Endereço | hash da chave pública | hash do **wallet contract** |
| Wallet | conta simples | **smart contract** deployado |
| Taxas | gas limit × gas price | **gas nanoTON** calculado dinamicamente |
| Transação bounce | não existe | **bounce flag** — TON devolvido se contrato rejeitar |

### O que é uma Cell (célula)

Na TON, **tudo** é serializado em árvores de células. Uma Cell tem:
- Até 1023 bits de dados
- Até 4 referências a outras Cells
- Um hash SHA-256 que identifica a Cell unicamente

Um BOC (Bag of Cells) é a serialização binária de uma árvore de Cells, codificada em base64 para envio via API. **Você nunca envia JSON de transação para a TON — você envia BOC.**

```
Transação = Cell raiz
  ├── Dados da mensagem (Cell)
  │     ├── Destinatário
  │     ├── Valor
  │     └── Payload (comentário, dados de contrato)
  └── Assinatura Ed25519 da Cell raiz (64 bytes)
```

---

## 8. Estrutura de diretórios completa

```
ton-php/
│
├── composer.json
├── README.md
├── CHANGELOG.md
├── .env.example
├── .gitignore
│
├── src/
│   ├── TonClient.php                      ← façade principal
│   │
│   ├── Config/
│   │   ├── Network.php                    ← enum MAINNET | TESTNET
│   │   └── TonConfig.php                  ← endpoint, apiKey, timeout, network
│   │
│   ├── Exception/
│   │   ├── TonException.php               ← base
│   │   ├── TransportException.php
│   │   ├── CryptoException.php
│   │   ├── WalletException.php
│   │   └── ContractException.php
│   │
│   ├── Transport/
│   │   ├── TransportInterface.php
│   │   ├── TonCenterTransport.php         ← HTTP via Guzzle → TonCenter API v2
│   │   └── MockTransport.php              ← para testes unitários
│   │
│   ├── Crypto/
│   │   ├── Ed25519Signer.php              ← assina com sodium_crypto_sign
│   │   ├── KeyPair.php                    ← VO: publicKey + secretKey (Ed25519)
│   │   ├── Mnemonic.php                   ← deriva KeyPair de 24 palavras BIP39-TON
│   │   └── MnemonicValidator.php
│   │
│   ├── Cell/                              ← serialização TON (Cell / BOC)
│   │   ├── Cell.php                       ← estrutura de dados Cell
│   │   ├── CellBuilder.php                ← builder fluente para montar Cells
│   │   ├── CellSlice.php                  ← leitura/parse de Cells recebidas
│   │   ├── BitString.php                  ← manipulação de bits (base da Cell)
│   │   └── BagOfCells.php                 ← serializa/deserializa árvore de Cells → base64
│   │
│   ├── Address/
│   │   ├── TonAddress.php                 ← parse e formatação de endereços TON
│   │   └── AddressParser.php
│   │
│   ├── Transaction/
│   │   ├── Message.php                    ← mensagem interna (internal message)
│   │   ├── TransactionBuilder.php         ← monta Cell de transação completa
│   │   ├── TransactionSigner.php          ← assina a Cell com Ed25519Signer
│   │   └── TransactionBroadcaster.php     ← serializa BOC e envia via transport
│   │
│   ├── Domain/
│   │   ├── Wallet/
│   │   │   ├── WalletV4.php               ← lógica do WalletV4 (versão atual padrão)
│   │   │   ├── WalletReader.php           ← GET saldo, seqno, estado
│   │   │   └── WalletWriter.php           ← transfer (monta + assina + broadcast)
│   │   ├── Account/
│   │   │   ├── Account.php                ← VO: address, balance, state, code
│   │   │   └── AccountReader.php
│   │   └── Transaction/
│   │       ├── TransactionResult.php      ← VO: hash, lt, status, fees
│   │       └── TransactionReader.php      ← GET histórico de transações
│   │
│   ├── Service/
│   │   ├── WalletService.php              ← API pública para operações de wallet
│   │   ├── AccountService.php             ← API pública para leitura de contas
│   │   ├── TransactionService.php         ← API pública para histórico
│   │   └── ChainService.php               ← info do bloco, seqno, etc.
│   │
│   └── Port/
│       ├── SignerInterface.php
│       ├── TransportInterface.php
│       └── ReaderInterface.php
│
├── tests/
│   ├── Unit/
│   │   ├── Crypto/
│   │   │   ├── Ed25519SignerTest.php
│   │   │   ├── MnemonicTest.php
│   │   │   └── KeyPairTest.php
│   │   ├── Cell/
│   │   │   ├── CellBuilderTest.php
│   │   │   ├── BagOfCellsTest.php
│   │   │   └── BitStringTest.php
│   │   ├── Address/
│   │   │   └── TonAddressTest.php
│   │   └── Transaction/
│   │       └── TransactionBuilderTest.php
│   ├── Integration/
│   │   └── TestnetIntegrationTest.php     ← roda com TON_TESTNET=true
│   └── Fixtures/
│       ├── account_response.json
│       ├── seqno_response.json
│       └── broadcast_response.json
│
├── examples/
│   ├── 01-generate-keypair.php
│   ├── 02-get-account-balance.php
│   ├── 03-transfer-ton.php
│   ├── 04-get-transaction-history.php
│   └── 05-check-wallet-state.php
│
└── scripts/
    ├── keygen.js                          ← gera par de chaves Ed25519
    ├── get-address.js                     ← calcula endereço a partir de mnemônico
    └── activate-wallet.js                 ← faz deploy do wallet contract
```

---

## 9. Variáveis de ambiente — referência completa

### `.env.example`

```env
# ── Rede ────────────────────────────────────────────────────────────
TON_NETWORK=testnet
# testnet: https://testnet.toncenter.com/api/v2/jsonRPC
# mainnet: https://toncenter.com/api/v2/jsonRPC

# ── TonCenter API Keys ───────────────────────────────────────────────
# Obtidas via @tontestnetapibot e @toncenterbot no Telegram
TONCENTER_API_KEY_TESTNET=sua_key_testnet_aqui
TONCENTER_API_KEY_MAINNET=sua_key_mainnet_aqui

# ── Carteira OWNER (admin / deploy) ─────────────────────────────────
# Gerada com scripts/keygen.js
TON_MNEMONIC_OWNER=palavra1 palavra2 palavra3 ... palavra24
TON_PUBLIC_KEY_OWNER=hex_64chars
TON_PRIVATE_KEY_OWNER=hex_64chars
TON_ADDRESS_OWNER=EQxxx...endereço_testnet

# ── Carteira ALICE (usuário de teste 1) ──────────────────────────────
TON_MNEMONIC_ALICE=palavra1 palavra2 ... palavra24
TON_PUBLIC_KEY_ALICE=hex_64chars
TON_PRIVATE_KEY_ALICE=hex_64chars
TON_ADDRESS_ALICE=EQxxx...endereço_testnet

# ── Carteira BOB (usuário de teste 2) ────────────────────────────────
TON_MNEMONIC_BOB=palavra1 palavra2 ... palavra24
TON_PUBLIC_KEY_BOB=hex_64chars
TON_PRIVATE_KEY_BOB=hex_64chars
TON_ADDRESS_BOB=EQxxx...endereço_testnet

# ── Configurações de desenvolvimento ────────────────────────────────
TON_TIMEOUT=10
TON_DEBUG=true
```

---

## 10. Implementação — arquivo por arquivo

### `composer.json`

```json
{
    "name": "faustinopsy/ton-php",
    "description": "PHP SDK for The Open Network (TON) blockchain — simple, modern, documented in Portuguese and English",
    "type": "library",
    "license": "MIT",
    "keywords": ["ton", "the-open-network", "blockchain", "telegram", "web3", "crypto", "sdk", "php"],
    "authors": [
        {
            "name": "Faustino",
            "homepage": "https://faustinopsy.com.br"
        }
    ],
    "require": {
        "php": ">=8.2",
        "ext-sodium": "*",
        "ext-hash": "*",
        "ext-json": "*",
        "ext-mbstring": "*",
        "guzzlehttp/guzzle": "^7.8"
    },
    "require-dev": {
        "phpunit/phpunit": "^11.0",
        "phpstan/phpstan": "^1.10",
        "vlucas/phpdotenv": "^5.6"
    },
    "autoload": {
        "psr-4": { "Ton\\": "src/" }
    },
    "autoload-dev": {
        "psr-4": { "Ton\\Tests\\": "tests/" }
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
```

### `src/Config/Network.php`

```php
<?php
declare(strict_types=1);

namespace Ton\Config;

enum Network: string
{
    case MAINNET = 'mainnet';
    case TESTNET = 'testnet';

    public function rpcEndpoint(): string
    {
        return match($this) {
            self::MAINNET => 'https://toncenter.com/api/v2/jsonRPC',
            self::TESTNET => 'https://testnet.toncenter.com/api/v2/jsonRPC',
        };
    }

    public function explorerUrl(string $address): string
    {
        $base = match($this) {
            self::MAINNET => 'https://tonscan.org/address/',
            self::TESTNET => 'https://testnet.tonscan.org/address/',
        };
        return $base . $address;
    }

    public function isTestnet(): bool
    {
        return $this === self::TESTNET;
    }
}
```

### `src/Config/TonConfig.php`

```php
<?php
declare(strict_types=1);

namespace Ton\Config;

final readonly class TonConfig
{
    public string $endpoint;

    public function __construct(
        public string  $apiKey,
        public Network $network  = Network::TESTNET,
        public int     $timeout  = 10,
        public int     $retries  = 2,
        public bool    $debug    = false,
        ?string        $endpoint = null,
    ) {
        $this->endpoint = $endpoint ?? $network->rpcEndpoint();
    }

    public static function fromEnv(): self
    {
        $network = Network::from($_ENV['TON_NETWORK'] ?? 'testnet');
        $key     = $network === Network::TESTNET
            ? ($_ENV['TONCENTER_API_KEY_TESTNET'] ?? '')
            : ($_ENV['TONCENTER_API_KEY_MAINNET'] ?? '');

        return new self(
            apiKey:  $key,
            network: $network,
            timeout: (int) ($_ENV['TON_TIMEOUT'] ?? 10),
            debug:   ($_ENV['TON_DEBUG'] ?? 'false') === 'true',
        );
    }
}
```

### `src/TonClient.php`

```php
<?php
declare(strict_types=1);

namespace Ton;

use Ton\Config\TonConfig;
use Ton\Service\AccountService;
use Ton\Service\ChainService;
use Ton\Service\TransactionService;
use Ton\Service\WalletService;
use Ton\Transport\TonCenterTransport;
use Ton\Crypto\Ed25519Signer;
use Ton\Transaction\TransactionBuilder;
use Ton\Transaction\TransactionSigner;
use Ton\Transaction\TransactionBroadcaster;

/**
 * Façade principal do SDK.
 *
 * Uso mínimo:
 *   $ton = new TonClient('SUA_API_KEY');
 *   $balance = $ton->accounts()->getBalance('EQ...');
 *
 * Uso com transferência:
 *   $ton->wallet()->unlock('mnemônico de 24 palavras');
 *   $ton->wallet()->transfer('EQ_destino', '1.5', 'memo');
 */
final class TonClient
{
    private readonly TonConfig             $config;
    private readonly TonCenterTransport    $transport;
    private readonly Ed25519Signer         $signer;
    private readonly TransactionBuilder    $txBuilder;
    private readonly TransactionSigner     $txSigner;
    private readonly TransactionBroadcaster $broadcaster;

    private ?AccountService     $accountService     = null;
    private ?WalletService      $walletService      = null;
    private ?TransactionService $transactionService = null;
    private ?ChainService       $chainService       = null;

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

    public function accounts(): AccountService
    {
        return $this->accountService ??= new AccountService($this->transport, $this->config);
    }

    public function wallet(): WalletService
    {
        return $this->walletService ??= new WalletService(
            $this->transport,
            $this->config,
            $this->txBuilder,
            $this->txSigner,
            $this->broadcaster,
        );
    }

    public function transactions(): TransactionService
    {
        return $this->transactionService ??= new TransactionService($this->transport, $this->config);
    }

    public function chain(): ChainService
    {
        return $this->chainService ??= new ChainService($this->transport);
    }
}
```

### `src/Crypto/Ed25519Signer.php`

```php
<?php
declare(strict_types=1);

namespace Ton\Crypto;

use Ton\Exception\CryptoException;
use Ton\Port\SignerInterface;

/**
 * Assina mensagens usando Ed25519 via extensão sodium nativa do PHP.
 *
 * A TON usa Ed25519 — diferente de Bitcoin/Ethereum que usam secp256k1.
 * A extensão sodium está disponível em PHP 7.2+ sem instalação adicional.
 */
final class Ed25519Signer implements SignerInterface
{
    /**
     * Assina os bytes de uma Cell hash.
     *
     * @param string $message    Bytes a assinar (não hex — bytes raw)
     * @param string $secretKey  Chave secreta Ed25519: 64 bytes raw (ou hex de 128 chars)
     * @return string            Assinatura: 64 bytes raw
     * @throws CryptoException
     */
    public function sign(string $message, string $secretKey): string
    {
        // Aceitar tanto hex quanto bytes raw
        if (strlen($secretKey) === 128 && ctype_xdigit($secretKey)) {
            $secretKey = hex2bin($secretKey);
        }

        if (strlen($secretKey) !== 64) {
            throw new CryptoException(
                'Ed25519 secret key must be 64 bytes. Got: ' . strlen($secretKey)
            );
        }

        try {
            // sodium_crypto_sign_detached retorna apenas os 64 bytes da assinatura
            return sodium_crypto_sign_detached($message, $secretKey);
        } catch (\SodiumException $e) {
            throw new CryptoException('Signing failed: ' . $e->getMessage(), previous: $e);
        }
    }

    /**
     * Deriva a chave pública a partir da chave secreta.
     *
     * @param string $secretKey  64 bytes raw (ou hex de 128 chars)
     * @return string            32 bytes raw da chave pública
     */
    public function getPublicKey(string $secretKey): string
    {
        if (strlen($secretKey) === 128 && ctype_xdigit($secretKey)) {
            $secretKey = hex2bin($secretKey);
        }

        // Os últimos 32 bytes do secretKey Ed25519 são a chave pública
        return substr($secretKey, 32, 32);
    }

    /**
     * Gera um novo par de chaves Ed25519 aleatório.
     */
    public function generateKeyPair(): KeyPair
    {
        $keypair   = sodium_crypto_sign_keypair();
        $secretKey = sodium_crypto_sign_secretkey($keypair);
        $publicKey = sodium_crypto_sign_publickey($keypair);

        return new KeyPair(
            secretKey: $secretKey,       // 64 bytes raw
            publicKey: $publicKey,       // 32 bytes raw
        );
    }
}
```

### `src/Crypto/Mnemonic.php`

```php
<?php
declare(strict_types=1);

namespace Ton\Crypto;

use Ton\Exception\CryptoException;

/**
 * Deriva um KeyPair Ed25519 a partir de um mnemônico de 24 palavras.
 *
 * A TON usa um esquema próprio de derivação de chave a partir de mnemônico
 * (diferente do BIP39 padrão do Ethereum). O algoritmo é:
 * 1. HMAC-SHA512(seed = "TON default seed", key = mnemônico)
 * 2. O resultado (64 bytes) é passado para PBKDF2-SHA512
 * 3. Os primeiros 32 bytes do resultado são a chave privada Ed25519
 *
 * NOTA PARA IMPLEMENTAÇÃO:
 * Validar este algoritmo contra a implementação de referência:
 * https://github.com/ton-core/ton-crypto/blob/master/src/mnemonic/mnemonic.ts
 */
final class Mnemonic
{
    private const PBKDF2_ITERATIONS = 100000;
    private const PBKDF2_KEYLEN     = 64;

    /**
     * @param string[] $words  Array de 24 palavras
     */
    public static function toKeyPair(array $words): KeyPair
    {
        if (count($words) !== 24) {
            throw new CryptoException('TON mnemonic must have exactly 24 words.');
        }

        $mnemonicStr = implode(' ', $words);

        // Passo 1: verificar se é um mnemônico TON válido
        if (!self::isValidTonMnemonic($words)) {
            throw new CryptoException('Invalid TON mnemonic.');
        }

        // Passo 2: derivar seed via PBKDF2
        $seed = hash_pbkdf2(
            algo:        'sha512',
            password:    $mnemonicStr,
            salt:        '',
            iterations:  self::PBKDF2_ITERATIONS,
            length:      self::PBKDF2_KEYLEN,
            binary:      true,
        );

        // Passo 3: primeiros 32 bytes = chave privada Ed25519
        $privateKey32 = substr($seed, 0, 32);

        // Passo 4: sodium espera 64 bytes (32 priv + 32 pub)
        // Derivar keypair completo a partir dos 32 bytes privados
        $keypair   = sodium_crypto_sign_seed_keypair($privateKey32);
        $secretKey = sodium_crypto_sign_secretkey($keypair); // 64 bytes
        $publicKey = sodium_crypto_sign_publickey($keypair); // 32 bytes

        return new KeyPair(
            secretKey: $secretKey,
            publicKey: $publicKey,
            mnemonic:  $words,
        );
    }

    public static function fromString(string $mnemonic): KeyPair
    {
        return self::toKeyPair(explode(' ', trim($mnemonic)));
    }

    /**
     * Verifica se as palavras formam um mnemônico TON válido.
     * A TON usa uma lista de palavras específica (diferente do BIP39).
     */
    private static function isValidTonMnemonic(array $words): bool
    {
        // Implementação simplificada — verificar comprimento e que são ASCII
        foreach ($words as $word) {
            if (!ctype_alpha($word) || strlen($word) < 3) {
                return false;
            }
        }
        return count($words) === 24;
    }

    /** Gera 24 palavras aleatórias (apenas para testes — em produção usar scripts/keygen.js) */
    public static function generate(): array
    {
        // Para geração segura de mnemônicos, usar o script Node.js (scripts/keygen.js)
        // que usa a implementação oficial @ton/crypto
        throw new \RuntimeException(
            'Use scripts/keygen.js to generate mnemonics. ' .
            'PHP generation is not implemented to avoid wordlist bundling.'
        );
    }
}
```

### `src/Crypto/KeyPair.php`

```php
<?php
declare(strict_types=1);

namespace Ton\Crypto;

final readonly class KeyPair
{
    public function __construct(
        public string  $secretKey,      // 64 bytes raw (Ed25519)
        public string  $publicKey,      // 32 bytes raw
        public ?array  $mnemonic = null,// 24 palavras, apenas quando derivado de mnemônico
    ) {}

    public function secretKeyHex(): string { return bin2hex($this->secretKey); }
    public function publicKeyHex(): string { return bin2hex($this->publicKey); }

    /** Exibe chave de forma segura para logs (nunca logar a chave completa) */
    public function maskedSecretKey(): string
    {
        $hex = $this->secretKeyHex();
        return substr($hex, 0, 8) . '...' . substr($hex, -8);
    }
}
```

### `src/Cell/BitString.php`

```php
<?php
declare(strict_types=1);

namespace Ton\Cell;

use Ton\Exception\TonException;

/**
 * Sequência de bits — unidade base de uma Cell na TON.
 * Suporta escrita de inteiros, endereços e buffers de bytes.
 *
 * NOTA PARA IMPLEMENTAÇÃO:
 * Esta é a parte mais complexa do SDK. Validar cada método
 * contra https://github.com/ton-core/ton-core/blob/master/src/boc/BitString.ts
 */
final class BitString
{
    private string $buffer;  // buffer de bytes
    private int    $length;  // número de bits escritos

    public function __construct(int $capacity = 1023)
    {
        $this->buffer = str_repeat("\x00", (int) ceil($capacity / 8));
        $this->length = 0;
    }

    /** Escreve um único bit (0 ou 1) */
    public function writeBit(int $bit): void
    {
        $byteIndex  = intdiv($this->length, 8);
        $bitIndex   = 7 - ($this->length % 8);

        if ($bit) {
            $byte = ord($this->buffer[$byteIndex]);
            $byte |= (1 << $bitIndex);
            $this->buffer[$byteIndex] = chr($byte);
        }

        $this->length++;
    }

    /** Escreve um inteiro sem sinal de N bits (big-endian) */
    public function writeUint(int|string $value, int $bits): void
    {
        $value = is_string($value) ? hexdec($value) : $value;

        for ($i = $bits - 1; $i >= 0; $i--) {
            $this->writeBit(($value >> $i) & 1);
        }
    }

    /** Escreve N bytes de um buffer */
    public function writeBytes(string $bytes): void
    {
        foreach (str_split($bytes) as $byte) {
            $this->writeUint(ord($byte), 8);
        }
    }

    /** Escreve um endereço TON (267 bits: 2 flag + 8 workchain + 256 hash) */
    public function writeAddress(?string $addressHash, int $workchain = 0): void
    {
        if ($addressHash === null) {
            // addr_none$00
            $this->writeBit(0);
            $this->writeBit(0);
            return;
        }

        // addr_std$10 anycast:(Maybe Anycast) workchain:int8 address:bits256
        $this->writeBit(1);
        $this->writeBit(0);
        $this->writeBit(0); // anycast = none
        $this->writeUint($workchain & 0xFF, 8);
        $this->writeBytes(hex2bin($addressHash));
    }

    public function getLength(): int { return $this->length; }

    /** Retorna os bytes do buffer (sem padding extra) */
    public function toBytes(): string
    {
        $byteLen = (int) ceil($this->length / 8);
        return substr($this->buffer, 0, $byteLen);
    }
}
```

### `src/Cell/Cell.php`

```php
<?php
declare(strict_types=1);

namespace Ton\Cell;

/**
 * Uma Cell da blockchain TON.
 * Estrutura imutável após criação.
 */
final readonly class Cell
{
    /** @param Cell[] $refs */
    public function __construct(
        public BitString $bits,
        public array     $refs = [],     // até 4 referências a outras Cells
        public bool      $exotic = false,
    ) {}

    /** Hash SHA-256 da célula (usado para assinar) */
    public function hash(): string
    {
        return hash('sha256', $this->getRepr(), true);
    }

    /** Representação canônica para hash (bits + hashes dos refs) */
    private function getRepr(): string
    {
        $d1 = count($this->refs) + ($this->exotic ? 8 : 0);
        $d2 = (int) floor($this->bits->getLength() / 8) * 2;
        if ($this->bits->getLength() % 8 !== 0) $d2++;

        $repr = chr($d1) . chr($d2);
        $repr .= $this->bits->toBytes();

        foreach ($this->refs as $ref) {
            $repr .= $ref->hash();
        }

        return $repr;
    }
}
```

### `src/Cell/BagOfCells.php`

```php
<?php
declare(strict_types=1);

namespace Ton\Cell;

/**
 * Serializa/deserializa uma árvore de Cells em BOC (Bag of Cells).
 * O BOC é o formato binário que a API da TON aceita como transação.
 *
 * NOTA PARA IMPLEMENTAÇÃO:
 * O formato BOC é definido na TL-B spec:
 * https://docs.ton.org/develop/data-formats/cell-boc
 * Validar contra: https://github.com/ton-core/ton-core/blob/master/src/boc/serialization.ts
 */
final class BagOfCells
{
    /**
     * Serializa uma Cell raiz para BOC e retorna em base64.
     * Este base64 é enviado direto para a API TonCenter.
     */
    public static function toBase64(Cell $root): string
    {
        return base64_encode(self::serialize($root));
    }

    private static function serialize(Cell $root): string
    {
        // Implementação completa do BOC serializer
        // Ver ordem de implementação: seção 14, Fase 3
        // Referência: https://github.com/ton-core/ton-core/blob/master/src/boc/serialization.ts
        throw new \RuntimeException('Implement BOC serialization — see section 14');
    }
}
```

### `src/Transport/TonCenterTransport.php`

```php
<?php
declare(strict_types=1);

namespace Ton\Transport;

use Ton\Config\TonConfig;
use Ton\Exception\TransportException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Transporte HTTP via TonCenter API v2.
 *
 * Documentação da API: https://toncenter.com/api/v2/
 * Testnet:  https://testnet.toncenter.com/api/v2/
 *
 * Todos os métodos usam JSON-RPC (POST /jsonRPC) ou REST (GET endpoints).
 */
final class TonCenterTransport implements TransportInterface
{
    private readonly Client $http;
    private readonly string $endpoint;
    private readonly string $apiKey;

    public function __construct(TonConfig $config)
    {
        $this->endpoint = $config->endpoint;
        $this->apiKey   = $config->apiKey;
        $this->http     = new Client([
            'timeout'     => $config->timeout,
            'http_errors' => false,
            'headers'     => [
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ],
        ]);
    }

    /**
     * Chama um método da TonCenter API v2 via JSON-RPC.
     *
     * @throws TransportException
     */
    public function call(string $method, array $params = []): array
    {
        try {
            $response = $this->http->post($this->endpoint, [
                'json' => [
                    'id'      => 1,
                    'jsonrpc' => '2.0',
                    'method'  => $method,
                    'params'  => $params,
                ],
                'headers' => ['X-API-Key' => $this->apiKey],
            ]);

            return $this->parse($response, $method);
        } catch (GuzzleException $e) {
            throw new TransportException("HTTP error calling {$method}: " . $e->getMessage(), previous: $e);
        }
    }

    /**
     * Envia uma transação como BOC serializado em base64.
     */
    public function sendBoc(string $bocBase64): array
    {
        return $this->call('sendBoc', ['boc' => $bocBase64]);
    }

    /**
     * Consulta o saldo de uma conta.
     */
    public function getBalance(string $address): string
    {
        $result = $this->call('getAddressBalance', ['address' => $address]);
        return $result['result'] ?? '0';
    }

    /**
     * Consulta informações completas de uma conta.
     */
    public function getAccountInfo(string $address): array
    {
        return $this->call('getAddressInformation', ['address' => $address]);
    }

    /**
     * Consulta o número de sequência (seqno) de uma wallet.
     * Necessário para evitar replay de transações.
     */
    public function getSeqno(string $address): int
    {
        try {
            $result = $this->call('runGetMethod', [
                'address' => $address,
                'method'  => 'seqno',
                'stack'   => [],
            ]);
            return (int) ($result['result']['stack'][0][1] ?? 0);
        } catch (TransportException) {
            return 0; // wallet não inicializada ainda
        }
    }

    /**
     * Consulta o bloco mais recente.
     */
    public function getMasterchainInfo(): array
    {
        return $this->call('getMasterchainInfo');
    }

    private function parse(\Psr\Http\Message\ResponseInterface $response, string $method): array
    {
        $body = (string) $response->getBody();
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new TransportException("Invalid JSON from {$method}: " . substr($body, 0, 200));
        }

        if ($response->getStatusCode() >= 400) {
            $error = $data['error']['message'] ?? $body;
            throw new TransportException("HTTP {$response->getStatusCode()} from {$method}: {$error}");
        }

        if (isset($data['error'])) {
            throw new TransportException("API error from {$method}: " . ($data['error']['message'] ?? json_encode($data['error'])));
        }

        return $data;
    }
}
```

### `src/Transport/MockTransport.php`

```php
<?php
declare(strict_types=1);

namespace Ton\Transport;

final class MockTransport implements TransportInterface
{
    private array $responses  = [];
    public  array $callLog    = [];

    public function willReturn(string $method, array $response): self
    {
        $this->responses[$method] = $response;
        return $this;
    }

    public function call(string $method, array $params = []): array
    {
        $this->callLog[] = ['method' => $method, 'params' => $params];
        return $this->responses[$method]
            ?? throw new \RuntimeException("MockTransport: no response for '{$method}'");
    }

    public function sendBoc(string $bocBase64): array
    {
        return $this->call('sendBoc', ['boc' => $bocBase64]);
    }

    public function getBalance(string $address): string
    {
        return $this->responses['getBalance'] ?? '1000000000';
    }

    public function getAccountInfo(string $address): array
    {
        return $this->call('getAddressInformation', ['address' => $address]);
    }

    public function getSeqno(string $address): int
    {
        return (int) ($this->responses['seqno'] ?? 0);
    }

    public function getMasterchainInfo(): array
    {
        return $this->call('getMasterchainInfo');
    }
}
```

### `src/Address/TonAddress.php`

```php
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
 *   Raw:     0:abc123...64chars
 *   Bounce:  EQAbc...48chars  (base64url, bounceable)
 *   NoBounce:UQAbc...48chars  (base64url, non-bounceable)
 */
final class TonAddress
{
    private int    $workchain;
    private string $hash;       // 32 bytes raw

    private function __construct(int $workchain, string $hash)
    {
        $this->workchain = $workchain;
        $this->hash      = $hash;
    }

    /**
     * Parse de qualquer formato de endereço TON.
     * Aceita: raw (0:abc...), EQ... ou UQ...
     */
    public static function parse(string $address): self
    {
        $address = trim($address);

        // Formato raw: workchain:hex
        if (str_contains($address, ':')) {
            [$workchain, $hex] = explode(':', $address, 2);
            return new self((int) $workchain, hex2bin($hex));
        }

        // Formato base64url (EQ... ou UQ...)
        $decoded = base64_decode(strtr($address, '-_', '+/'));
        if ($decoded === false || strlen($decoded) !== 36) {
            throw new TonException("Invalid TON address: {$address}");
        }

        // Estrutura: 1 byte flags + 1 byte workchain + 32 bytes hash + 2 bytes CRC
        $workchain = ord($decoded[1]);
        $workchain = $workchain > 127 ? $workchain - 256 : $workchain; // signed byte
        $hash      = substr($decoded, 2, 32);

        return new self($workchain, $hash);
    }

    /**
     * Serializa como base64url bounceable (EQ...) — padrão para contratos.
     */
    public function toBounceable(bool $testOnly = false): string
    {
        $tag = $testOnly ? 0x91 : 0x11; // bounceable flag
        return $this->encode($tag);
    }

    /**
     * Serializa como base64url non-bounceable (UQ...) — para carteiras de usuário.
     */
    public function toNonBounceable(bool $testOnly = false): string
    {
        $tag = $testOnly ? 0x90 : 0x51;
        return $this->encode($tag);
    }

    /** Hash hex do endereço (256 bits = 64 chars hex) */
    public function hashHex(): string { return bin2hex($this->hash); }

    public function getWorkchain(): int { return $this->workchain; }
    public function getHashBytes(): string { return $this->hash; }

    private function encode(int $tag): string
    {
        $data = chr($tag) . chr($this->workchain & 0xFF) . $this->hash;
        $crc  = self::crc16($data);
        $full = $data . pack('n', $crc);
        return rtrim(strtr(base64_encode($full), '+/', '-_'), '=');
    }

    private static function crc16(string $data): int
    {
        $crc = 0;
        for ($i = 0; $i < strlen($data); $i++) {
            $crc ^= ord($data[$i]) << 8;
            for ($j = 0; $j < 8; $j++) {
                $crc = ($crc & 0x8000) ? ($crc << 1) ^ 0x1021 : $crc << 1;
            }
        }
        return $crc & 0xFFFF;
    }
}
```

### `src/Service/WalletService.php`

```php
<?php
declare(strict_types=1);

namespace Ton\Service;

use Ton\Config\TonConfig;
use Ton\Crypto\KeyPair;
use Ton\Crypto\Mnemonic;
use Ton\Domain\Transaction\TransactionResult;
use Ton\Exception\WalletException;
use Ton\Transaction\TransactionBroadcaster;
use Ton\Transaction\TransactionBuilder;
use Ton\Transaction\TransactionSigner;
use Ton\Transport\TonCenterTransport;

/**
 * Operações de wallet: unlock, transfer, deploy.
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
        private readonly TonCenterTransport  $transport,
        private readonly TonConfig           $config,
        private readonly TransactionBuilder  $builder,
        private readonly TransactionSigner   $signer,
        private readonly TransactionBroadcaster $broadcaster,
    ) {}

    /**
     * Desbloqueia a carteira a partir de um mnemônico de 24 palavras.
     * As chaves ficam em memória — nunca persistidas.
     */
    public function unlock(string|array $mnemonic): self
    {
        $words = is_string($mnemonic) ? explode(' ', trim($mnemonic)) : $mnemonic;

        $this->keyPair = Mnemonic::toKeyPair($words);
        $this->address = $this->deriveAddress($this->keyPair);

        return $this;
    }

    /**
     * Desbloqueia a partir de chave privada diretamente (hex de 64 chars).
     * Para uso em servidores onde o mnemônico não é armazenado.
     */
    public function unlockWithPrivateKey(string $privateKeyHex, string $publicKeyHex): self
    {
        $this->keyPair = new KeyPair(
            secretKey: hex2bin($privateKeyHex . $publicKeyHex), // Ed25519: priv(32) + pub(32)
            publicKey: hex2bin($publicKeyHex),
        );
        $this->address = $this->deriveAddress($this->keyPair);

        return $this;
    }

    /**
     * Transfere TON para um endereço.
     *
     * @param string $to       Endereço destino (qualquer formato TON)
     * @param string $amount   Valor em TON, ex: "1.5"
     * @param string $comment  Comentário (opcional)
     * @param bool   $bounce   Se true, TON é devolvido se o destino não existir
     */
    public function transfer(
        string $to,
        string $amount,
        string $comment = '',
        bool   $bounce  = false,
    ): TransactionResult {
        $this->assertUnlocked();

        $seqno = $this->transport->getSeqno($this->address);

        $cell = $this->builder->buildTransfer(
            from:    $this->address,
            to:      $to,
            amount:  $this->toNanoTon($amount),
            seqno:   $seqno,
            comment: $comment,
            bounce:  $bounce,
        );

        $signedCell = $this->signer->sign($cell, $this->keyPair->secretKey);
        return $this->broadcaster->send($signedCell);
    }

    public function getAddress(): string
    {
        $this->assertUnlocked();
        return $this->address;
    }

    public function isUnlocked(): bool { return $this->keyPair !== null; }

    public function lock(): void
    {
        // Zerar memória antes de nullificar
        if ($this->keyPair !== null) {
            sodium_memzero($key = $this->keyPair->secretKey);
        }
        $this->keyPair = null;
        $this->address = null;
    }

    /** Converte "1.5" TON para nanoTON (inteiro) */
    private function toNanoTon(string $amount): int
    {
        return (int) bcmul($amount, '1000000000', 0);
    }

    /** Deriva endereço TON a partir do KeyPair (WalletV4) */
    private function deriveAddress(KeyPair $keyPair): string
    {
        // Lógica de derivação de endereço WalletV4
        // Implementar na Fase 4 — ver seção 14
        throw new \RuntimeException('Implement address derivation — see section 14');
    }

    private function assertUnlocked(): void
    {
        if (!$this->isUnlocked()) {
            throw new WalletException('Wallet is locked. Call unlock() first.');
        }
    }
}
```

---

## 11. Como a TON funciona por dentro

### Fluxo de uma transferência (passo a passo)

```
1. Consultar seqno atual da wallet
   GET /runGetMethod { address, method: "seqno" }
   → seqno: 5  (incrementa a cada tx, previne replay)

2. Montar a mensagem interna (internal message)
   Cell {
     bits: [
       workchain_id (8 bits)
       dest_address (256 bits)
       amount (grams/nanoTON, variable)
       flags (bounce, etc)
       comment (opcional)
     ]
   }

3. Montar o corpo da transação (WalletV4 transfer)
   Cell {
     bits: [
       subwallet_id (32 bits) = 698983191
       valid_until  (32 bits) = now + 60s (expiry)
       seqno        (32 bits) = 5
       op           (8 bits)  = 0 (send)
     ]
     refs: [ mensagem interna ]
   }

4. Assinar o hash da Cell de transação
   signature = Ed25519.sign(cell.hash(), secretKey)
   → 64 bytes de assinatura

5. Montar Cell final com assinatura no início
   Cell final {
     bits: [ signature (512 bits = 64 bytes) + corpo da tx ]
   }

6. Serializar para BOC (Bag of Cells) em base64

7. Enviar para a API
   POST /sendBoc { boc: "base64..." }
   → { ok: true, result: { hash: "txhash..." } }
```

### O que é seqno e por que importa

O `seqno` é um contador que previne que a mesma transação seja enviada duas vezes. Toda wallet tem um seqno que começa em 0 e incrementa a cada transação enviada. Se você tentar enviar uma transação com seqno incorreto, a blockchain rejeita.

```php
// Sempre consultar o seqno IMEDIATAMENTE antes de assinar
// Um seqno obtido 5 minutos atrás pode já estar desatualizado
$seqno = $transport->getSeqno($address);
$tx    = buildTransaction($seqno);
$tx    = sign($tx);
send($tx);
```

---

## 12. Criptografia — células, BOC e Ed25519

### Ed25519 vs secp256k1

| | secp256k1 (Bitcoin/Ethereum) | Ed25519 (TON/Solana) |
|--|--|--|
| Tipo | ECDSA | EdDSA |
| Chave privada | 32 bytes | 32 bytes |
| Chave pública | 33 bytes (comprimida) | 32 bytes |
| Assinatura | 64–72 bytes (DER) | 64 bytes (fixo) |
| PHP | mdanter/ecc ou FFI | **sodium** nativo |
| Velocidade | Lenta em PHP puro | **Rápida** (C nativo) |

### Verificação cruzada das chaves

Antes de usar em produção, verificar que as chaves geradas pelo Node.js (`keygen.js`) produzem as mesmas assinaturas que o PHP:

```php
// test-crypto-compatibility.php
// Rodar: php test-crypto-compatibility.php

$privateKeyHex = 'COLE_AQUI_O_PRIVATE_KEY_HEX_DO_KEYGEN';
$publicKeyHex  = 'COLE_AQUI_O_PUBLIC_KEY_HEX_DO_KEYGEN';
$message       = 'mensagem de teste 123';

$secretKey = hex2bin($privateKeyHex . $publicKeyHex);
$signature = sodium_crypto_sign_detached($message, $secretKey);

echo 'Assinatura PHP: ' . bin2hex($signature) . PHP_EOL;
echo 'Verificar que bate com a assinatura do mesmo message no Node.js' . PHP_EOL;
```

```javascript
// test-crypto-compatibility.js (rodar em paralelo)
const { sign } = require('@ton/crypto');
const privateKey = Buffer.from('COLE_AQUI_O_PRIVATE_KEY_HEX', 'hex');
const message    = Buffer.from('mensagem de teste 123');
const signature  = await sign(message, privateKey);
console.log('Assinatura Node:', signature.toString('hex'));
// Deve bater com a assinatura PHP acima
```

---

## 13. Testes

### Unitários (sem rede)

```bash
vendor/bin/phpunit tests/Unit
```

### Integração (requer testnet + .env configurado)

```bash
# Copiar .env.example e preencher
cp .env.example .env

# Rodar apenas integração
TON_TESTNET=true vendor/bin/phpunit tests/Integration

# Exemplo de teste de integração
# tests/Integration/TestnetIntegrationTest.php
```

```php
#[Group('integration')]
final class TestnetIntegrationTest extends TestCase
{
    private TonClient $ton;

    protected function setUp(): void
    {
        if (!getenv('TON_TESTNET')) {
            $this->markTestSkipped('Set TON_TESTNET=true to run');
        }
        $this->ton = new TonClient(TonConfig::fromEnv());
    }

    public function test_get_balance_of_known_address(): void
    {
        // Endereço de um contrato público na testnet
        $balance = $this->ton->accounts()->getBalance('EQD...');
        $this->assertGreaterThanOrEqual(0, $balance);
    }

    public function test_transfer_between_test_accounts(): void
    {
        $this->ton->wallet()->unlock(getenv('TON_MNEMONIC_OWNER'));
        $result = $this->ton->wallet()->transfer(
            to:      getenv('TON_ADDRESS_ALICE'),
            amount:  '0.01',
            comment: 'teste SDK',
        );

        $this->assertTrue($result->isSuccess());
        $this->assertNotEmpty($result->hash);
    }
}
```

---

## 14. Ordem de implementação para IA agêntica

```
FASE 1 — Scaffolding (sem criptografia, sem blockchain)
  1.1  composer.json
  1.2  src/Config/Network.php + TonConfig.php
  1.3  src/Exception/ (5 arquivos)
  1.4  src/Transport/TransportInterface.php
  1.5  src/Transport/MockTransport.php
  1.6  src/Transport/TonCenterTransport.php
  → CHECKPOINT: composer install sem erros
    php -r "require 'vendor/autoload.php'; new Ton\Transport\TonCenterTransport(new Ton\Config\TonConfig('test'));"

FASE 2 — Endereços e leitura
  2.1  src/Address/TonAddress.php (parse + formatação)
  2.2  src/Domain/Account/Account.php (VO)
  2.3  src/Domain/Account/AccountReader.php
  2.4  src/Service/AccountService.php
  2.5  src/Service/ChainService.php
  2.6  tests/Unit/Address/TonAddressTest.php
  → CHECKPOINT: vendor/bin/phpunit tests/Unit/Address passa
    curl testnet.toncenter.com/api/v2/getAddressBalance?address=EQ... retorna saldo

FASE 3 — Criptografia Ed25519
  3.1  src/Crypto/KeyPair.php
  3.2  src/Crypto/Ed25519Signer.php (assinar + getPublicKey)
  3.3  src/Crypto/Mnemonic.php (derivação de chave de 24 palavras)
  3.4  tests/Unit/Crypto/Ed25519SignerTest.php
  3.5  tests/Unit/Crypto/MnemonicTest.php (vetor de teste fixo)
  → CHECKPOINT: assinar 'hello' com chave conhecida e verificar assinatura
    sodium_crypto_sign_verify_detached($sig, 'hello', $pubkey) === true

FASE 4 — Células e BOC
  4.1  src/Cell/BitString.php
  4.2  src/Cell/Cell.php
  4.3  src/Cell/CellBuilder.php
  4.4  src/Cell/CellSlice.php (parse de cells recebidas)
  4.5  src/Cell/BagOfCells.php (serializer)
  4.6  tests/Unit/Cell/BitStringTest.php
  4.7  tests/Unit/Cell/BagOfCellsTest.php
  → CHECKPOINT: serializar uma Cell simples e comparar o BOC com saída do @ton/core do Node.js

FASE 5 — Transações
  5.1  src/Transaction/TransactionBuilder.php (buildTransfer)
  5.2  src/Transaction/TransactionSigner.php (assina a Cell)
  5.3  src/Transaction/TransactionBroadcaster.php (sendBoc)
  5.4  src/Domain/Transaction/TransactionResult.php
  5.5  src/Domain/Wallet/WalletV4.php (derivação de endereço)
  5.6  src/Service/WalletService.php (unlock + transfer)
  5.7  tests/Unit/Transaction/TransactionBuilderTest.php
  → CHECKPOINT: tx mockada com MockTransport retorna TransactionResult correto

FASE 6 — TonClient e integração
  6.1  src/TonClient.php (façade)
  6.2  examples/ (5 arquivos)
  6.3  tests/Integration/TestnetIntegrationTest.php
  → CHECKPOINT: TON_TESTNET=true phpunit tests/Integration — transfer passa com status success

FASE 7 — Polimento
  7.1  src/Service/TransactionService.php (histórico de txs)
  7.2  Docblocks completos em todos os arquivos
  7.3  CHANGELOG.md
  7.4  composer.json final com keywords
  → CHECKPOINT: phpstan --level=8 sem erros
```

---

## 15. Publicação no Packagist

```bash
# 1. Criar repositório público no GitHub
#    Nome: faustinopsy/ton-php

# 2. Fazer o primeiro commit e push

# 3. Criar tag semântica
git tag v0.1.0-alpha
git push origin v0.1.0-alpha

# 4. Registrar no Packagist
#    https://packagist.org/packages/submit
#    URL: https://github.com/faustinopsy/ton-php

# 5. Configurar webhook automático
#    GitHub repo → Settings → Webhooks → Add webhook
#    URL: https://packagist.org/api/github
#    Secret: token do Packagist

# 6. Testar instalação
mkdir /tmp/test-ton-php && cd /tmp/test-ton-php
composer require faustinopsy/ton-php
php -r "require 'vendor/autoload.php'; \$t = new Ton\TonClient('key'); echo 'OK';"
```

---

## 16. Diferencial vs olifanton/ton

| Aspecto | olifanton/ton | faustinopsy/ton-php |
|---------|--------------|---------------------|
| Documentação PT-BR | Nenhuma | Completa |
| Exemplos de uso real | Poucos | 5 exemplos práticos |
| API fluente | Parcial | Sim — `$ton->wallet()->transfer()` |
| PHP mínimo | 8.1 | 8.2 (readonly, enums nativos) |
| Suporte a mnemônico | Lib separada | Integrado |
| Foco em freelancer/pagamento | Não | Sim — casos de uso reais |
| Status | Manutenção básica | Ativo |
| Testes | Parciais | PHPStan level 8 + integração |

---

## Referências técnicas

- TON Docs: https://docs.ton.org
- TonCenter API: https://toncenter.com/api/v2/
- Testnet TonCenter: https://testnet.toncenter.com/api/v2/
- Testnet Explorer: https://testnet.tonscan.org
- @ton/crypto (referência de mnemônico): https://github.com/ton-core/ton-crypto
- @ton/core (referência de Cell/BOC): https://github.com/ton-core/ton-core
- WalletV4 spec: https://github.com/ton-blockchain/wallet-contract
- TonCenter API Key (@tontestnetapibot): https://t.me/tontestnetapibot
- Testnet Faucet (@testgiver_ton_bot): https://t.me/testgiver_ton_bot
- TON PHP SDK Grant Issue: https://github.com/ton-society/grants-and-bounties/issues/205

---

*Documento para IA agêntica Claude. Implementar na ordem da Seção 14.
Cada fase tem um checkpoint verificável antes de avançar.*

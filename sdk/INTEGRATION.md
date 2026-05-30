# Guia de Integração — faustinopsy/ton-php

> **Para quem:** desenvolvedor PHP que tem um sistema ou loja existente
> e quer adicionar pagamentos em TON, sem precisar entender blockchain.
>
> Este guia cobre os 4 casos de uso mais comuns:
> 1. Verificar se um endereço TON é válido
> 2. Consultar saldo de uma carteira
> 3. Detectar que um pagamento foi recebido
> 4. Enviar TON de forma programática

---

## Índice

1. [Instalação](#1-instalação)
2. [Configuração mínima](#2-configuração-mínima)
3. [Caso de uso 1 — Validar endereço TON](#3-caso-de-uso-1--validar-endereço-ton)
4. [Caso de uso 2 — Consultar saldo](#4-caso-de-uso-2--consultar-saldo)
5. [Caso de uso 3 — Detectar pagamento recebido](#5-caso-de-uso-3--detectar-pagamento-recebido)
6. [Caso de uso 4 — Enviar TON](#6-caso-de-uso-4--enviar-ton)
7. [Integração com Laravel](#7-integração-com-laravel)
8. [Integração com Slim / outro framework](#8-integração-com-slim--outro-framework)
9. [Integração sem framework (PHP puro)](#9-integração-sem-framework-php-puro)
10. [Padrão recomendado para gateway de pagamento](#10-padrão-recomendado-para-gateway-de-pagamento)
11. [Erros e tratamento de exceções](#11-erros-e-tratamento-de-exceções)
12. [Testnet vs Mainnet — como alternar](#12-testnet-vs-mainnet--como-alternar)
13. [Checklist antes de ir para produção](#13-checklist-antes-de-ir-para-produção)

---

## 1. Instalação

```bash
composer require faustinopsy/ton-php
```

**Requisitos:**
- PHP 8.2+
- Extensão `ext-sodium` habilitada (para criptografia Ed25519)
- Extensão `ext-curl` (para requisições HTTP via Guzzle)

Verificar antes de instalar:

```bash
php -m | grep -E "sodium|curl"
# Deve aparecer: sodium e curl
```

Se faltar `sodium`:

```bash
# Ubuntu/Debian
sudo apt install php8.2-sodium

# macOS (Homebrew)
brew install php   # já inclui sodium

# Windows — descomentar no php.ini:
#   ;extension=sodium  →  extension=sodium
```

---

## 2. Configuração mínima

O SDK precisa de apenas uma coisa para funcionar: uma **API key do TonCenter**.

### Obter a API key (gratuita)

**Para testnet (desenvolvimento):**
```
Telegram → @tontestnetapibot → /start → /getcredentials
```

**Para mainnet (produção):**
```
Telegram → @toncenterbot → /start → /getcredentials
```

O plano gratuito suporta 1 requisição/segundo — suficiente para a maioria das lojas.

### Criar o cliente

```php
use Ton\TonClient;
use Ton\Config\TonConfig;
use Ton\Config\Network;

// Forma mais simples (testnet por padrão)
$ton = new TonClient('SUA_API_KEY_TESTNET');

// Forma explícita com configuração completa
$ton = new TonClient(new TonConfig(
    apiKey:  $_ENV['TONCENTER_API_KEY_TESTNET'],
    network: Network::TESTNET,
    timeout: 10,
));

// A partir de variáveis de ambiente (.env)
// Requer: TON_NETWORK, TONCENTER_API_KEY_TESTNET ou TONCENTER_API_KEY_MAINNET
$ton = new TonClient(TonConfig::fromEnv());
```

**Variáveis de ambiente esperadas por `fromEnv()`:**

```env
TON_NETWORK=testnet                            # ou mainnet
TONCENTER_API_KEY_TESTNET=sua_chave_testnet
TONCENTER_API_KEY_MAINNET=sua_chave_mainnet
TON_TIMEOUT=10                                 # opcional, default 10s
TON_DEBUG=false                                # opcional
```

---

## 3. Caso de uso 1 — Validar endereço TON

Antes de persistir um endereço TON no banco, valide com o SDK.
O SDK verifica o formato, workchain e o checksum CRC-16.

```php
use Ton\Address\TonAddress;
use Ton\Exception\TonException;

function isValidTonAddress(string $address): bool
{
    try {
        TonAddress::parse($address);
        return true;
    } catch (TonException) {
        return false;
    }
}

// Normalizar para o formato canônico antes de salvar no banco
function normalizeTonAddress(string $address): string
{
    return TonAddress::parse($address)->toBounceable(testOnly: false);
}

// Uso
$input = $_POST['wallet_address'] ?? '';

if (!isValidTonAddress($input)) {
    // Retornar erro para o usuário
    echo json_encode(['error' => 'Endereço TON inválido']);
    exit;
}

$normalized = normalizeTonAddress($input);
// Salvar $normalized no banco — sempre no formato canônico EQ...
```

**Formatos aceitos pelo `parse()`:**

| Formato | Exemplo | Contexto |
|---------|---------|---------|
| Raw | `0:abc123...64hex` | Interno, nunca mostrar ao usuário |
| Bounceable mainnet | `EQAbc...48chars` | Padrão para contratos e lojas |
| Non-bounceable mainnet | `UQAbc...48chars` | Carteiras de usuário final |
| Bounceable testnet | `kQAbc...48chars` | Desenvolvimento |
| Non-bounceable testnet | `kAAbc...48chars` | Desenvolvimento |

---

## 4. Caso de uso 2 — Consultar saldo

```php
use Ton\TonClient;
use Ton\Exception\TonException;

$ton = new TonClient('SUA_API_KEY');

// Saldo em nanoTON (string — evita overflow em sistemas 32-bit)
$balanceNano = $ton->accounts()->getBalance('EQseu_endereco_aqui');
// "2000000000"

// Saldo em TON (float — usar apenas para exibição)
$balanceTon = $ton->accounts()->getBalanceTon('EQseu_endereco_aqui');
// 2.0

// Estado completo da conta
$account = $ton->accounts()->getAccount('EQseu_endereco_aqui');
echo $account->state;       // "active" | "uninitialized" | "frozen"
echo $account->balanceTon(); // 2.0
echo $account->isActive();  // true ou false

// URL do explorer para mostrar ao usuário
$url = $ton->accounts()->explorerUrl('EQseu_endereco_aqui');
// "https://tonscan.org/address/EQseu_endereco_aqui"
```

**Atenção:** `getBalance()` retorna **nanoTON como string**. 1 TON = 1.000.000.000 nanoTON.
Use `bcmath` para aritmética em nanoTON — nunca `float`:

```php
// Correto — usando bcmath
$totalNano = bcadd($price1Nano, $price2Nano, 0);

// Errado — float perde precisão em valores grandes
$totalNano = (float)$price1Nano + (float)$price2Nano; // ❌
```

---

## 5. Caso de uso 3 — Detectar pagamento recebido

Este é o caso de uso mais importante para um gateway de pagamento.
O fluxo é:

```
1. Gerar código único para o pedido (ex: "ORD-00042")
2. Exibir ao usuário: endereço da loja + valor em TON + código
3. Usuário envia TON com o código no campo "comentário" do Tonkeeper
4. Seu sistema consulta as transações recebidas e procura pelo código
5. Quando encontrar: marcar pedido como pago
```

### 5.1 Consultar transações recebidas

```php
use Ton\TonClient;

$ton          = new TonClient('SUA_API_KEY');
$storeAddress = 'EQendereco_da_sua_loja';

// Listar as últimas 20 transações recebidas
$transactions = $ton->transactions()->getIncoming($storeAddress, limit: 20);

foreach ($transactions as $tx) {
    echo $tx->comment;       // "ORD-00042"
    echo $tx->amountTon();   // 1.35
    echo $tx->amount;        // 1350000000 (nanoTON)
    echo $tx->from;          // endereço do pagador
    echo $tx->hash;          // hash da transação
    echo $tx->timestamp;     // unix timestamp
}
```

### 5.2 Buscar pagamento por código do pedido

```php
// Verificar se um pedido específico foi pago
$payment = $ton->transactions()->findByComment(
    address: $storeAddress,
    comment: 'ORD-00042',   // busca case-insensitive
    limit:   50,
);

if ($payment !== null) {
    // Verificar se o valor está correto (aceitar até 1% a menos)
    $expectedNano = 1_350_000_000; // 1.35 TON em nanoTON
    $tolerance    = 0.99;

    if ($payment->amount >= (int)($expectedNano * $tolerance)) {
        // Pagamento confirmado!
        $txHash = $payment->hash;
        $txUrl  = $ton->transactions()->explorerUrl($txHash);

        // Marcar pedido como pago no seu banco
        markOrderAsPaid($orderId, $txHash);
    }
}
```

### 5.3 Implementação de polling (verificação periódica)

```php
// Endpoint que o frontend chama a cada 10 segundos
// GET /api/payment-status/{order_id}

function checkPaymentStatus(int $orderId, TonClient $ton): array
{
    $order = getOrderFromDatabase($orderId); // seu código

    if ($order['status'] === 'PAID') {
        return ['status' => 'PAID', 'is_final' => true];
    }

    if ($order['expires_at'] < time()) {
        updateOrderStatus($orderId, 'EXPIRED');
        return ['status' => 'EXPIRED', 'is_final' => true];
    }

    // Verificar na blockchain
    $payment = $ton->transactions()->findByComment(
        address: $_ENV['TON_STORE_ADDRESS'],
        comment: $order['comment_key'], // ex: "ORD-00042"
        limit:   50,
    );

    if ($payment !== null && $payment->amount >= $order['expected_nano'] * 0.99) {
        updateOrderStatus($orderId, 'PAID', $payment->hash);
        return ['status' => 'PAID', 'is_final' => true, 'tx_hash' => $payment->hash];
    }

    return ['status' => 'PENDING', 'is_final' => false];
}
```

### 5.4 Alternativa: cron job (para servidores sem WebSocket)

```php
// bin/check-payments.php — rodar a cada 1 minuto via cron
// crontab: * * * * * php /caminho/para/bin/check-payments.php

require 'vendor/autoload.php';

$ton    = new Ton\TonClient($_ENV['TONCENTER_API_KEY_TESTNET']);
$orders = getPendingOrders(); // seu código — retorna pedidos com status PENDING

foreach ($orders as $order) {
    if ($order['expires_at'] < time()) {
        updateOrderStatus($order['id'], 'EXPIRED');
        continue;
    }

    $payment = $ton->transactions()->findByComment(
        address: $_ENV['TON_STORE_ADDRESS'],
        comment: $order['comment_key'],
        limit:   50,
    );

    if ($payment !== null && $payment->amount >= $order['expected_nano'] * 0.99) {
        updateOrderStatus($order['id'], 'PAID', $payment->hash);
        deliverOrder($order['id']); // seu código de entrega
    }
}
```

---

## 6. Caso de uso 4 — Enviar TON

Use quando seu sistema precisa enviar TON para um endereço
(ex: devolução, pagamento de fornecedor, distribuição de saldo).

**Atenção:** para enviar TON, você precisa das 24 palavras do mnemônico
da carteira remetente. Guarde-as com segurança — nunca no código-fonte.

```php
use Ton\TonClient;
use Ton\Exception\WalletException;
use Ton\Exception\TonException;

$ton = new TonClient('SUA_API_KEY');

try {
    // 1. Desbloquear a carteira com o mnemônico (chaves ficam apenas em memória)
    $ton->wallet()->unlock($_ENV['TON_STORE_MNEMONIC']);

    // 2. Verificar saldo antes de enviar
    $address = $ton->wallet()->getAddress();
    $balance = $ton->accounts()->getBalanceTon($address);

    if ($balance < 0.05) {
        throw new \RuntimeException("Saldo insuficiente: {$balance} TON");
    }

    // 3. Enviar
    $result = $ton->wallet()->transfer(
        to:      'EQendereco_destinatario',
        amount:  '0.5',        // em TON, string para evitar float impreciso
        comment: 'reembolso pedido 42',
        bounce:  false,        // false = não devolver se destino não existir
    );

    if ($result->isSuccess()) {
        echo "Enviado! Hash: " . $result->hash;
        echo "Explorer: " . $ton->transactions()->explorerUrl($result->hash);
    } else {
        echo "Erro: " . $result->error;
    }

} catch (WalletException $e) {
    // Mnemônico inválido, wallet bloqueada, etc.
    error_log("WalletException: " . $e->getMessage());
} catch (TonException $e) {
    // Erro de rede, API key inválida, etc.
    error_log("TonException: " . $e->getMessage());
} finally {
    // Sempre travar a wallet ao fim — limpa a chave da memória
    $ton->wallet()->lock();
}
```

**Regra de segurança:** nunca armazene o mnemônico em banco de dados.
Guarde apenas no `.env` com permissão `chmod 600`.

---

## 7. Integração com Laravel

### 7.1 Instalar e publicar configuração

```bash
composer require faustinopsy/ton-php
```

Adicionar ao `.env`:

```env
TON_NETWORK=testnet
TONCENTER_API_KEY_TESTNET=sua_chave
TON_STORE_ADDRESS=EQ...
TON_STORE_MNEMONIC=palavra1 palavra2 ... palavra24
```

### 7.2 Criar um Service Provider

```php
// app/Providers/TonServiceProvider.php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Ton\TonClient;
use Ton\Config\TonConfig;
use Ton\Config\Network;

class TonServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TonClient::class, function () {
            return new TonClient(new TonConfig(
                apiKey:  config('services.ton.api_key'),
                network: Network::from(config('services.ton.network', 'testnet')),
                timeout: (int) config('services.ton.timeout', 10),
            ));
        });
    }
}
```

```php
// config/services.php — adicionar:
'ton' => [
    'api_key' => env('TONCENTER_API_KEY_TESTNET'),
    'network' => env('TON_NETWORK', 'testnet'),
    'timeout' => env('TON_TIMEOUT', 10),
],
```

```php
// config/app.php — registrar o provider:
App\Providers\TonServiceProvider::class,
```

### 7.3 Usar nos controllers

```php
// app/Http/Controllers/PaymentController.php

use Ton\TonClient;

class PaymentController extends Controller
{
    public function __construct(
        private readonly TonClient $ton,
    ) {}

    public function checkStatus(string $orderId): JsonResponse
    {
        $order   = Order::findOrFail($orderId);
        $payment = $this->ton->transactions()->findByComment(
            address: config('services.ton.store_address'),
            comment: $order->comment_key,
        );

        if ($payment && $payment->amount >= $order->expected_nano * 0.99) {
            $order->update(['status' => 'PAID', 'tx_hash' => $payment->hash]);
            return response()->json(['status' => 'PAID']);
        }

        return response()->json(['status' => 'PENDING']);
    }
}
```

---

## 8. Integração com Slim / outro framework

```php
// Registrar no container PHP-DI ou Pimple

use Ton\TonClient;
use Ton\Config\TonConfig;
use Ton\Config\Network;

// PHP-DI
$container->set(TonClient::class, function () {
    return new TonClient(new TonConfig(
        apiKey:  $_ENV['TONCENTER_API_KEY_TESTNET'],
        network: Network::TESTNET,
    ));
});

// Pimple
$container[TonClient::class] = fn($c) => new TonClient(
    new TonConfig(apiKey: $_ENV['TONCENTER_API_KEY_TESTNET'])
);
```

---

## 9. Integração sem framework (PHP puro)

```php
<?php
// gateway.php — arquivo único de integração

require 'vendor/autoload.php';

use Ton\TonClient;
use Ton\Config\TonConfig;
use Ton\Config\Network;

// Carregar .env manualmente se não tiver framework
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $_ENV[trim($key)] = trim($value);
    }
}

// Instanciar o cliente
$ton = new TonClient(new TonConfig(
    apiKey:  $_ENV['TONCENTER_API_KEY_TESTNET'] ?? '',
    network: Network::TESTNET,
));

// Verificar pagamento
$address = $_ENV['TON_STORE_ADDRESS'] ?? '';
$comment = $_GET['order_id'] ?? '';   // ex: "ORD-00042"

header('Content-Type: application/json');

try {
    $payment = $ton->transactions()->findByComment($address, $comment);
    echo json_encode([
        'paid'    => $payment !== null,
        'amount'  => $payment?->amountTon(),
        'tx_hash' => $payment?->hash,
    ]);
} catch (\Ton\Exception\TonException $e) {
    http_response_code(503);
    echo json_encode(['error' => 'Blockchain unavailable']);
}
```

---

## 10. Padrão recomendado para gateway de pagamento

Este é o fluxo completo, do checkout à confirmação:

```
┌─────────────────────────────────────────────────────┐
│ 1. CHECKOUT                                          │
│    - Calcular total em TON (via cotação da API)      │
│    - Gerar comment_key único: "ORD-{id:05d}"         │
│    - Salvar Order no banco com status=PENDING        │
│    - expires_at = now + 900 (15 minutos)             │
└─────────────────────┬───────────────────────────────┘
                      │
                      ▼
┌─────────────────────────────────────────────────────┐
│ 2. PÁGINA DE PAGAMENTO (exibir ao usuário)           │
│    - Endereço da loja: EQ...                         │
│    - Valor: 1.35 TON                                 │
│    - Comentário obrigatório: ORD-00042               │
│    - QR code com deeplink Tonkeeper                  │
│    - Timer de 15 minutos                             │
└─────────────────────┬───────────────────────────────┘
                      │
                      ▼
┌─────────────────────────────────────────────────────┐
│ 3. POLLING (frontend chama a cada 10 segundos)       │
│    GET /api/order/42/status                          │
│    → $ton->transactions()->findByComment(...)        │
│    → Se encontrar e valor >= 99%: marcar PAID        │
│    → Se expirou sem pagamento: marcar EXPIRED        │
└─────────────────────┬───────────────────────────────┘
                      │
                      ▼
┌─────────────────────────────────────────────────────┐
│ 4. CONFIRMAÇÃO                                       │
│    - Executar ação de negócio (entregar ebook, etc.) │
│    - Redirecionar usuário para sucesso               │
│    - Salvar tx_hash para auditoria                   │
└─────────────────────────────────────────────────────┘
```

### Gerar o comment_key

```php
// Sempre zero-padded para evitar colisões curtas
$commentKey = sprintf('ORD-%05d', $orderId); // "ORD-00042"
```

### Calcular o valor em TON

O SDK não inclui cotação de preço (TON/USD varia a todo momento).
Use a API da CoinGecko ou similar:

```php
function getTonPriceUsd(): float
{
    // Cache por 5 minutos
    if (isset($_SESSION['ton_price_cache'])
        && $_SESSION['ton_price_time'] > time() - 300) {
        return $_SESSION['ton_price_cache'];
    }

    $data  = json_decode(file_get_contents(
        'https://api.coingecko.com/api/v3/simple/price?ids=the-open-network&vs_currencies=usd'
    ), true);
    $price = (float) ($data['the-open-network']['usd'] ?? 0);

    $_SESSION['ton_price_cache'] = $price;
    $_SESSION['ton_price_time']  = time();

    return $price;
}

function usdToTon(float $usd): float
{
    $tonPrice = getTonPriceUsd();
    if ($tonPrice <= 0) throw new \RuntimeException('Cotação TON indisponível');
    return round($usd / $tonPrice, 4);
}

// Exemplo: produto de $9.90
$totalTon     = usdToTon(9.90);         // ex: 2.15 TON
$totalNanoTon = (int)($totalTon * 1e9); // 2150000000
```

---

## 11. Erros e tratamento de exceções

O SDK lança exceções específicas — capturar cada uma separadamente:

```php
use Ton\Exception\TonException;        // base — todos os erros do SDK
use Ton\Exception\TransportException;  // erros de rede/HTTP/API
use Ton\Exception\CryptoException;     // erros de criptografia
use Ton\Exception\WalletException;     // carteira bloqueada, mnemônico inválido
use Ton\Exception\ContractException;   // erros de contrato

try {
    $result = $ton->wallet()->transfer(...);
} catch (WalletException $e) {
    // Mnemônico inválido, wallet não desbloqueada, etc.
    log_error('Wallet error: ' . $e->getMessage());
    return ['error' => 'Configuração de carteira inválida'];

} catch (TransportException $e) {
    // TonCenter indisponível, API key inválida, timeout, etc.
    log_error('Transport error: ' . $e->getMessage());
    return ['error' => 'Blockchain temporariamente indisponível'];

} catch (TonException $e) {
    // Qualquer outro erro do SDK
    log_error('TON error: ' . $e->getMessage());
    return ['error' => 'Erro interno'];
}
```

**Códigos HTTP mais comuns da `TransportException`:**

| HTTP | Causa | Solução |
|------|-------|---------|
| 401 | API key inválida | Verificar `TONCENTER_API_KEY_*` |
| 429 | Rate limit excedido (>1 req/s free) | Implementar retry com backoff |
| 500 | Erro interno do TonCenter | Tentar novamente; o serviço é confiável |

---

## 12. Testnet vs Mainnet — como alternar

O SDK é configurado por `Network::TESTNET` ou `Network::MAINNET`.
**Nunca misture credenciais** — a API key testnet não funciona na mainnet e vice-versa.

```php
use Ton\Config\Network;

// Testnet (desenvolvimento)
$config = new TonConfig(
    apiKey:  $_ENV['TONCENTER_API_KEY_TESTNET'],
    network: Network::TESTNET,
);

// Mainnet (produção)
$config = new TonConfig(
    apiKey:  $_ENV['TONCENTER_API_KEY_MAINNET'],
    network: Network::MAINNET,
);

// Via .env (recomendado — troca de ambiente sem alterar código)
// TON_NETWORK=testnet  →  Network::TESTNET
// TON_NETWORK=mainnet  →  Network::MAINNET
$config = TonConfig::fromEnv();
```

**Diferenças práticas entre redes:**

| | Testnet | Mainnet |
|--|---------|---------|
| TON tem valor real | Não | **Sim** |
| API key | `@tontestnetapibot` | `@toncenterbot` |
| Endpoint | `testnet.toncenter.com` | `toncenter.com` |
| Explorer | `testnet.tonscan.org` | `tonscan.org` |
| Faucet (TON grátis) | `@testgiver_ton_bot` | Não existe |

---

## 13. Checklist antes de ir para produção

```
□ Extensão sodium habilitada no servidor de produção
  php -m | grep sodium

□ API key mainnet obtida em @toncenterbot
  (diferente da testnet — não reutilizar)

□ TON_NETWORK=mainnet no .env de produção

□ Endereço mainnet da loja configurado (diferente do testnet)
  O mesmo endereço EQ... do Tonkeeper na mainnet

□ Mnemônico mainnet no .env com permissão 600
  chmod 600 .env

□ .env fora do controle de versão
  echo ".env" >> .gitignore

□ APP_DEBUG=false  (nunca expor stack traces em produção)

□ Testar php bin/test-sdk.php na mainnet
  Deve mostrar saldo da carteira sem erro

□ Fazer uma compra real de teste com valor mínimo
  Ex: ebook de $0.50 equivalente em TON

□ Pagamento detectado em menos de 60 segundos

□ Logs de erro configurados (não usar echo em produção)
  error_log() ou biblioteca como Monolog

□ Saldo mínimo na carteira da loja: 0.1 TON
  Para cobrir eventuais taxas de transação futuras
```

---

## Referência rápida

```php
// Instanciar
$ton = new TonClient('API_KEY');

// Validar endereço
TonAddress::parse('EQ...'); // lança TonException se inválido

// Saldo
$ton->accounts()->getBalance('EQ...');      // nanoTON (string)
$ton->accounts()->getBalanceTon('EQ...');   // TON (float)
$ton->accounts()->getAccount('EQ...');      // Account VO completo
$ton->accounts()->isActive('EQ...');        // bool

// Transações
$ton->transactions()->getIncoming('EQ...', limit: 20); // IncomingTransaction[]
$ton->transactions()->findByComment('EQ...', 'ORD-42'); // ?IncomingTransaction
$ton->transactions()->explorerUrl('hash');               // string URL

// Wallet (requer mnemônico)
$ton->wallet()->unlock('24 palavras...');
$ton->wallet()->transfer('EQ...', '1.5', 'memo');
$ton->wallet()->getAddress();           // "0:hex64"
$ton->wallet()->getAddressBounceable(); // "kQ..." testnet ou "EQ..." mainnet
$ton->wallet()->lock();                 // zera chave da memória

// Chain
$ton->chain()->getSeqno('EQ...');
$ton->chain()->getLastBlockSeqno();
$ton->chain()->getMasterchainInfo();
```

# TonBooks v2 — Loja de Ebooks com Pagamento TON

> **Aplicação de teste real para o SDK `faustinopsy/ton-php`**
> Monólito PHP/Slim 4 + Vite. Conta de usuário via endereço TON,
> carrinho multi-produto, painel administrativo, entrega por e-mail.

---

## Índice

1. [Visão geral](#1-visão-geral)
2. [Fluxo completo — do carrinho ao download](#2-fluxo-completo--do-carrinho-ao-download)
3. [O que o SDK é exercitado em cada etapa](#3-o-que-o-sdk-é-exercitado-em-cada-etapa)
4. [Stack e dependências](#4-stack-e-dependências)
5. [Monólito Slim + Vite — como funciona](#5-monólito-slim--vite--como-funciona)
6. [Estrutura de diretórios completa](#6-estrutura-de-diretórios-completa)
7. [Configuração de ambiente — dia 0](#7-configuração-de-ambiente--dia-0)
8. [Banco de dados — schema completo](#8-banco-de-dados--schema-completo)
9. [Conta de usuário via endereço TON](#9-conta-de-usuário-via-endereço-ton)
10. [Carrinho multi-produto](#10-carrinho-multi-produto)
11. [Detecção de pagamento — polling](#11-detecção-de-pagamento--polling)
12. [Entrega e biblioteca de ebooks](#12-entrega-e-biblioteca-de-ebooks)
13. [Painel administrativo](#13-painel-administrativo)
14. [Implementação — arquivo por arquivo](#14-implementação--arquivo-por-arquivo)
15. [Segurança](#15-segurança)
16. [Ordem de implementação para IA agêntica](#16-ordem-de-implementação-para-ia-agêntica)
17. [Roteiro de testes manuais](#17-roteiro-de-testes-manuais)
18. [Variáveis de ambiente](#18-variáveis-de-ambiente)

---

## 1. Visão geral

**TonBooks** é uma loja de ebooks que aceita pagamento exclusivamente em TON.
O usuário se identifica com o endereço da própria carteira TON — sem senha, sem
formulário de cadastro. Após comprar, os ebooks ficam disponíveis na biblioteca
pessoal do usuário para sempre, acessíveis a qualquer momento pelo endereço TON.

### Escopo da v2

```
✅ Vitrine com N ebooks                  ✅ Conta de usuário via endereço TON
✅ Carrinho multi-produto                ✅ Biblioteca pessoal (ebooks comprados)
✅ Pagamento único em TON                ✅ Painel administrativo
✅ Polling de detecção de pagamento      ✅ Reenvio de e-mail pelo admin
✅ Entrega por e-mail                    ✅ Histórico de pedidos por usuário
✅ Download com token (48h, 3 usos)      ✅ Saldo da carteira da loja no painel
```

---

## 2. Fluxo completo — do carrinho ao download

```
1. IDENTIFICAÇÃO
   Usuário informa o endereço TON (EQ...) na vitrine
   → Sistema cria ou recupera a conta
   → Sessão PHP iniciada com o wallet_address como identificador

2. VITRINE + CARRINHO
   Usuário navega pelos ebooks
   → Clica "Adicionar ao carrinho"
   → Ebooks já comprados mostram "Já na sua biblioteca" (não podem ser re-adicionados)
   → Carrinho fica em sessão PHP

3. CHECKOUT
   Usuário revisa o carrinho e clica "Finalizar compra"
   → Informa o e-mail para entrega
   → Sistema cria um Order com múltiplos OrderItems
   → Calcula total em TON (cotação em tempo real via SDK)
   → Gera comment_key único: "ORD-00042"

4. PAGAMENTO
   Página de pagamento exibe:
   → Endereço da loja
   → Total em TON
   → Comentário obrigatório: "ORD-00042"
   → QR code com deeplink do Tonkeeper
   → Timer de 15 minutos
   Usuário abre Tonkeeper → envia TON com o comentário

5. DETECÇÃO (polling)
   Frontend faz GET /api/order/{id}/status a cada 10s
   Backend consulta SDK → getIncomingTransactions()
   → Encontra tx com comentário "ORD-00042" e valor ≥ total * 0.99
   → Pedido marcado como PAID

6. ENTREGA
   → Tokens de download gerados para cada ebook do pedido
   → E-mail enviado com todos os links de download
   → Ebooks adicionados à biblioteca pessoal do usuário
   → Frontend redireciona para biblioteca

7. BIBLIOTECA
   Usuário acessa /minha-biblioteca a qualquer momento
   → Informa o endereço TON
   → Vê todos os ebooks comprados
   → Pode regenerar link de download (limite: 3 regenerações por ebook)
```

---

## 3. O que o SDK é exercitado em cada etapa

| Etapa | Método do SDK | O que valida |
|-------|--------------|-------------|
| Cotação no checkout | `chain()->getTonPrice()` | Integração com API de preço |
| Verificar endereço do usuário | `accounts()->get($address)` | Parse de endereço TON |
| Saldo da loja (admin) | `accounts()->getBalance($addr)` | Leitura de conta |
| Detectar pagamento | `transactions()->getIncoming(...)` | Leitura de transações |
| Verificar comentário da TX | `$tx->comment` | Parsing de memo |
| Verificar valor da TX | `$tx->amount` | Conversão nanoTON→TON |
| Link no explorer | `chain()->explorerUrl($hash)` | Geração de URL |

---

## 4. Stack e dependências

| Camada | Tecnologia | Justificativa |
|--------|-----------|--------------|
| Backend | PHP 8.2, Slim 4, PHP-DI 7 | Familiaridade + SOLID |
| SDK | `faustinopsy/ton-php` | O que estamos testando |
| Banco | SQLite → MySQL | SQLite = zero config em dev |
| Sessão | PHP sessions nativas | Sem lib extra, suficiente |
| E-mail | PHPMailer 6 | Maduro, suporte SMTP |
| QR Code | `endroid/qr-code` | Gera QR do deeplink Tonkeeper |
| Frontend | Vanilla JS + Vite 5 | SOLID, sem framework |
| CSS | Vanilla CSS + BEM | Simples, performático |

### Dependências Composer

```json
{
    "require": {
        "php": ">=8.2",
        "slim/slim": "^4.13",
        "slim/psr7": "^1.6",
        "php-di/php-di": "^7.0",
        "faustinopsy/ton-php": "*@dev",
        "phpmailer/phpmailer": "^6.9",
        "endroid/qr-code": "^5.0",
        "vlucas/phpdotenv": "^5.6",
        "monolog/monolog": "^3.5"
    }
}
```

---

## 5. Monólito Slim + Vite — como funciona

### Conceito

O Slim serve tanto a API JSON quanto as páginas HTML. O Vite compila o JS/CSS
e coloca em `public/assets/`. As páginas HTML são retornadas pelo Slim com os
assets do Vite incluídos via tag `<script>` e `<link>`.

```
Requisição do browser
  ├── GET /           → Slim retorna vitrine.html (com assets do Vite)
  ├── GET /carrinho   → Slim retorna carrinho.html
  ├── GET /pagar/{id} → Slim retorna pagamento.html
  ├── GET /biblioteca → Slim retorna biblioteca.html
  ├── GET /admin      → Slim retorna admin.html
  └── POST /api/*     → Slim retorna JSON (API para o JS)
```

### Configuração Vite

```javascript
// vite.config.js
export default {
    root: 'frontend',
    build: {
        outDir: '../public/assets',
        emptyOutDir: true,
        rollupOptions: {
            input: {
                store:    'frontend/src/pages/store.js',
                cart:     'frontend/src/pages/cart.js',
                payment:  'frontend/src/pages/payment.js',
                library:  'frontend/src/pages/library.js',
                admin:    'frontend/src/pages/admin.js',
            }
        }
    }
}
```

### Helper de assets no Slim

```php
// src/View/AssetHelper.php
// Em dev: aponta para http://localhost:5173 (Vite HMR)
// Em prod: aponta para /assets/ (build do Vite)

function asset(string $file): string {
    if ($_ENV['APP_ENV'] === 'development') {
        return "http://localhost:5173/src/{$file}";
    }
    return "/assets/{$file}";
}
```

### Template base

```php
// src/View/layout.php
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'TonBooks' ?></title>
    <link rel="stylesheet" href="<?= asset('styles/app.css') ?>">
</head>
<body>
    <?php include 'partials/header.php'; ?>
    <main id="app">
        <?php include $template; ?>
    </main>
    <script type="module" src="<?= asset("pages/{$page}.js") ?>"></script>
</body>
</html>
```

---

## 6. Estrutura de diretórios completa

Organização MVC clássica — familiar para qualquer desenvolvedor PHP:

```
TonBooks/
│
├── README.md
├── composer.json
├── .env.example
├── .gitignore
│
├── public/                                ← document root (Apache/Nginx aponta aqui)
│   ├── index.php                          ← front controller: inicia Slim e despacha
│   ├── .htaccess                          ← reescreve tudo para index.php
│   └── assets/                            ← gerado pelo Vite (não commitar)
│
├── app/
│   │
│   ├── Controllers/                       ← M V [C] — recebem request, chamam Model, renderizam View
│   │   ├── StoreController.php            ← vitrine de ebooks
│   │   ├── CartController.php             ← carrinho (add/remove/show)
│   │   ├── UserController.php             ← identificação via endereço TON
│   │   ├── OrderController.php            ← checkout → criar pedido
│   │   ├── PaymentController.php          ← página de pagamento + polling de status
│   │   ├── LibraryController.php          ← biblioteca pessoal do usuário
│   │   ├── DownloadController.php         ← serve o PDF via token
│   │   └── Admin/
│   │       ├── AdminAuthController.php    ← login/logout do painel admin
│   │       ├── DashboardController.php    ← painel principal (saldo SDK, stats)
│   │       ├── OrdersController.php       ← listar/reenviar pedidos
│   │       └── SettingsController.php     ← configurações da loja
│   │
│   ├── Models/                            ← [M] V C — dados, regras de negócio, acesso ao banco
│   │   ├── User.php                       ← entidade + repository (find, create, touch)
│   │   ├── Book.php                       ← entidade + leitura do catalog.json
│   │   ├── Cart.php                       ← carrinho em sessão (add/remove/total)
│   │   ├── CartItem.php                   ← item do carrinho (VO)
│   │   ├── Order.php                      ← entidade pedido + repository
│   │   ├── OrderItem.php                  ← item de pedido (VO)
│   │   ├── OrderStatus.php                ← enum: PENDING | PAID | DELIVERED | EXPIRED
│   │   ├── DownloadToken.php              ← entidade token + repository
│   │   └── UserLibrary.php                ← ebooks desbloqueados do usuário + repository
│   │
│   ├── Views/                             ← M V C — templates PHP puros
│   │   ├── layout.php                     ← template base (head, nav, footer)
│   │   ├── partials/
│   │   │   ├── header.php                 ← barra com input de carteira TON
│   │   │   └── nav.php
│   │   ├── store/
│   │   │   └── index.php                  ← vitrine de ebooks
│   │   ├── cart/
│   │   │   └── index.php                  ← carrinho
│   │   ├── payment/
│   │   │   └── index.php                  ← página de pagamento + QR code
│   │   ├── library/
│   │   │   └── index.php                  ← biblioteca pessoal
│   │   └── admin/
│   │       ├── login.php
│   │       ├── dashboard.php
│   │       ├── orders.php
│   │       └── settings.php
│   │
│   ├── Services/                          ← lógica de negócio que não é Model nem Controller
│   │   ├── CartService.php                ← add/remove/clear itens na sessão
│   │   ├── CheckoutService.php            ← converte carrinho em Order + calcula total TON
│   │   ├── PaymentService.php             ← detecta pagamento via SDK (polling)
│   │   ├── DeliveryService.php            ← gera tokens, atualiza biblioteca, envia e-mail
│   │   ├── DownloadService.php            ← valida token e serve PDF
│   │   └── TonService.php                 ← wrapper do SDK: saldo, transações, preço TON
│   │
│   ├── Middleware/                        ← interceptadores Slim (auth, rate limit, headers)
│   │   ├── AuthMiddleware.php             ← verifica sessão do usuário; injeta user_id
│   │   ├── AdminMiddleware.php            ← verifica cookie de sessão do admin
│   │   ├── RateLimitMiddleware.php        ← limita requisições por IP
│   │   └── SecurityHeadersMiddleware.php  ← X-Frame-Options, CSP, etc.
│   │
│   ├── Core/                              ← infraestrutura e bootstrap
│   │   ├── App.php                        ← cria e configura a instância Slim
│   │   ├── Container.php                  ← define bindings do PHP-DI
│   │   ├── Routes.php                     ← registra todas as rotas
│   │   ├── Database.php                   ← PDO singleton (SQLite/MySQL via .env)
│   │   ├── Session.php                    ← wrapper de $_SESSION (start, get, set)
│   │   ├── Renderer.php                   ← renderiza Views com dados (extract + include)
│   │   ├── AssetHelper.php                ← resolve caminho de asset (dev: Vite HMR / prod: /assets/)
│   │   └── Mailer.php                     ← adapter PHPMailer
│   │
│   └── Cron/
│       └── ProcessPendingOrders.php       ← verifica pedidos PENDING expirados/pagos
│
├── database/
│   ├── migrations/
│   │   └── 001_initial.sql               ← schema completo (7 tabelas)
│   └── tonbooks.sqlite                   ← arquivo SQLite (não commitar)
│
├── storage/
│   └── ebooks/                           ← PDFs privados (fora do public/)
│
├── frontend/                             ← fontes JS/CSS compilados pelo Vite
│   ├── package.json
│   ├── vite.config.js
│   └── src/
│       ├── pages/
│       │   ├── store.js
│       │   ├── cart.js
│       │   ├── payment.js
│       │   ├── library.js
│       │   └── admin.js
│       ├── components/
│       │   ├── BookCard.js
│       │   ├── CartWidget.js
│       │   ├── StatusPoller.js            ← polling GET /api/order/{id}/status
│       │   ├── PaymentTimer.js
│       │   ├── QrCode.js
│       │   └── WalletInput.js            ← input com validação de endereço TON
│       └── styles/
│           ├── tokens.css
│           ├── reset.css
│           ├── store.css
│           ├── cart.css
│           ├── payment.css
│           └── admin.css
│
├── bin/
│   ├── migrate.php                       ← roda as migrations SQL
│   ├── test-sdk.php                      ← smoke test da integração com SDK
│   └── test-domain.php                   ← instancia Models e verifica consistência
│
└── tests/
    ├── Unit/
    │   ├── Models/CartTest.php
    │   └── Services/PaymentServiceTest.php
    └── Integration/
        └── TonServiceTest.php            ← testa TonService contra testnet real
```

### Correspondência MVC → responsabilidades

| Camada | Pasta | Responsabilidade |
|--------|-------|-----------------|
| **Controller** | `app/Controllers/` | Recebe Request Slim → chama Service/Model → passa dados para View → retorna Response |
| **Model** | `app/Models/` | Entidade + acesso ao banco (PDO). Cada Model conhece sua própria tabela. |
| **View** | `app/Views/` | Template PHP puro. Recebe array de dados via `extract()`. Zero lógica de negócio. |
| **Service** | `app/Services/` | Lógica que envolve múltiplos Models ou dependências externas (SDK, e-mail). |
| **Core** | `app/Core/` | Bootstrap, configuração, utilitários transversais. |
| **Middleware** | `app/Middleware/` | Intercepta requisições antes/depois dos Controllers. |

### Fluxo de uma requisição GET /carrinho

```
public/index.php
  └── Core\App::create()
        └── Core\Routes::register()
              └── GET /carrinho → CartController::show()
                    ├── CartService::getItems()          ← Model/Session
                    ├── CartService::totalUsd()          ← Model
                    └── Core\Renderer::render('cart/index.php', $data)
                          └── app/Views/layout.php
                                └── app/Views/cart/index.php
```

### Namespace PHP

```
TonBooks\Controllers\StoreController
TonBooks\Models\Order
TonBooks\Services\PaymentService
TonBooks\Core\Database
TonBooks\Middleware\AuthMiddleware
```

---

## 7. Configuração de ambiente — dia 0

```bash
# 1. Instalar dependências
composer install
cd frontend && npm install && cd ..

# 2. Configurar variáveis
cp .env.example .env
# Editar .env com API key do TonCenter e endereço da loja

# 3. Criar banco
php bin/migrate.php

# 4. Adicionar PDFs em data/ebooks/

# 5. Rodar em desenvolvimento
php -S localhost:8080 -t public &
cd frontend && npm run dev
# Acessar: http://localhost:5173 (proxy para o PHP em :8080)
```

### Configuração do Vite como proxy (dev)

```javascript
// vite.config.js — seção server
server: {
    port: 5173,
    proxy: {
        '/api':      'http://localhost:8080',
        '/admin':    'http://localhost:8080',
        '/download': 'http://localhost:8080',
        '/biblioteca':'http://localhost:8080',
    }
}
```

---

## 8. Banco de dados — schema completo

```sql
-- 001_initial.sql

-- Usuários (identificados pelo endereço TON)
CREATE TABLE IF NOT EXISTS users (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    wallet_address TEXT        NOT NULL UNIQUE, -- "EQabc...48chars"
    email          TEXT,                        -- opcional, preenchido no primeiro pedido
    created_at     INTEGER     NOT NULL DEFAULT (unixepoch()),
    last_seen_at   INTEGER     NOT NULL DEFAULT (unixepoch())
);

-- Pedidos
CREATE TABLE IF NOT EXISTS orders (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id        INTEGER     NOT NULL REFERENCES users(id),
    total_ton      REAL        NOT NULL,
    total_usd      REAL        NOT NULL,
    status         TEXT        NOT NULL DEFAULT 'PENDING',
    comment_key    TEXT        NOT NULL UNIQUE,  -- "ORD-00042"
    tx_hash        TEXT,
    buyer_ip       TEXT,
    created_at     INTEGER     NOT NULL DEFAULT (unixepoch()),
    paid_at        INTEGER,
    expires_at     INTEGER     NOT NULL           -- created_at + 900s
);

-- Itens do pedido (carrinho no momento da compra)
CREATE TABLE IF NOT EXISTS order_items (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id       INTEGER     NOT NULL REFERENCES orders(id),
    book_id        TEXT        NOT NULL,
    price_ton      REAL        NOT NULL,  -- preço no momento da compra
    price_usd      REAL        NOT NULL
);

-- Biblioteca do usuário (ebooks desbloqueados)
CREATE TABLE IF NOT EXISTS user_library (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id        INTEGER     NOT NULL REFERENCES users(id),
    book_id        TEXT        NOT NULL,
    order_id       INTEGER     NOT NULL REFERENCES orders(id),
    unlocked_at    INTEGER     NOT NULL DEFAULT (unixepoch()),
    UNIQUE(user_id, book_id)  -- usuário não pode ter o mesmo livro duas vezes
);

-- Tokens de download
CREATE TABLE IF NOT EXISTS download_tokens (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id        INTEGER     NOT NULL REFERENCES users(id),
    order_id       INTEGER     NOT NULL REFERENCES orders(id),
    book_id        TEXT        NOT NULL,
    token          TEXT        NOT NULL UNIQUE,
    download_count INTEGER     NOT NULL DEFAULT 0,
    max_downloads  INTEGER     NOT NULL DEFAULT 3,
    created_at     INTEGER     NOT NULL DEFAULT (unixepoch()),
    expires_at     INTEGER     NOT NULL
);

-- Log de polling
CREATE TABLE IF NOT EXISTS payment_checks (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id       INTEGER     NOT NULL REFERENCES orders(id),
    checked_at     INTEGER     NOT NULL DEFAULT (unixepoch()),
    txs_found      INTEGER     NOT NULL DEFAULT 0,
    matched        INTEGER     NOT NULL DEFAULT 0
);

-- Sessões de admin
CREATE TABLE IF NOT EXISTS admin_sessions (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    token          TEXT        NOT NULL UNIQUE,
    created_at     INTEGER     NOT NULL DEFAULT (unixepoch()),
    expires_at     INTEGER     NOT NULL
);

-- Índices
CREATE INDEX IF NOT EXISTS idx_users_wallet     ON users(wallet_address);
CREATE INDEX IF NOT EXISTS idx_orders_user      ON orders(user_id);
CREATE INDEX IF NOT EXISTS idx_orders_status    ON orders(status);
CREATE INDEX IF NOT EXISTS idx_orders_comment   ON orders(comment_key);
CREATE INDEX IF NOT EXISTS idx_items_order      ON order_items(order_id);
CREATE INDEX IF NOT EXISTS idx_library_user     ON user_library(user_id);
CREATE INDEX IF NOT EXISTS idx_tokens_token     ON download_tokens(token);
CREATE INDEX IF NOT EXISTS idx_tokens_user_book ON download_tokens(user_id, book_id);
```

---

## 9. Conta de usuário via endereço TON

### Por que endereço TON como login

O endereço TON é único, público e imutável. Não precisa de senha porque o usuário
não tem acesso a dados de terceiros — só vê sua própria biblioteca. Se perder o
acesso, basta informar o mesmo endereço novamente.

### Validação do endereço

```php
// src/Domain/User/TonAddressValidator.php
// Um endereço TON válido:
// - Começa com EQ, UQ, Ef, Uf (diferentes encodings)
// - Tem exatamente 48 caracteres
// - É base64url válido
// - Tem checksum CRC16 válido (verificado pelo SDK)

final class TonAddressValidator
{
    public static function isValid(string $address): bool
    {
        if (!preg_match('/^[EUKk][Qf][A-Za-z0-9_\-]{46}$/', $address)) {
            return false;
        }
        try {
            // SDK valida o CRC e o workchain
            TonAddress::parse($address);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
```

### IdentifyUserUseCase

```php
// src/Application/UseCase/IdentifyUserUseCase.php

final class IdentifyUserUseCase
{
    public function __construct(
        private readonly UserRepository    $users,
        private readonly SessionInterface  $session,
    ) {}

    /**
     * Cria ou recupera usuário pelo endereço TON.
     * Inicia a sessão PHP com o wallet_address.
     */
    public function execute(string $walletAddress): User
    {
        if (!TonAddressValidator::isValid($walletAddress)) {
            throw new \InvalidArgumentException('Endereço TON inválido: ' . $walletAddress);
        }

        // Normalizar para o formato canônico (bounceable)
        $normalized = TonAddress::parse($walletAddress)->toBounceable();

        // Criar conta se não existir
        $user = $this->users->findByWallet($normalized)
            ?? $this->users->create($normalized);

        // Atualizar last_seen_at
        $this->users->touch($user->id);

        // Iniciar sessão
        $this->session->set('user_id',        $user->id);
        $this->session->set('wallet_address', $normalized);

        return $user;
    }
}
```

### Controller de identificação

```php
// POST /api/identify
// Body: { wallet_address: "EQabc..." }
// Inicia a sessão do usuário

public function identify(Request $req, Response $res): Response
{
    $body    = (array) $req->getParsedBody();
    $address = trim($body['wallet_address'] ?? '');

    $user = $this->identifyUser->execute($address);

    return $res->withJson([
        'user_id'        => $user->id,
        'wallet_address' => $user->walletAddress,
        'has_purchases'  => $user->hasPurchases,
    ]);
}
```

### WalletInput — componente frontend

```javascript
// frontend/src/components/WalletInput.js
// Input com validação de endereço TON em tempo real

export class WalletInput {
    #element;
    #onValid;

    constructor(selector, { onValid }) {
        this.#element = document.querySelector(selector);
        this.#onValid = onValid;
        this.#attachEvents();
    }

    #attachEvents() {
        this.#element.addEventListener('input', () => this.#validate());
        this.#element.addEventListener('paste', () =>
            setTimeout(() => this.#validate(), 0)
        );
    }

    #validate() {
        const value = this.#element.value.trim();
        const valid = /^[EUKk][Qf][A-Za-z0-9_\-]{46}$/.test(value);

        this.#element.classList.toggle('invalid', value.length > 0 && !valid);
        this.#element.classList.toggle('valid',   valid);

        if (valid) this.#onValid?.(value);
    }
}
```

---

## 10. Carrinho multi-produto

### Carrinho em sessão PHP

O carrinho é armazenado na sessão PHP — sem banco, sem JS localStorage.
Isso garante que o carrinho persiste entre páginas sem complexidade.

```php
// src/Domain/Cart/CartService.php — SRP: gerenciar carrinho em sessão

final class CartService
{
    public function __construct(
        private readonly SessionInterface $session,
        private readonly BookRepository   $books,
    ) {}

    public function add(string $bookId, int $userId): void
    {
        // Verificar se já comprou este livro
        if ($this->userAlreadyOwns($bookId, $userId)) {
            throw new AlreadyOwnedException($bookId);
        }

        $cart = $this->getCart();

        // Verificar se já está no carrinho
        if (isset($cart[$bookId])) return;

        $book = $this->books->findById($bookId)
            ?? throw new BookNotFoundException($bookId);

        $cart[$bookId] = [
            'book_id'   => $bookId,
            'title'     => $book->title,
            'price_usd' => $book->price_usd,
        ];

        $this->session->set('cart', $cart);
    }

    public function remove(string $bookId): void
    {
        $cart = $this->getCart();
        unset($cart[$bookId]);
        $this->session->set('cart', $cart);
    }

    public function clear(): void
    {
        $this->session->set('cart', []);
    }

    /** @return array{book_id: string, title: string, price_usd: float}[] */
    public function getCart(): array
    {
        return $this->session->get('cart', []);
    }

    public function isEmpty(): bool
    {
        return empty($this->getCart());
    }

    public function totalUsd(): float
    {
        return array_sum(array_column($this->getCart(), 'price_usd'));
    }

    private function userAlreadyOwns(string $bookId, int $userId): bool
    {
        // Verificar tabela user_library
        return false; // implementar com UserLibraryRepository
    }
}
```

### CartController

```php
// src/Infrastructure/Http/Controller/CartController.php

final class CartController
{
    public function __construct(
        private readonly CartService  $cart,
        private readonly Renderer     $view,
    ) {}

    // GET /carrinho
    public function show(Request $req, Response $res): Response
    {
        return $this->view->render($res, 'cart.php', [
            'title' => 'Carrinho — TonBooks',
            'page'  => 'cart',
            'items' => $this->cart->getCart(),
            'total' => $this->cart->totalUsd(),
        ]);
    }

    // POST /api/cart/add
    public function add(Request $req, Response $res): Response
    {
        $body   = (array) $req->getParsedBody();
        $bookId = $body['book_id'] ?? '';
        $userId = $req->getAttribute('user_id'); // injetado pelo AuthMiddleware

        $this->cart->add($bookId, $userId);

        return $res->withJson(['count' => count($this->cart->getCart())]);
    }

    // DELETE /api/cart/{book_id}
    public function remove(Request $req, Response $res, array $args): Response
    {
        $this->cart->remove($args['book_id']);
        return $res->withJson(['count' => count($this->cart->getCart())]);
    }
}
```

---

## 11. Detecção de pagamento — polling

O polling é mantido pela sua simplicidade. Funciona assim:

```
Frontend                          Backend                        SDK/Blockchain
   |                                  |                               |
   |-- GET /api/order/{id}/status --> |                               |
   |                                  |-- getIncomingTransactions() ->|
   |                                  |<------ txs[] -------------------|
   |                                  |-- verifica comentário + valor   |
   |                                  |-- se match: marca PAID          |
   |<------- {status: "PAID"} --------|                               |
   |                                  |                               |
(redireciona para biblioteca)
```

### CheckPaymentUseCase

```php
// src/Application/UseCase/CheckPaymentUseCase.php

final class CheckPaymentUseCase
{
    private const AMOUNT_TOLERANCE = 0.99; // aceita até 1% a menos

    public function __construct(
        private readonly OrderRepository           $orders,
        private readonly BlockchainReaderInterface $blockchain,
        private readonly DeliverOrderUseCase       $deliver,
    ) {}

    public function execute(Order $order): bool
    {
        if ($order->status !== OrderStatus::PENDING) {
            return $order->status === OrderStatus::PAID
                || $order->status === OrderStatus::DELIVERED;
        }

        if ($order->isExpired()) {
            $this->orders->updateStatus($order->id, OrderStatus::EXPIRED);
            return false;
        }

        // Buscar transações recebidas desde antes da criação do pedido
        $txs = $this->blockchain->getIncomingTransactions(
            address: $_ENV['TON_STORE_ADDRESS'],
            since:   $order->createdAt - 60,
            limit:   50,
        );

        foreach ($txs as $tx) {
            if ($this->matches($tx, $order)) {
                $this->orders->markAsPaid($order->id, $tx->hash);
                $this->deliver->execute($order->id, $tx->hash);
                return true;
            }
        }

        return false;
    }

    private function matches(IncomingTransaction $tx, Order $order): bool
    {
        return strtolower(trim($tx->comment)) === strtolower($order->commentKey)
            && $tx->amount >= ($order->totalTon * self::AMOUNT_TOLERANCE);
    }
}
```

### StatusPoller — frontend

```javascript
// frontend/src/components/StatusPoller.js
// SRP: apenas fazer polling e disparar callbacks

export class StatusPoller {
    #orderId;
    #interval;
    #callbacks;
    #timer = null;
    #attempts = 0;
    #maxAttempts; // 15 min ÷ 10s = 90

    constructor({ orderId, interval = 10_000, onPaid, onExpired, onCheck }) {
        this.#orderId     = orderId;
        this.#interval    = interval;
        this.#maxAttempts = Math.ceil((15 * 60 * 1000) / interval);
        this.#callbacks   = { onPaid, onExpired, onCheck };
    }

    start() {
        this.#check(); // imediato
        this.#timer = setInterval(() => this.#check(), this.#interval);
    }

    stop() {
        if (this.#timer) clearInterval(this.#timer);
    }

    async #check() {
        this.#attempts++;
        this.#callbacks.onCheck?.(this.#attempts);

        if (this.#attempts > this.#maxAttempts) {
            this.stop();
            this.#callbacks.onExpired?.();
            return;
        }

        try {
            const res  = await fetch(`/api/order/${this.#orderId}/status`);
            const data = await res.json();

            if (data.is_final) {
                this.stop();
                if (data.status === 'PAID' || data.status === 'DELIVERED') {
                    this.#callbacks.onPaid?.(data);
                } else {
                    this.#callbacks.onExpired?.();
                }
            }
        } catch {
            // Continua tentando em caso de erro de rede
        }
    }
}
```

---

## 12. Entrega e biblioteca de ebooks

### DeliverOrderUseCase — múltiplos ebooks

```php
// src/Application/UseCase/DeliverOrderUseCase.php

final class DeliverOrderUseCase
{
    public function __construct(
        private readonly OrderRepository         $orders,
        private readonly DownloadTokenRepository $tokens,
        private readonly UserLibraryRepository   $library,
        private readonly MailerInterface         $mailer,
        private readonly BookRepository          $books,
    ) {}

    public function execute(int $orderId, string $txHash): void
    {
        $order = $this->orders->findById($orderId);
        if (!$order || $order->status === OrderStatus::DELIVERED) return;

        $downloadLinks = [];

        // Processar cada item do pedido
        foreach ($order->items as $item) {
            $book = $this->books->findById($item->bookId);

            // Adicionar à biblioteca do usuário
            $this->library->add($order->userId, $item->bookId, $orderId);

            // Gerar token de download
            $token = $this->tokens->create(
                userId:   $order->userId,
                orderId:  $orderId,
                bookId:   $item->bookId,
                expiresAt: time() + (48 * 3600),
            );

            $downloadLinks[] = [
                'title' => $book->title,
                'url'   => $_ENV['APP_URL'] . '/download/' . $token->token,
            ];
        }

        // Enviar e-mail com todos os links
        $this->mailer->sendOrderDelivery(
            to:            $order->userEmail,
            links:         $downloadLinks,
            txHash:        $txHash,
            explorerUrl:   'https://testnet.tonscan.org/tx/' . $txHash,
        );

        $this->orders->updateStatus($orderId, OrderStatus::DELIVERED);
    }
}
```

### GetUserLibraryUseCase

```php
// src/Application/UseCase/GetUserLibraryUseCase.php

final class GetUserLibraryUseCase
{
    public function __construct(
        private readonly UserLibraryRepository   $library,
        private readonly DownloadTokenRepository $tokens,
        private readonly BookRepository          $books,
    ) {}

    /**
     * @return array{book: Book, can_download: bool, token: ?string}[]
     */
    public function execute(int $userId): array
    {
        $entries = $this->library->findByUser($userId);
        $result  = [];

        foreach ($entries as $entry) {
            $book  = $this->books->findById($entry->bookId);
            $token = $this->tokens->findActiveForUserBook($userId, $entry->bookId);

            // Se o token expirou ou atingiu o limite, pode gerar um novo
            $canGenerate = ($token === null)
                || ($token->isExpired())
                || ($token->downloadCount >= $token->maxDownloads);

            $result[] = [
                'book'         => $book,
                'can_download' => !$canGenerate || $token !== null,
                'token'        => $token?->token,
                'expires_at'   => $token?->expiresAt,
                'can_generate' => $canGenerate,
            ];
        }

        return $result;
    }
}
```

---

## 13. Painel administrativo

### Acesso

O admin faz login com uma senha definida no `.env`. A sessão do admin é
separada da sessão do usuário — duas sessões independentes.

```php
// POST /admin/login
// Body: { password: "..." }

public function login(Request $req, Response $res): Response
{
    $body     = (array) $req->getParsedBody();
    $password = $body['password'] ?? '';

    if (!hash_equals($_ENV['ADMIN_PASSWORD_HASH'], password_hash($password, PASSWORD_BCRYPT))) {
        return $res->withStatus(401)->withJson(['error' => 'Senha incorreta']);
    }

    // Gerar token de sessão admin
    $token = bin2hex(random_bytes(32));
    // Salvar em admin_sessions (banco)

    // Cookie HttpOnly + SameSite=Strict
    $res = $res->withHeader('Set-Cookie',
        "admin_token={$token}; HttpOnly; SameSite=Strict; Path=/admin; Max-Age=28800"
    );

    return $res->withJson(['ok' => true]);
}
```

### DashboardController — dados do painel

```php
// src/Infrastructure/Http/Controller/Admin/DashboardController.php

final class DashboardController
{
    public function __construct(
        private readonly OrderRepository           $orders,
        private readonly UserRepository            $users,
        private readonly BlockchainReaderInterface $blockchain,
        private readonly Renderer                  $view,
    ) {}

    // GET /admin
    public function index(Request $req, Response $res): Response
    {
        // Dados para o painel
        $stats = [
            // Totais
            'total_orders'    => $this->orders->countByStatus(OrderStatus::PAID),
            'total_users'     => $this->users->count(),
            'revenue_ton'     => $this->orders->sumRevenueInTon(),
            'revenue_usd'     => $this->orders->sumRevenueInUsd(),

            // Saldo atual da loja (chama o SDK)
            'wallet_balance'  => $this->blockchain->getBalance($_ENV['TON_STORE_ADDRESS']),
            'wallet_address'  => $_ENV['TON_STORE_ADDRESS'],

            // Pedidos recentes
            'recent_orders'   => $this->orders->findRecent(10),

            // Pedidos pendentes (em aberto)
            'pending_orders'  => $this->orders->findByStatus(OrderStatus::PENDING),
        ];

        return $this->view->render($res, 'admin/dashboard.php', [
            'title' => 'Painel — TonBooks Admin',
            'page'  => 'admin',
            'stats' => $stats,
        ]);
    }
}
```

### OrdersController (admin)

```php
// src/Infrastructure/Http/Controller/Admin/OrdersController.php

final class OrdersController
{
    public function __construct(
        private readonly OrderRepository    $orders,
        private readonly DeliverOrderUseCase $deliver,
        private readonly Renderer           $view,
    ) {}

    // GET /admin/orders
    public function list(Request $req, Response $res): Response
    {
        $params = $req->getQueryParams();
        $status = $params['status'] ?? null;
        $page   = (int) ($params['page'] ?? 1);

        return $this->view->render($res, 'admin/orders.php', [
            'orders'      => $this->orders->findPaginated($status, $page, 20),
            'total'       => $this->orders->countByStatus($status),
            'current_page'=> $page,
            'title'       => 'Pedidos — TonBooks Admin',
            'page'        => 'admin',
        ]);
    }

    // POST /admin/orders/{id}/resend
    // Reenviar e-mail de entrega para o comprador
    public function resend(Request $req, Response $res, array $args): Response
    {
        $order = $this->orders->findById((int) $args['id']);

        if (!$order || $order->status !== OrderStatus::DELIVERED) {
            return $res->withStatus(400)->withJson(['error' => 'Pedido inválido para reenvio']);
        }

        $this->deliver->execute($order->id, $order->txHash);

        return $res->withJson(['ok' => true, 'message' => 'E-mail reenviado']);
    }
}
```

### Rotas do admin

```php
// Grupo de rotas do admin — todas protegidas por AdminMiddleware
$app->group('/admin', function (RouteCollectorProxy $group) {
    $group->get('',               [DashboardController::class, 'index']);
    $group->get('/orders',        [OrdersController::class, 'list']);
    $group->post('/orders/{id}/resend', [OrdersController::class, 'resend']);
    $group->get('/settings',      [SettingsController::class, 'index']);
    $group->post('/login',        [AdminAuthController::class, 'login']);
    $group->post('/logout',       [AdminAuthController::class, 'logout']);
})->add(AdminMiddleware::class);
```

---

## 14. Implementação — arquivo por arquivo

### `src/Bootstrap/Routes.php`

```php
<?php
declare(strict_types=1);

namespace TonBooks\Bootstrap;

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

final class Routes
{
    public static function register(App $app): void
    {
        // ── Páginas HTML (server-side) ──────────────────────────────
        $app->get('/',             [StoreController::class, 'index']);
        $app->get('/carrinho',     [CartController::class, 'show']);
        $app->get('/pagar/{id}',   [PaymentController::class, 'show']);
        $app->get('/biblioteca',   [LibraryController::class, 'show']);
        $app->get('/download/{t}', [DownloadController::class, 'serve']);

        // ── API JSON ────────────────────────────────────────────────
        $app->post('/api/identify',           [UserController::class, 'identify']);
        $app->post('/api/cart/add',           [CartController::class, 'add']);
        $app->delete('/api/cart/{book_id}',   [CartController::class, 'remove']);
        $app->post('/api/checkout',           [OrderController::class, 'checkout']);
        $app->get('/api/order/{id}/status',   [PaymentController::class, 'status']);
        $app->post('/api/library/regenerate', [LibraryController::class, 'regenerateToken']);

        // ── Admin ───────────────────────────────────────────────────
        $app->post('/admin/login',  [AdminAuthController::class, 'login']);
        $app->post('/admin/logout', [AdminAuthController::class, 'logout']);

        $app->group('/admin', function (RouteCollectorProxy $group) {
            $group->get('',                      [DashboardController::class, 'index']);
            $group->get('/orders',               [OrdersController::class, 'list']);
            $group->post('/orders/{id}/resend',  [OrdersController::class, 'resend']);
            $group->get('/settings',             [SettingsController::class, 'index']);
        })->add(AdminMiddleware::class);
    }
}
```

### `src/Application/Port/SessionInterface.php`

```php
<?php
declare(strict_types=1);

namespace TonBooks\Application\Port;

interface SessionInterface
{
    public function get(string $key, mixed $default = null): mixed;
    public function set(string $key, mixed $value): void;
    public function remove(string $key): void;
    public function destroy(): void;
    public function has(string $key): bool;
}
```

### `src/Infrastructure/Session/PhpSession.php`

```php
<?php
declare(strict_types=1);

namespace TonBooks\Infrastructure\Session;

use TonBooks\Application\Port\SessionInterface;

final class PhpSession implements SessionInterface
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => isset($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function destroy(): void
    {
        session_destroy();
    }

    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }
}
```

### `src/Infrastructure/Http/Middleware/AuthMiddleware.php`

```php
<?php
declare(strict_types=1);

namespace TonBooks\Infrastructure\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TonBooks\Application\Port\SessionInterface;

/**
 * Verifica se o usuário está identificado (tem sessão ativa).
 * Se não, redireciona para a vitrine com mensagem.
 * Injeta user_id como atributo da request.
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly SessionInterface $session,
    ) {}

    public function process(
        ServerRequestInterface  $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $userId = $this->session->get('user_id');

        if (!$userId) {
            // Redirecionar para vitrine se for página HTML
            // Retornar 401 se for chamada de API
            if (str_starts_with($request->getUri()->getPath(), '/api/')) {
                $response = new \Slim\Psr7\Response();
                return $response->withStatus(401)->withJson(['error' => 'Não identificado']);
            }

            $response = new \Slim\Psr7\Response();
            return $response->withStatus(302)->withHeader('Location', '/?login=required');
        }

        // Injetar user_id na request para os controllers
        return $handler->handle(
            $request->withAttribute('user_id', $userId)
                     ->withAttribute('wallet_address', $this->session->get('wallet_address'))
        );
    }
}
```

---

## 15. Segurança

### Conta de usuário

```
Endereço TON é público — não é segredo
Usuário só acessa sua própria biblioteca (verificado pelo user_id da sessão)
Sessão PHP com cookie HttpOnly + SameSite=Lax
Session regeneration após identificação (previne fixation)
```

### Painel admin

```
Senha nunca em plaintext no .env — usar hash bcrypt
ADMIN_PASSWORD_HASH=$(php -r "echo password_hash('sua_senha', PASSWORD_BCRYPT);")
Cookie do admin: HttpOnly + SameSite=Strict + Path=/admin
Sessão admin separada da sessão do usuário
Rate limiting em /admin/login: máximo 5 tentativas por IP por hora
```

### Tokens de download

```
bin2hex(random_bytes(32)) = 64 chars, 256 bits de entropia
Expiram em 48 horas
Máximo 3 downloads por token
Verificado: user_id da sessão deve corresponder ao user_id do token
```

### Validação de endereço TON

```
Validação sintática no frontend (regex)
Validação com CRC16 no backend via SDK antes de persistir
Normalização para formato canônico bounceable
```

---

## 16. Ordem de implementação para IA agêntica

```
PRÉ-REQUISITO: SDK faustinopsy/ton-php Fases 1–6 completas (TonClient disponível)
               ../sdk/src/TonClient.php deve existir antes de começar

FASE 1 — Bootstrap MVC
  1.1  composer.json               (path local "../sdk" + Slim 4 + PHP-DI + PHPMailer + QrCode)
  1.2  public/index.php            (front controller: require app/Core/App.php → run)
  1.3  public/.htaccess            (reescreve tudo para index.php)
  1.4  app/Core/App.php            (cria Slim, registra Container, Routes, Middleware)
  1.5  app/Core/Container.php      (bindings PHP-DI: Database, Session, Mailer, TonService)
  1.6  app/Core/Routes.php         (todas as rotas em um só lugar)
  1.7  app/Core/Renderer.php       (render($view, $data): extract + include layout.php)
  1.8  app/Core/AssetHelper.php    (dev: Vite HMR :5173 | prod: /assets/)
  1.9  app/Views/layout.php        (HTML base: head + partials/header + main + footer)
  1.10 app/Views/partials/header.php
  1.11 frontend/package.json + vite.config.js (proxy /api e /admin para :8080)
  1.12 .env.example
  → CHECKPOINT: php -S localhost:8080 -t public
    GET / → HTTP 200, HTML sem erro 500
    npm run dev funciona com proxy

FASE 2 — Banco de dados
  2.1  database/migrations/001_initial.sql   (7 tabelas — schema da Seção 8)
  2.2  bin/migrate.php                       (executa o SQL via PDO)
  2.3  app/Core/Database.php                 (PDO singleton, lê DB_PATH do .env)
  → CHECKPOINT: php bin/migrate.php
    sqlite3 database/tonbooks.sqlite ".tables" → 7 tabelas listadas

FASE 3 — Models (entidades + acesso ao banco)
  3.1  app/Models/User.php          (find, create, touch — tabela users)
  3.2  app/Models/Book.php          (carrega storage catalog.json, sem banco)
  3.3  app/Models/CartItem.php      (VO: book_id, title, price_usd)
  3.4  app/Models/Cart.php          (gerencia array de CartItem em $_SESSION)
  3.5  app/Models/OrderStatus.php   (enum: PENDING|PAID|DELIVERED|EXPIRED)
  3.6  app/Models/OrderItem.php     (VO: book_id, price_ton, price_usd)
  3.7  app/Models/Order.php         (find, create, markAsPaid, updateStatus — tabelas orders + order_items)
  3.8  app/Models/DownloadToken.php (create, findByToken, consume — tabela download_tokens)
  3.9  app/Models/UserLibrary.php   (add, findByUser, owns — tabela user_library)
  3.10 storage/catalog.json         (3 ebooks de exemplo com id, title, price_usd, file)
  → CHECKPOINT: php bin/test-domain.php
    instancia cada Model, nenhuma exception

FASE 4 — TonService (integração com SDK)
  4.1  app/Services/TonService.php  (wrapper do SDK: getBalance, getIncoming, explorerUrl, formatTon)
  4.2  bin/test-sdk.php             (instancia TonService, imprime saldo de endereço público)
  → CHECKPOINT: php bin/test-sdk.php
    imprime saldo em TON sem fatal error

FASE 5 — Conta de usuário
  5.1  app/Core/Session.php                (start, get, set, remove, destroy, has — wraps $_SESSION)
  5.2  app/Services/CartService.php        (add, remove, clear, getItems, totalUsd — usa Session + Cart)
  5.3  app/Middleware/AuthMiddleware.php   (verifica session user_id; injeta como atributo da request)
  5.4  app/Middleware/SecurityHeadersMiddleware.php
  5.5  app/Controllers/UserController.php  (POST /api/identify → cria/recupera User, inicia sessão)
  5.6  app/Views/partials/header.php       (input de endereço TON com feedback visual)
  5.7  frontend/src/components/WalletInput.js
  → CHECKPOINT: POST /api/identify com EQ... válido
    user criado no SQLite, user_id na sessão, resposta JSON 200

FASE 6 — Vitrine e carrinho
  6.1  app/Controllers/StoreController.php (GET / → lista Books, marca owned)
  6.2  app/Controllers/CartController.php  (GET /carrinho, POST /api/cart/add, DELETE /api/cart/{id})
  6.3  app/Views/store/index.php
  6.4  app/Views/cart/index.php
  6.5  frontend/src/pages/store.js
  6.6  frontend/src/components/BookCard.js
  6.7  frontend/src/pages/cart.js
  6.8  frontend/src/components/CartWidget.js
  → CHECKPOINT: adicionar livro → ver carrinho → remover
    Ebook já comprado mostra "Na sua biblioteca" (não pode adicionar)

FASE 7 — Checkout e pagamento
  7.1  app/Services/CheckoutService.php    (carrinho → Order, converte USD→TON via TonService)
  7.2  app/Services/PaymentService.php     (detecta TX por comentário + valor via TonService)
  7.3  app/Controllers/OrderController.php (POST /api/checkout → cria Order, retorna id+total+comment)
  7.4  app/Controllers/PaymentController.php
       (GET /pagar/{id} → view | GET /api/order/{id}/status → JSON)
  7.5  app/Views/payment/index.php         (exibe endereço, total, QR code, timer)
  7.6  frontend/src/pages/payment.js
  7.7  frontend/src/components/StatusPoller.js
  7.8  frontend/src/components/PaymentTimer.js
  7.9  frontend/src/components/QrCode.js
  → CHECKPOINT: checkout com carrinho de 2 ebooks
    GET /api/order/1/status → { status: "PENDING" }
    Página exibe total correto + comentário "ORD-00001"

FASE 8 — Entrega e biblioteca
  8.1  app/Core/Mailer.php                   (adapter PHPMailer, lê MAIL_* do .env)
  8.2  app/Services/DeliveryService.php      (gera tokens, salva UserLibrary, envia e-mail)
  8.3  app/Services/DownloadService.php      (valida token, decrementa contador, serve PDF)
  8.4  app/Controllers/LibraryController.php
       (GET /biblioteca | POST /api/library/regenerate)
  8.5  app/Controllers/DownloadController.php (GET /download/{token})
  8.6  app/Views/library/index.php
  8.7  frontend/src/pages/library.js
  → CHECKPOINT: pagar na testnet → status vira PAID automaticamente
    E-mail recebido com links → download serve o PDF
    /biblioteca mostra ebooks desbloqueados

FASE 9 — Painel administrativo
  9.1  app/Middleware/AdminMiddleware.php          (verifica cookie admin_token)
  9.2  app/Middleware/RateLimitMiddleware.php      (max 5 tentativas login/hora por IP)
  9.3  app/Controllers/Admin/AdminAuthController.php
  9.4  app/Controllers/Admin/DashboardController.php (stats + saldo via TonService)
  9.5  app/Controllers/Admin/OrdersController.php    (listar + reenviar e-mail)
  9.6  app/Controllers/Admin/SettingsController.php
  9.7  app/Views/admin/login.php
  9.8  app/Views/admin/dashboard.php
  9.9  app/Views/admin/orders.php
  9.10 frontend/src/pages/admin.js
  → CHECKPOINT: login admin → dashboard mostra saldo da carteira (via SDK)
    Reenvio de e-mail funciona em pedido DELIVERED

FASE 10 — Cron e testes
  10.1 app/Cron/ProcessPendingOrders.php   (verifica PENDING: expira ou detecta pagamento)
  10.2 tests/Unit/Models/CartTest.php
  10.3 tests/Unit/Services/PaymentServiceTest.php
  10.4 tests/Integration/TonServiceTest.php
  → CHECKPOINT: php app/Cron/ProcessPendingOrders.php sem fatal error
    phpunit tests/Unit → verde
```

---

## 17. Roteiro de testes manuais

### Teste 1 — Happy path completo

```
1. Acessar http://localhost:5173
2. Informar endereço TON testnet (campo no header)
3. Adicionar 2 ebooks ao carrinho
4. Ir para o carrinho → revisar → "Finalizar compra"
5. Informar e-mail
6. Página de pagamento: anotar valor e comentário
7. Tonkeeper (testnet): enviar TON com o comentário exato
8. Aguardar até 30s → status muda para PAID
9. Verificar e-mail: 2 links de download
10. Clicar em ambos os links: PDFs abrem
11. Acessar /biblioteca: ambos os ebooks aparecem
```

### Teste 2 — Persistência da biblioteca

```
1. Fechar o browser completamente
2. Abrir novamente e acessar a loja
3. Informar o MESMO endereço TON
4. Acessar /biblioteca
5. Ebooks comprados anteriormente devem aparecer
```

### Teste 3 — Painel admin

```
1. Acessar /admin
2. Fazer login com ADMIN_PASSWORD do .env
3. Verificar: saldo da carteira exibido (via SDK)
4. Verificar: pedidos pagos listados
5. Clicar em "Reenviar e-mail" em um pedido
6. Verificar recebimento do e-mail
```

### Teste 4 — Livro já comprado

```
1. Comprar um ebook
2. Tentar adicioná-lo ao carrinho novamente
3. Botão deve mostrar "Na sua biblioteca" (não pode adicionar)
```

---

## 18. Variáveis de ambiente

### `.env.example`

```env
# ── Aplicação ─────────────────────────────────────────────────────────
APP_NAME=TonBooks
APP_URL=http://localhost:8080
APP_ENV=development
APP_DEBUG=true

# ── TON / SDK ─────────────────────────────────────────────────────────
TON_NETWORK=testnet
TONCENTER_API_KEY_TESTNET=obtida_via_tontestnetapibot_no_telegram
TON_STORE_ADDRESS=EQ_seu_endereço_testnet_aqui

# Mnemônico da loja (necessário apenas se a loja FOR ENVIAR TON)
# Para receber: apenas o endereço acima basta
TON_STORE_MNEMONIC=palavra1 palavra2 ... palavra24

# ── Admin ─────────────────────────────────────────────────────────────
# Gerar com: php -r "echo password_hash('sua_senha', PASSWORD_BCRYPT);"
ADMIN_PASSWORD_HASH=$2y$12$xxx...hash_bcrypt_aqui

# ── E-mail ────────────────────────────────────────────────────────────
# Usar https://mailtrap.io em desenvolvimento
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=usuario_mailtrap
MAIL_PASSWORD=senha_mailtrap
MAIL_FROM=noreply@tonbooks.dev
MAIL_FROM_NAME=TonBooks

# ── Sessão ────────────────────────────────────────────────────────────
SESSION_NAME=tonbooks_session
SESSION_LIFETIME=86400

# ── Banco ─────────────────────────────────────────────────────────────
# SQLite (padrão — sem configuração adicional)
DB_PATH=data/tonbooks.sqlite

# Para MySQL em produção:
# DB_DRIVER=mysql
# DB_HOST=127.0.0.1
# DB_NAME=tonbooks
# DB_USER=tonbooks
# DB_PASS=senha_segura
```

---

## Prompt para IA agêntica

```
Você é um engenheiro sênior PHP especialista em Slim 4 e blockchain TON.

CONTEXTO
Leia o arquivo TONBOOKS-README.md completamente antes de qualquer ação.
Ele é a fonte de verdade absoluta do projeto.
O SDK faustinopsy/ton-php deve estar disponível em ../ton-php via path symlink.
Verifique se o arquivo ../ton-php/src/TonClient.php existe antes de começar.

MISSÃO
Implementar a aplicação TonBooks conforme a Seção 16 (ordem de implementação),
uma fase por vez, executando o checkpoint de cada fase antes de avançar.

REGRAS INVIOLÁVEIS
1. Monólito: Slim serve HTML e API. Vite compila assets para public/assets/.
2. Zero frameworks JS. Vanilla JS ES2022 com módulos ES.
3. Um arquivo = uma responsabilidade (SRP).
4. Nunca expor chave privada em qualquer rota ou log.
5. Sessão PHP via app/Core/Session.php — nunca $_SESSION diretamente nos Controllers.
6. Todo acesso ao banco via Model — nunca SQL em Controller ou Service.
7. PHP 8.2+: readonly, enums, match, named arguments obrigatórios.
8. Estrutura MVC: app/Controllers/ | app/Models/ | app/Views/ | app/Services/ | app/Core/
9. Nunca iniciar pela UI — sempre Model → Service → Controller → View.

FASE ATUAL
Comece pela Fase 1 (Bootstrap MVC).
Liste cada arquivo antes de criá-lo.
Execute o checkpoint ao final da fase e reporte o resultado.
```

---

*Documento para IA agêntica Claude. O SDK `faustinopsy/ton-php` é pré-requisito.
Implementar na ordem da Seção 16, checkpoint a checkpoint.*

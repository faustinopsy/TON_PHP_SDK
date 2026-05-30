# TonBooks — Histórico de Implementação e Correções

> Registro cronológico de tudo que foi descoberto, corrigido e melhorado
> durante o desenvolvimento e testes da aplicação TonBooks.
> Serve como referência para entender o porquê de cada decisão técnica.

---

## Sessão 1 — Implementação inicial (outra IA)

A estrutura base do TonBooks foi gerada por outra IA com o seguinte escopo:

- Monólito PHP/Slim 4 + Vite
- SQLite como banco de dados
- Autenticação via endereço TON (sem senha)
- Carrinho em sessão PHP
- Polling de pagamento a cada 10 segundos
- Entrega por e-mail (PHPMailer)
- Painel administrativo básico

---

## Sessão 2 — Análise, correções e melhorias de UI/UX

**Data:** 2026-05-30

### 2.1 Problema: CSS não carregava (site aparecia "quebrado")

**Causa raiz:** `APP_ENV=development` no `.env` fazia o PHP apontar para
`http://localhost:5173` (Vite HMR), mas o Vite não estava rodando.

**Correção:**
- Mudado `APP_ENV=development` → `APP_ENV=production` no `.env`
- Vite configurado com `assetsDir: ''` para colocar arquivos direto em
  `public/assets/` (antes ficavam em `public/assets/assets/` — caminho duplicado)
- Adicionado `manifest: true` no `vite.config.js`
- Reescrito `AssetHelper.php` para ler o `.vite/manifest.json` e resolver
  o hash correto do arquivo em vez de usar path fixo sem hash

**Arquivos alterados:**
- `TonBooks/frontend/vite.config.js`
- `TonBooks/app/Core/AssetHelper.php`
- `TonBooks/.env`

---

### 2.2 Problema: PHP-DI fatal error em modo production

**Erro:**
```
Cannot compile closures which import variables using the `use` keyword
DI\Compiler\Compiler.php:389
```

**Causa raiz:** `App.php` chamava `$builder->enableCompilation()` em modo
production, mas o `Container.php` usa closures com `use ($rootDir)` — o
compilador do PHP-DI não suporta isso.

**Correção:**
- Removida a linha `$builder->enableCompilation(...)` do `App.php`

**Arquivo alterado:** `TonBooks/app/Core/App.php`

---

### 2.3 Problema: Admin sempre usava o layout público da loja

**Causa raiz:** `Renderer::render()` sempre incluía `layout.php` (layout
da vitrine). Os controllers admin chamavam `render()` mas o Renderer
ignorava o `admin/layout.php` que existia no disco.

**Sintoma:** O painel admin aparecia com o header da loja (logo, wallet
input, carrinho) em vez da sidebar de navegação do admin.

**Correção:**
- Adicionado parâmetro `$layout = 'layout.php'` ao `Renderer::render()`
- Todos os controllers admin passam agora `'admin/layout.php'` como quarto argumento:
  - `DashboardController::index()`
  - `OrdersController::list()`
  - `SettingsController::index()`
  - `ProductController` (todos os 5 métodos que renderizam views)

**Arquivos alterados:**
- `TonBooks/app/Core/Renderer.php`
- `TonBooks/app/Controllers/Admin/DashboardController.php`
- `TonBooks/app/Controllers/Admin/OrdersController.php`
- `TonBooks/app/Controllers/Admin/SettingsController.php`
- `TonBooks/app/Controllers/Admin/ProductController.php`

---

### 2.4 Problema: Sidebar do admin não existia em mobile

**Causa raiz:** O CSS usava `grid-template-columns: 220px 1fr` e em
mobile colapsava para `1fr` — a sidebar simplesmente sumia, sem nenhum
menu de navegação alternativo.

**Correção:** Reescrita completa do layout admin:
- `admin-shell` — body wrapper
- `admin-header` — header fixo no topo (60px) com hamburger em mobile
- `admin-overlay` — overlay escuro para fechar o drawer
- `admin-sidebar` — fixa no desktop (`position: fixed`), drawer deslizante
  em mobile (`transform: translateX(-240px)` → `.open`)
- `admin-body` — conteúdo com `margin-left: 240px` no desktop, `0` em mobile
- JS inline no `admin/layout.php` controla o toggle com Escape, click no overlay
  e resize para desktop

**Arquivos alterados:**
- `TonBooks/frontend/src/styles/app.css` (seção ADMIN completa)
- `TonBooks/app/Views/admin/layout.php`

---

### 2.5 Melhoria: Substituição de emojis por ícones SVG

**Motivo:** Emojis renderizam de forma diferente em cada OS/browser e
ficam pixelados em algumas telas. SVGs são vetoriais, herdam `currentColor`
e escalam perfeitamente.

**Implementação:**
- Criado `app/Views/partials/icons.php` com função `icon(string $name, string $class)`
- 30+ ícones SVG inline (Lucide-style): book, cart, check, copy, download,
  refresh, package, users, gem, dollar, wallet, key, clock, list, settings,
  bar-chart, inbox, lock, zap, infinity, ton, globe, external, mail, send, etc.
- Adicionadas classes CSS: `.icon`, `.icon-sm/md/lg/xl/2xl`
- Todos os templates atualizados: store, cart, payment, library, admin
- Fontes atualizadas: adicionado `JetBrains Mono` para endereços e hashes

**Arquivo criado:** `TonBooks/app/Views/partials/icons.php`

---

### 2.6 Melhoria: UI/CSS completa reformulada

**Problemas encontrados no CSS original:**
- Book covers com gradiente `hex opacity 22/55` — quase invisíveis
- Sem variável `--font-mono` (endereços TON apareciam em fonte padrão)
- `cart/index.php` usava dezenas de `style=""` inline
- `payment/index.php` tinha muitos cards soltos sem hierarquia
- Admin: `stat-label` com `font-size:.75rem` inline — ilegível
- Header do admin sem logo e sem badge de rede ativa
- `app-footer` sem separação visual clara

**Principais melhorias aplicadas:**
- Tokens refinados: `--success-bg`, `--warning-bg`, `--danger-bg` para alerts
- `body::before` com gradiente radial azul sutil — elimina fundo completamente preto
- Book card: cover com opacidade correta, animação hover no ícone (`scale + translateY`)
- Payment: timer com barra de progresso (`timer-bar`), passo a passo numerado
- Library: cover com altura fixa, badge de downloads restantes
- Cart: classes semânticas `summary-row`, `summary-note` — sem inline styles
- Admin stats: ícone SVG + valor grande + label pequeno + sub-label
- Tabelas: `table-wrap` com `overflow-x: auto` para mobile

---

### 2.7 Melhoria: CRUD de produtos no admin

**Problema:** O catálogo de ebooks era gerenciado **manualmente** editando
`storage/catalog.json` — sem interface.

**Implementação:**
- Criado `ProductController.php` com `index`, `create`, `store`, `edit`, `update`, `destroy`
- Lê e escreve `storage/catalog.json` diretamente
- Validação server-side: título, preço, páginas, arquivo obrigatórios
- Preview ao vivo do card enquanto digita (JS inline no formulário)
- Color picker com atualização em tempo real
- Slugify automático do ID a partir do título
- Rotas registradas: `GET/POST /admin/products`, `/admin/products/new`,
  `/admin/products/{id}/edit`, `/admin/products/{id}/delete`
- "Produtos" adicionado ao nav lateral do admin

**Arquivos criados:**
- `TonBooks/app/Controllers/Admin/ProductController.php`
- `TonBooks/app/Views/admin/products.php`
- `TonBooks/app/Views/admin/product-form.php`

---

### 2.8 Bug: Botão X não desconectava a carteira

**Causa raiz:** `WalletInput.js` fazia `DELETE /api/identify` mas essa
rota **não estava registrada** em `Routes.php`. Retornava 404, a sessão
PHP nunca era destruída. O `window.location.reload()` recarregava com a
mesma sessão, mostrando a carteira conectada novamente.

**Correção:**
- Adicionada rota `DELETE /api/identify → UserController::logout()` em `Routes.php`
- `WalletInput.js` refatorado para usar `finally` — garante reload mesmo com erro de rede
- Removido o `document.cookie = ...` manual que era ineficaz (cookies `HttpOnly`
  não são acessíveis via JS)

**Arquivos alterados:**
- `TonBooks/app/Core/Routes.php`
- `TonBooks/frontend/src/components/WalletInput.js`

---

### 2.9 Bug: Endereço `0Q...` era rejeitado pelo frontend

**Causa raiz:** Regex de validação no `WalletInput.js` aceitava apenas
`EQ|UQ|kQ|kA|0:` — o prefixo `0Q` (non-bounceable testnet, tag `0x90`)
não estava na lista.

O endereço `0QDtDV0tx_KOy...` era gerado pelo Node.js para carteiras
testnet non-bounceable e é perfeitamente válido.

**Correção:** Adicionado `0Q` ao regex de validação:
```js
// Antes:
/^(EQ|UQ|kQ|kA|0:)[A-Za-z0-9_-]{44,}$/
// Depois:
/^(EQ|UQ|kQ|kA|0Q|0:)[A-Za-z0-9_\-]{44,}$/
```

**Arquivo alterado:** `TonBooks/frontend/src/components/WalletInput.js`

---

### 2.10 Bug: SSL certificate error no Windows (cURL error 60)

**Erro:**
```
cURL error 60: SSL certificate problem: unable to get local issuer certificate
```

**Causa raiz:** PHP no Windows não inclui o bundle de certificados CA.
A extensão cURL não conseguia verificar certificados SSL das APIs externas
(TonCenter, CoinGecko).

**Correção:**
1. Baixado o bundle oficial da Mozilla:
   `curl -o "C:\php\cacert.pem" "https://curl.se/ca/cacert.pem"`
2. Configurado no `C:\php\php.ini`:
   ```ini
   curl.cainfo = "C:\php\cacert.pem"
   openssl.cafile="C:\php\cacert.pem"
   ```

**Observação:** Esta configuração é necessária uma única vez por instalação
do PHP no Windows. Não precisa ser feita novamente.

---

### 2.11 Bug: Detecção de pagamento sempre retornava PENDING (3 causas)

Este foi o bug mais complexo — três problemas encadeados faziam o sistema
não detectar pagamentos confirmados na blockchain.

#### Causa 1: Comentário chegava em Base64

**Sintoma:** `comment = [T1JELTAwMDA1]` em vez de `[ORD-00005]`

A TonCenter API retorna dois campos para o comentário de uma transação:
- `in_msg.message` → já decodificado como texto (`ORD-00005`) ✅
- `in_msg.msg_data.text` → Base64 (`T1JELTAwMDA1`) ❌

O código original olhava para `msg_data.text` primeiro e usava o valor
Base64 sem decodificar. O `strcasecmp('T1JELTAwMDA1', 'ORD-00005')` sempre retornava ≠0.

**Correção em** `sdk/src/Domain/Transaction/IncomingTransaction.php`:
```php
// Lógica corrigida:
// 1. Usar msg.message primeiro (já decodificado pela API)
// 2. Fallback: msg_data.text com base64_decode()
```

#### Causa 2: `$txs[0]` em cima de `?IncomingTransaction`

**Sintoma:** `findTransactionByComment` sempre retornava `null`

`TonService::findTransactionByComment()` chamava `findByComment()` do SDK
que retorna `?IncomingTransaction`. O código fazia `return $txs[0] ?? null`
tratando como array — sempre resultava em `null`.

**Correção em** `TonBooks/app/Services/TonService.php`:
- Substituído `findByComment()` do SDK por `getIncoming()` + loop manual
- Elimina a segunda chamada HTTP que podia atingir rate limit (1 req/s gratuito)

#### Causa 3: HTTP 500 temporário do TonCenter sem retry

**Erro:**
```
LITE_SERVER_NOTREADY: cannot build block proof: load source proof
```

O TonCenter retorna 500 esporadicamente por instabilidade do liteserver.
O `TransportException` propagava antes do `catch` no `TonService`.

**Correção em** `sdk/src/Transport/TonCenterTransport.php`:
- `call()` agora faz até **3 tentativas** com 2 segundos de intervalo
  para respostas HTTP 500, antes de propagar a exceção

**Arquivos alterados:**
- `sdk/src/Domain/Transaction/IncomingTransaction.php`
- `TonBooks/app/Services/TonService.php`
- `TonBooks/app/Services/PaymentService.php`
- `sdk/src/Transport/TonCenterTransport.php`

---

### 2.12 Bug: QR code não preenchia o valor no Tonkeeper

**Causa raiz:** O deeplink TON usava `amount` em TON (float):
```
ton://transfer/EQ...?amount=2.5&text=ORD-00001
```
O protocolo `ton://` exige `amount` em **nanoTON** (inteiro):
```
ton://transfer/EQ...?amount=2500000000&text=ORD-00001
```

Resultado: o campo de valor aparecia vazio ou ignorado no Tonkeeper.

**Correção em** `TonBooks/app/Controllers/PaymentController.php`:
```php
$nanoAmount = (string)(int) bcmul((string)$order->totalTon, '1000000000', 0);
$deeplink   = "ton://transfer/{$storeAddress}?amount={$nanoAmount}&text=" . urlencode($order->commentKey);
```

---

### 2.13 Bug: Preço TON sempre US$ 3.00 (fallback hardcoded)

**Causa raiz:** `TonService::getTonPriceUsd()` chamava
`$this->client->chain()->getCoinGeckoPrice()` — método que **não existe**
no SDK `faustinopsy/ton-php`. Caía no `catch`, retornava sempre 3.0.

**Correção em** `TonBooks/app/Services/TonService.php`:
- Implementada chamada direta à CoinGecko API via `file_get_contents()`
- Cache de 5 minutos em variável estática para evitar excesso de requests
- Fallback para 3.0 apenas em caso de falha real da API

---

### 2.14 Bug: PaymentService chamava método inexistente

**Causa raiz:** `PaymentService::check()` chamava `$this->ton->findByComment()`
mas o método no `TonService` se chama `findTransactionByComment()`.
Resultado: `Error: Call to undefined method` → HTTP 500 no polling.

**Correção em** `TonBooks/app/Services/PaymentService.php`:
- Renomeado para `findTransactionByComment()`
- Simplificado de `foreach ($txs as $tx)` para `if ($tx !== null)` —
  já que o método retorna `?IncomingTransaction`, não array

---

### 2.15 Ativação de carteira testnet (deploy do wallet contract)

**Problema:** Carteira gerada pelo Node.js (`keygen.js`) estava com estado
`uninitialized` na blockchain. Carteiras não inicializadas **recebem TON**
normalmente mas **não conseguem enviar**.

**Como ativar:**
1. Usar o script `scripts/activate-store-wallet.js`
2. Executar com o mnemônico real da carteira
3. Aguardar 15-30s e verificar no explorer se estado mudou para "Active"

**Criado:** `scripts/activate-store-wallet.js` com as dependências
`@ton/ton` e `@ton/crypto` instaladas em `scripts/`

---

## Resumo de todos os arquivos alterados

### TonBooks/

| Arquivo | Tipo de alteração |
|---------|-------------------|
| `.env` | `APP_ENV=production`, `APP_DEBUG=false`, `TON_STORE_ADDRESS` atualizado |
| `app/Core/App.php` | Removido `enableCompilation()` do PHP-DI |
| `app/Core/Renderer.php` | Adicionado parâmetro `$layout` |
| `app/Core/AssetHelper.php` | Reescrito para ler manifest.json do Vite |
| `app/Core/Routes.php` | Adicionado `DELETE /api/identify` e rotas de produtos |
| `app/Core/Container.php` | Registrado `ProductController` |
| `app/Controllers/Admin/DashboardController.php` | `admin/layout.php` |
| `app/Controllers/Admin/OrdersController.php` | `admin/layout.php` |
| `app/Controllers/Admin/SettingsController.php` | `admin/layout.php` |
| `app/Controllers/Admin/ProductController.php` | Criado do zero (CRUD) |
| `app/Controllers/PaymentController.php` | Fix deeplink nanoTON |
| `app/Services/PaymentService.php` | Fix `findTransactionByComment` + simplificação |
| `app/Services/TonService.php` | Fix `findTransactionByComment`, retry, preço CoinGecko |
| `app/Views/admin/layout.php` | Reescrito: header fixo + drawer mobile |
| `app/Views/admin/dashboard.php` | Ícones SVG, tabelas limpas |
| `app/Views/admin/orders.php` | Filtros com ícones, `table-wrap` |
| `app/Views/admin/products.php` | Criado do zero |
| `app/Views/admin/product-form.php` | Criado do zero (preview ao vivo) |
| `app/Views/layout.php` | JetBrains Mono, AssetHelper, icons.php |
| `app/Views/partials/header.php` | Ícones SVG |
| `app/Views/partials/icons.php` | Criado do zero (30+ SVGs) |
| `app/Views/store/index.php` | Hero section, chips, ícones SVG |
| `app/Views/cart/index.php` | Sem inline styles, classes semânticas |
| `app/Views/payment/index.php` | Timer bar, passo a passo, ícones SVG |
| `app/Views/library/index.php` | Cover fixa, badge downloads |
| `frontend/src/styles/app.css` | Reformulação completa (~300 linhas novas) |
| `frontend/src/components/WalletInput.js` | Fix regex `0Q`, fix disconnect |
| `frontend/src/pages/payment.js` | Timer bar, `finally` no disconnect |
| `frontend/vite.config.js` | `assetsDir: ''`, `manifest: true` |

### SDK (`sdk/`)

| Arquivo | Tipo de alteração |
|---------|-------------------|
| `src/Domain/Transaction/IncomingTransaction.php` | Fix extração comentário Base64 |
| `src/Transport/TonCenterTransport.php` | Retry automático em HTTP 500 |

### Scripts

| Arquivo | Descrição |
|---------|-----------|
| `scripts/activate-store-wallet.js` | Deploy do wallet contract na testnet |

---

## Lições aprendidas

1. **Reiniciar o servidor PHP** após qualquer alteração de código — o `php -S`
   relê os arquivos mas o autoload pode estar em cache
2. **`composer dump-autoload --optimize`** após adicionar novos controllers
3. **Vite em produção** requer manifest para resolver hashes corretos
4. **TonCenter retorna HTTP 500** esporadicamente — sempre usar retry
5. **Comentários TON** chegam em Base64 no campo `msg_data.text` mas já
   decodificados em `message` — sempre usar `message` primeiro
6. **Deeplinks `ton://`** exigem `amount` em nanoTON (inteiro), não TON (float)
7. **Carteiras TON novas** estão `uninitialized` — precisam de deploy antes de enviar
8. **PHP no Windows** não tem bundle CA — baixar `cacert.pem` e configurar `php.ini`
9. **PHP-DI em production** não compila containers com closures usando `use`
10. **Endereços `0Q...`** são válidos — non-bounceable testnet com tag `0x90`

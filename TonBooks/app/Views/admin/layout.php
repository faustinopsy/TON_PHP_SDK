<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Admin — TonBooks') ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">

    <?php
    use TonBooks\Core\AssetHelper;
    $appEnv  = $_ENV['APP_ENV'] ?? 'production';
    $cssHref = $appEnv === 'development'
        ? 'http://localhost:5173/src/styles/app.css'
        : AssetHelper::url('styles/app.css');
    $network = $_ENV['TON_NETWORK'] ?? 'testnet';
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($cssHref) ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='20' fill='%230088cc'/><text y='.9em' font-size='70' x='15'>📚</text></svg>">
</head>
<body class="admin-shell">

<?php include dirname(__DIR__) . '/partials/icons.php'; ?>

<!-- Overlay para fechar sidebar em mobile -->
<div class="admin-overlay" id="admin-overlay"></div>

<!-- ── Header fixo ──────────────────────────────────────────────────── -->
<header class="admin-header">
    <!-- Botão hamburger (mobile) -->
    <button class="admin-menu-btn" id="admin-menu-btn" aria-label="Abrir menu" aria-expanded="false">
        <svg class="icon icon-md" id="menu-icon-open"  viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6"  x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        <svg class="icon icon-md" id="menu-icon-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="display:none;"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>

    <!-- Logo -->
    <a href="/admin" class="admin-header-logo">
        <span style="color:var(--ton-blue-light);display:flex;"><?= icon('book','icon icon-md') ?></span>
        <span class="logo-text">TonBooks</span>
        <span style="font-size:.75rem;font-weight:400;color:var(--text-muted);margin-left:2px;">Admin</span>
    </a>

    <div class="admin-header-spacer"></div>

    <!-- Rede + logout -->
    <div class="admin-header-user">
        <span class="badge <?= $network === 'testnet' ? 'badge-warning' : 'badge-success' ?>" style="font-size:.68rem;">
            <?= $network === 'testnet' ? icon('zap','icon icon-sm').' testnet' : icon('globe','icon icon-sm').' mainnet' ?>
        </span>
        <form action="/admin/logout" method="POST" style="margin:0;">
            <button type="submit" class="btn btn-ghost btn-sm" style="height:32px;padding:0 12px;">
                <?= icon('x','icon icon-sm') ?> Sair
            </button>
        </form>
    </div>
</header>

<!-- ── Sidebar ───────────────────────────────────────────────────────── -->
<nav class="admin-sidebar" id="admin-sidebar" aria-label="Menu admin">

    <!-- Info da rede -->
    <div class="admin-sidebar-brand">
        <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:var(--space-xs);">Painel de controle</div>
        <span class="admin-sidebar-env badge <?= $network === 'testnet' ? 'badge-warning' : 'badge-success' ?>">
            <?= $network === 'testnet' ? '⚡ Testnet' : '🟢 Mainnet' ?>
        </span>
    </div>

    <?php
    $uri        = $_SERVER['REQUEST_URI'] ?? '';
    $isProducts = str_contains($uri, '/products');
    $isOrders   = str_contains($uri, '/orders');
    $isSettings = str_contains($uri, '/settings');
    $isDash     = !$isProducts && !$isOrders && !$isSettings;
    ?>

    <div class="admin-nav">

        <!-- Geral -->
        <span class="admin-nav-section">Geral</span>

        <a href="/admin" class="admin-nav-link <?= $isDash ? 'active' : '' ?>">
            <?= icon('bar-chart','icon icon-md') ?>
            Dashboard
        </a>

        <!-- Loja -->
        <span class="admin-nav-section">Loja</span>

        <a href="/admin/orders" class="admin-nav-link <?= $isOrders ? 'active' : '' ?>">
            <?= icon('list','icon icon-md') ?>
            Pedidos
        </a>

        <a href="/admin/products" class="admin-nav-link <?= $isProducts ? 'active' : '' ?>">
            <?= icon('book','icon icon-md') ?>
            Produtos
        </a>

        <!-- Sistema -->
        <span class="admin-nav-section">Sistema</span>

        <a href="/admin/settings" class="admin-nav-link <?= $isSettings ? 'active' : '' ?>">
            <?= icon('settings','icon icon-md') ?>
            Configurações
        </a>

    </div>

    <!-- Footer da sidebar -->
    <div class="admin-sidebar-footer">
        <div style="font-size:.72rem;color:var(--text-muted);line-height:1.5;">
            <div style="font-weight:600;color:var(--text-secondary);margin-bottom:2px;">TonBooks v2</div>
            SDK: <span style="color:var(--ton-blue-light);">faustinopsy/ton-php</span>
        </div>
    </div>

</nav>

<!-- ── Corpo (conteúdo à direita da sidebar) ─────────────────────────── -->
<div class="admin-body">
    <main class="admin-content">
        <?php include $template; ?>
    </main>
</div>

<!-- JS do admin + toggle da sidebar -->
<?php
$jsSrc = $appEnv === 'development'
    ? 'http://localhost:5173/src/pages/admin.js'
    : AssetHelper::url('pages/admin.js');
?>
<script type="module" src="<?= htmlspecialchars($jsSrc) ?>"></script>

<script>
// ── Toggle sidebar mobile ───────────────────────────────────────────────
(function () {
    const btn      = document.getElementById('admin-menu-btn');
    const sidebar  = document.getElementById('admin-sidebar');
    const overlay  = document.getElementById('admin-overlay');
    const iconOpen  = document.getElementById('menu-icon-open');
    const iconClose = document.getElementById('menu-icon-close');

    function open() {
        sidebar.classList.add('open');
        overlay.classList.add('visible');
        btn.setAttribute('aria-expanded', 'true');
        iconOpen.style.display  = 'none';
        iconClose.style.display = '';
        document.body.style.overflow = 'hidden';
    }

    function close() {
        sidebar.classList.remove('open');
        overlay.classList.remove('visible');
        btn.setAttribute('aria-expanded', 'false');
        iconOpen.style.display  = '';
        iconClose.style.display = 'none';
        document.body.style.overflow = '';
    }

    btn.addEventListener('click', () =>
        sidebar.classList.contains('open') ? close() : open()
    );

    overlay.addEventListener('click', close);

    // Fechar ao pressionar Escape
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && sidebar.classList.contains('open')) close();
    });

    // Fechar ao navegar (resize para desktop)
    window.addEventListener('resize', () => {
        if (window.innerWidth > 900) close();
    });
})();
</script>

<div class="toast-container" id="toast-container"></div>

</body>
</html>

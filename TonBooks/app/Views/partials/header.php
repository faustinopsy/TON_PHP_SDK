<?php
/** @var \TonBooks\Core\Session $session (injetado pelo Renderer via extract) */
$walletAddress = isset($session) ? $session->get('wallet_address', '') : '';
$cartCount     = isset($session) ? count($session->get('cart', [])) : 0;
?>
<header class="app-header" id="app-header">
    <div class="container header-inner">
        <!-- Logo -->
        <a href="/" class="logo" id="logo-link">
            <span class="logo-icon"><?= icon('book', 'icon icon-lg') ?></span>
            <span class="logo-text">TonBooks</span>
        </a>

        <!-- Wallet Input -->
        <div class="wallet-zone" id="wallet-zone">
            <?php if ($walletAddress): ?>
                <div class="wallet-connected" id="wallet-connected">
                    <span class="wallet-dot"></span>
                    <span class="wallet-addr" title="<?= htmlspecialchars($walletAddress) ?>">
                        <?= htmlspecialchars(substr($walletAddress, 0, 6) . '...' . substr($walletAddress, -4)) ?>
                    </span>
                    <button class="btn-ghost btn-sm" id="btn-disconnect" title="Sair">✕</button>
                </div>
            <?php else: ?>
                <div class="wallet-form" id="wallet-form">
                    <input
                        type="text"
                        id="wallet-input"
                        class="wallet-input"
                        placeholder="Cole seu endereço TON (EQ...)"
                        autocomplete="off"
                        spellcheck="false"
                    >
                    <button class="btn btn-primary btn-sm" id="btn-connect" disabled>Entrar</button>
                </div>
            <?php endif; ?>
        </div>

        <!-- Nav -->
        <nav class="header-nav">
            <a href="/biblioteca" class="nav-link" id="nav-biblioteca">Biblioteca</a>
            <a href="/carrinho" class="nav-link cart-link" id="nav-cart">
                <?= icon('cart', 'icon icon-md') ?>
                <span class="cart-badge <?= $cartCount > 0 ? 'visible' : '' ?>" id="cart-badge">
                    <?= $cartCount ?>
                </span>
            </a>
        </nav>
    </div>
</header>

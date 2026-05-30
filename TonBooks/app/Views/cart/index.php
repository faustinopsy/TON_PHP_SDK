<?php
/** @var array<string, array{book_id:string,title:string,price_usd:float,cover_color:string}> $items */
/** @var float $total */
?>
<div class="container">

    <div class="page-header">
        <h1 class="page-title">Carrinho</h1>
        <p class="page-subtitle"><?= count($items) ?> item(ns) selecionado(s)</p>
    </div>

    <?php if (empty($items)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><?= icon('cart', 'icon icon-2xl') ?></div>
            <h2>Seu carrinho está vazio</h2>
            <p>Adicione ebooks da <a href="/">vitrine</a> para continuar.</p>
        </div>
    <?php else: ?>
        <div class="cart-layout">

            <!-- Itens -->
            <div>
                <p class="cart-section-title">Itens selecionados</p>
                <div class="cart-items" id="cart-items">
                    <?php foreach ($items as $item): ?>
                        <div class="cart-item" id="cart-item-<?= htmlspecialchars($item['book_id']) ?>">
                            <div class="cart-item-cover" style="background: linear-gradient(135deg, <?= htmlspecialchars($item['cover_color'] ?? '#0088cc') ?>88, <?= htmlspecialchars($item['cover_color'] ?? '#0088cc') ?>cc);">
                                <?= icon('book', 'icon icon-md') ?>
                            </div>
                            <div class="cart-item-info">
                                <p class="cart-item-title"><?= htmlspecialchars($item['title']) ?></p>
                                <p class="cart-item-price">US$ <?= number_format((float)$item['price_usd'], 2) ?></p>
                            </div>
                            <button
                                class="cart-item-remove"
                                data-book-id="<?= htmlspecialchars($item['book_id']) ?>"
                                title="Remover do carrinho"
                                aria-label="Remover <?= htmlspecialchars($item['title']) ?>"
                            ><?= icon('x', 'icon icon-sm') ?></button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Resumo -->
            <aside class="cart-summary">
                <div class="card">
                    <p class="cart-section-title">Resumo do pedido</p>

                    <div class="summary-row">
                        <span>Subtotal (<?= count($items) ?> item<?= count($items) > 1 ? 's' : '' ?>)</span>
                        <span>US$ <?= number_format($total, 2) ?></span>
                    </div>

                    <div class="summary-row">
                        <span>Taxa de rede TON</span>
                        <span style="color:var(--success);font-size:.82rem;">Grátis</span>
                    </div>

                    <div class="summary-row total">
                        <span>Total</span>
                        <span class="summary-value">US$ <?= number_format($total, 2) ?></span>
                    </div>

                    <div style="margin-top:var(--space-lg);">
                        <form id="checkout-form">
                            <div class="form-group" style="margin-bottom:var(--space-md);">
                                <label class="form-label" for="buyer-email">E-mail para entrega dos links</label>
                                <input
                                    type="email"
                                    id="buyer-email"
                                    class="form-input"
                                    placeholder="seu@email.com"
                                    required
                                    autocomplete="email"
                                >
                            </div>
                            <button type="submit" class="btn btn-primary btn-full btn-lg" id="btn-checkout">
                                Ir para pagamento <?= icon('arrow-right','icon icon-sm') ?>
                            </button>
                        </form>
                    </div>

                    <p class="summary-note"><?= icon('ton','icon icon-sm') ?> Pagamento exclusivo em TON</p>
                </div>
            </aside>

        </div>
    <?php endif; ?>

</div>

<div class="toast-container" id="toast-container"></div>

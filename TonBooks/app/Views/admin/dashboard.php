<?php
/** @var array{
 *   total_orders: int,
 *   total_users: int,
 *   revenue_ton: float,
 *   revenue_usd: float,
 *   wallet_balance: float,
 *   wallet_address: string,
 *   network: string,
 *   recent_orders: \TonBooks\Models\Order[],
 *   pending_orders: \TonBooks\Models\Order[]
 * } $stats
 */
$isTestnet = ($stats['network'] ?? 'testnet') === 'testnet';
?>

<div class="page-header">
    <h1 class="page-title">Dashboard</h1>
    <p class="page-subtitle">
        Rede ativa:
        <span class="badge <?= $isTestnet ? 'badge-warning' : 'badge-success' ?>">
            <?= $isTestnet ? icon('zap','icon icon-sm').' testnet' : icon('globe','icon icon-sm').' mainnet' ?>
        </span>
    </p>
</div>

<!-- Stats -->
<div class="stats-grid">

    <div class="stat-card">
        <div class="stat-icon"><?= icon('package', 'icon icon-lg') ?></div>
        <div class="stat-value"><?= number_format($stats['total_orders']) ?></div>
        <div class="stat-label">Pedidos pagos</div>
    </div>

    <div class="stat-card">
        <div class="stat-icon"><?= icon('users', 'icon icon-lg') ?></div>
        <div class="stat-value"><?= number_format($stats['total_users']) ?></div>
        <div class="stat-label">Usuários</div>
    </div>

    <div class="stat-card">
        <div class="stat-icon"><?= icon('gem', 'icon icon-lg') ?></div>
        <div class="stat-value"><?= number_format($stats['revenue_ton'], 2) ?></div>
        <div class="stat-label">Receita em TON</div>
    </div>

    <div class="stat-card">
        <div class="stat-icon"><?= icon('dollar', 'icon icon-lg') ?></div>
        <div class="stat-value">US$ <?= number_format($stats['revenue_usd'], 2) ?></div>
        <div class="stat-label">Receita em USD</div>
    </div>

    <div class="stat-card stat-highlight">
        <div class="stat-icon"><?= icon('wallet', 'icon icon-lg') ?></div>
        <div class="stat-value"><?= number_format($stats['wallet_balance'], 4) ?> <small style="font-size:.85rem;">TON</small></div>
        <div class="stat-label">Saldo da carteira</div>
        <div class="stat-sub">via SDK → accounts()->getBalanceTon()</div>
    </div>

</div>

<!-- Carteira -->
<div class="card" style="margin-bottom:var(--space-lg);">
    <p class="section-title"><?= icon('key','icon icon-md') ?> Carteira da loja</p>
    <div style="display:flex;align-items:center;gap:var(--space-sm);margin-top:var(--space-sm);">
        <span style="font-family:var(--font-mono);font-size:.82rem;color:var(--text-secondary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;">
            <?= htmlspecialchars($stats['wallet_address'] ?? '—') ?>
        </span>
        <?php if (!empty($stats['wallet_address'])): ?>
            <a
                href="https://<?= $isTestnet ? 'testnet.' : '' ?>tonscan.org/address/<?= htmlspecialchars($stats['wallet_address']) ?>"
                target="_blank"
                rel="noopener"
                class="btn btn-ghost btn-sm"
                style="flex-shrink:0;"
            ><?= icon('external','icon icon-sm') ?> Explorer</a>
        <?php endif; ?>
    </div>
</div>

<!-- Pendentes -->
<?php if (!empty($stats['pending_orders'])): ?>
<div class="card" style="margin-bottom:var(--space-lg);border-color:rgba(251,191,36,0.35);">
    <p class="section-title" style="color:var(--warning);">
        <?= icon('clock','icon icon-md') ?> Pedidos pendentes (<?= count($stats['pending_orders']) ?>)
    </p>
    <div class="table-wrap" style="margin-top:var(--space-md);">
        <table class="orders-table">
            <thead><tr><th>Referência</th><th>Total</th><th>Expira às</th></tr></thead>
            <tbody>
                <?php foreach ($stats['pending_orders'] as $order): ?>
                    <tr>
                        <td class="td-mono"><?= htmlspecialchars($order->commentKey) ?></td>
                        <td><?= number_format($order->totalTon, 4) ?> TON</td>
                        <td><?= date('H:i:s', $order->expiresAt) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Recentes -->
<div class="card">
    <p class="section-title"><?= icon('list','icon icon-md') ?> Pedidos recentes</p>
    <?php if (empty($stats['recent_orders'])): ?>
        <p style="color:var(--text-muted);margin-top:var(--space-md);font-size:.9rem;">Nenhum pedido ainda.</p>
    <?php else: ?>
        <div class="table-wrap" style="margin-top:var(--space-md);">
            <table class="orders-table">
                <thead>
                    <tr><th>Referência</th><th>Total TON</th><th>Status</th><th>Data</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($stats['recent_orders'] as $order): ?>
                        <tr>
                            <td class="td-mono"><?= htmlspecialchars($order->commentKey) ?></td>
                            <td><?= number_format($order->totalTon, 4) ?></td>
                            <td><span class="badge <?= $order->status->badgeClass() ?>"><?= $order->status->label() ?></span></td>
                            <td style="color:var(--text-muted);font-size:.82rem;"><?= date('d/m/Y H:i', $order->createdAt) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top:var(--space-md);text-align:right;">
            <a href="/admin/orders" class="btn btn-ghost btn-sm">
                Ver todos os pedidos <?= icon('arrow-right','icon icon-sm') ?>
            </a>
        </div>
    <?php endif; ?>
</div>

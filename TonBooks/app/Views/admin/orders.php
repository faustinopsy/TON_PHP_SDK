<?php
/** @var \TonBooks\Models\Order[] $orders */
/** @var int $total */
/** @var int $currentPage */
/** @var string|null $currentStatus */

$filterLabels = [
    ''          => ['label' => 'Todos',     'icon' => 'inbox'],
    'PENDING'   => ['label' => 'Pendentes', 'icon' => 'clock'],
    'PAID'      => ['label' => 'Pagos',     'icon' => 'check'],
    'DELIVERED' => ['label' => 'Entregues', 'icon' => 'package'],
    'EXPIRED'   => ['label' => 'Expirados', 'icon' => 'x'],
];
?>

<div class="page-header">
    <h1 class="page-title">Pedidos</h1>
    <p class="page-subtitle"><?= number_format($total) ?> pedido<?= $total !== 1 ? 's' : '' ?> encontrado<?= $total !== 1 ? 's' : '' ?></p>
</div>

<!-- Filtros -->
<div style="display:flex;gap:var(--space-sm);margin-bottom:var(--space-lg);flex-wrap:wrap;">
    <?php foreach ($filterLabels as $statusKey => $info): ?>
        <a href="/admin/orders<?= $statusKey ? "?status={$statusKey}" : '' ?>"
           class="btn btn-sm <?= $currentStatus === ($statusKey ?: null) ? 'btn-primary' : 'btn-ghost' ?>">
            <?= icon($info['icon'],'icon icon-sm') ?> <?= $info['label'] ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Tabela -->
<div class="card" style="padding:0;overflow:hidden;">
    <?php if (empty($orders)): ?>
        <div class="empty-state" style="padding:var(--space-3xl) var(--space-xl);">
            <div class="empty-state-icon"><?= icon('inbox','icon icon-2xl') ?></div>
            <h2>Nenhum pedido encontrado</h2>
            <p>Tente outro filtro de status.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Referência</th>
                        <th>E-mail</th>
                        <th>TON</th>
                        <th>USD</th>
                        <th>Status</th>
                        <th>Data</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td class="td-mono"><?= htmlspecialchars($order->commentKey) ?></td>
                            <td style="color:var(--text-secondary);font-size:.85rem;">
                                <?= htmlspecialchars($order->buyerEmail ?? '—') ?>
                            </td>
                            <td style="font-weight:600;color:var(--ton-blue-light);font-family:var(--font-head);">
                                <?= number_format($order->totalTon, 4) ?>
                            </td>
                            <td style="color:var(--text-muted);font-size:.85rem;">
                                US$ <?= number_format($order->totalUsd, 2) ?>
                            </td>
                            <td>
                                <span class="badge <?= $order->status->badgeClass() ?>">
                                    <?= $order->status->label() ?>
                                </span>
                            </td>
                            <td style="color:var(--text-muted);font-size:.82rem;white-space:nowrap;">
                                <?= date('d/m/Y', $order->createdAt) ?>
                                <br><span style="font-size:.75rem;"><?= date('H:i', $order->createdAt) ?></span>
                            </td>
                            <td>
                                <?php if ($order->status->value === 'DELIVERED'): ?>
                                    <button
                                        class="btn btn-ghost btn-sm btn-resend"
                                        data-order-id="<?= (int) $order->id ?>"
                                    ><?= icon('send','icon icon-sm') ?> Reenviar</button>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);font-size:.8rem;">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

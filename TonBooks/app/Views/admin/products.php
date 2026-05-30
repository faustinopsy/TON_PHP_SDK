<?php
/** @var \TonBooks\Models\Book[] $books */
$created = isset($_GET['created']);
$updated = isset($_GET['updated']);
$deleted = isset($_GET['deleted']);
?>

<div class="page-header" style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
    <div>
        <h1 class="page-title">Produtos</h1>
        <p class="page-subtitle"><?= count($books) ?> ebook<?= count($books) !== 1 ? 's' : '' ?> no catálogo</p>
    </div>
    <a href="/admin/products/new" class="btn btn-primary">
        + Novo produto
    </a>
</div>

<?php if ($created): ?>
    <div class="alert alert-success" style="margin-bottom:var(--space-lg);">Produto criado com sucesso.</div>
<?php elseif ($updated): ?>
    <div class="alert alert-success" style="margin-bottom:var(--space-lg);">Produto atualizado com sucesso.</div>
<?php elseif ($deleted): ?>
    <div class="alert alert-warning" style="margin-bottom:var(--space-lg);">Produto removido do catálogo.</div>
<?php endif; ?>

<?php if (empty($books)): ?>
    <div class="card" style="text-align:center;padding:var(--space-3xl);">
        <div style="font-size:2.5rem;margin-bottom:var(--space-md);color:var(--text-muted);"><?= icon('book','icon icon-2xl') ?></div>
        <p style="color:var(--text-muted);margin-bottom:var(--space-lg);">Nenhum produto no catálogo ainda.</p>
        <a href="/admin/products/new" class="btn btn-primary">Criar primeiro produto</a>
    </div>
<?php else: ?>
    <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-wrap">
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Capa</th>
                        <th>Título</th>
                        <th>Preço</th>
                        <th>Páginas</th>
                        <th>Arquivo PDF</th>
                        <th>Tópicos</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                        <tr>
                            <td>
                                <div style="width:36px;height:36px;border-radius:var(--radius-sm);background:linear-gradient(135deg,<?= htmlspecialchars($book->coverColor) ?>88,<?= htmlspecialchars($book->coverColor) ?>cc);display:flex;align-items:center;justify-content:center;font-size:1.2rem;">
                                    <?= icon('book','icon icon-sm') ?>
                                </div>
                            </td>
                            <td>
                                <strong style="color:var(--text-primary);"><?= htmlspecialchars($book->title) ?></strong>
                                <?php if ($book->subtitle): ?>
                                    <br><span style="font-size:.8rem;color:var(--text-muted);"><?= htmlspecialchars($book->subtitle) ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight:700;color:var(--ton-blue-light);font-family:var(--font-head);">
                                US$ <?= number_format($book->priceUsd, 2) ?>
                            </td>
                            <td style="color:var(--text-muted);"><?= $book->pages ?>p</td>
                            <td class="td-mono" style="font-size:.78rem;"><?= htmlspecialchars($book->file) ?></td>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:3px;">
                                    <?php foreach (array_slice($book->topics, 0, 3) as $topic): ?>
                                        <span class="badge badge-ton"><?= htmlspecialchars($topic) ?></span>
                                    <?php endforeach; ?>
                                    <?php if (count($book->topics) > 3): ?>
                                        <span class="badge badge-muted">+<?= count($book->topics) - 3 ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="white-space:nowrap;">
                                <a href="/admin/products/<?= htmlspecialchars($book->id) ?>/edit"
                                   class="btn btn-ghost btn-sm">
                                    Editar
                                </a>
                                <form action="/admin/products/<?= htmlspecialchars($book->id) ?>/delete"
                                      method="POST"
                                      style="display:inline;"
                                      onsubmit="return confirm('Remover \'<?= htmlspecialchars(addslashes($book->title)) ?>\' do catálogo?')">
                                    <button type="submit" class="btn btn-sm"
                                            style="background:var(--danger-bg);color:var(--danger);border:1px solid rgba(248,113,113,.3);">
                                        Remover
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="alert alert-info" style="margin-top:var(--space-lg);">
        Os arquivos PDF devem estar em <code style="font-family:var(--font-mono);background:rgba(0,0,0,.2);padding:1px 6px;border-radius:4px;">storage/ebooks/</code> para que o download funcione.
    </div>
<?php endif; ?>

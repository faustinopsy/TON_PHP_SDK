<?php
/** @var array<array{book: ?\TonBooks\Models\Book, entry: \TonBooks\Models\UserLibrary, token: ?\TonBooks\Models\DownloadToken, can_download: bool}> $entries */
/** @var \TonBooks\Core\Session $session */
?>
<div class="container">

    <div class="page-header">
        <h1 class="page-title">Minha Biblioteca</h1>
        <p class="page-subtitle">
            <?php if (!empty($entries)): ?>
                <?= count($entries) ?> ebook<?= count($entries) > 1 ? 's' : '' ?> disponível<?= count($entries) > 1 ? 'is' : '' ?> para download.
            <?php elseif ($session->get('user_id')): ?>
                Nenhum ebook comprado ainda.
            <?php else: ?>
                Informe seu endereço TON no topo para ver seus ebooks.
            <?php endif; ?>
        </p>
    </div>

    <?php if (empty($entries)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><?= icon('book', 'icon icon-2xl') ?></div>
            <?php if ($session->get('user_id')): ?>
                <h2>Nenhum ebook ainda</h2>
                <p>Acesse a <a href="/">vitrine</a> e faça sua primeira compra em TON.</p>
            <?php else: ?>
                <h2>Identifique-se para continuar</h2>
                <p>Cole seu endereço TON no campo do topo da página.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="library-grid">
            <?php foreach ($entries as $item):
                $book  = $item['book'];
                $entry = $item['entry'];
                $token = $item['token'];
                $canDl = $item['can_download'];
                $color = $book?->coverColor ?? '#0088cc';
            ?>
                <div class="library-item">

                    <div class="library-item-cover" style="background: linear-gradient(135deg, <?= htmlspecialchars($color) ?>88 0%, <?= htmlspecialchars($color) ?>cc 100%);">
                        <span style="position:relative;z-index:1;color:#fff;"><?= icon('book','icon icon-xl') ?></span>
                    </div>

                    <div class="library-item-body">
                        <p class="library-item-title"><?= htmlspecialchars($book?->title ?? $entry->bookId) ?></p>
                        <p class="library-item-meta">Desbloqueado em <?= date('d/m/Y', $entry->unlockedAt) ?></p>

                        <?php if ($token && $canDl): ?>
                            <div class="library-download-info">
                                <?= icon('download','icon icon-sm') ?>
                                <strong><?= $token->maxDownloads - $token->downloadCount ?></strong>
                                download<?= ($token->maxDownloads - $token->downloadCount) !== 1 ? 's' : '' ?> restante<?= ($token->maxDownloads - $token->downloadCount) !== 1 ? 's' : '' ?>
                                &nbsp;·&nbsp; expira <?= date('d/m H:i', $token->expiresAt) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="library-item-actions">
                        <?php if ($token && $canDl): ?>
                            <a
                                href="/download/<?= htmlspecialchars($token->token) ?>"
                                class="btn btn-success btn-full"
                            >
                                <?= icon('download','icon icon-sm') ?> Baixar PDF
                            </a>
                        <?php else: ?>
                            <button
                                class="btn btn-ghost btn-full btn-regenerate"
                                data-book-id="<?= htmlspecialchars($entry->bookId) ?>"
                                id="btn-regen-<?= htmlspecialchars($entry->bookId) ?>"
                            >
                                <?= icon('refresh','icon icon-sm') ?> Gerar novo link de download
                            </button>
                        <?php endif; ?>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<div class="toast-container" id="toast-container"></div>

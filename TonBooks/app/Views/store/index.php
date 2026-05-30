<?php
/** @var \TonBooks\Models\Book[] $books */
/** @var string[] $ownedIds */
/** @var \TonBooks\Core\Session $session */
?>
<div class="container">

    <!-- Hero -->
    <div class="store-hero">
        <h1 class="page-title">Ebooks com pagamento TON</h1>
        <p class="store-hero-sub">
            Compre com sua carteira TON — sem cadastro, sem senha.<br>
            Seus ebooks ficam na sua biblioteca para sempre.
        </p>
        <div class="store-hero-chips">
            <span class="hero-chip"><?= icon('lock','icon icon-sm') ?> Sem cadastro</span>
            <span class="hero-chip"><?= icon('zap','icon icon-sm') ?> Entrega imediata</span>
            <span class="hero-chip"><?= icon('infinity','icon icon-sm') ?> Acesso vitalício</span>
            <span class="hero-chip"><?= icon('ton','icon icon-sm') ?> Pagamento em TON</span>
        </div>
    </div>

    <?php if (empty($books)): ?>
        <div class="empty-state">
            <div class="empty-state-icon"><?= icon('book', 'icon icon-2xl') ?></div>
            <h2>Nenhum ebook disponível no momento</h2>
            <p>Volte em breve — novos títulos em breve.</p>
        </div>
    <?php else: ?>
        <div class="books-grid" id="books-grid">
            <?php foreach ($books as $book):
                $isOwned = in_array($book->id, $ownedIds ?? [], true);
            ?>
                <article class="book-card" data-book-id="<?= htmlspecialchars($book->id) ?>">

                    <div class="book-cover" style="background: linear-gradient(135deg, <?= htmlspecialchars($book->coverColor) ?>88 0%, <?= htmlspecialchars($book->coverColor) ?>cc 100%);">
                        <span class="book-cover-icon"><?= $book->coverEmoji() ?></span>
                    </div>

                    <div class="book-body">
                        <h2 class="book-title"><?= htmlspecialchars($book->title) ?></h2>
                        <p class="book-subtitle"><?= htmlspecialchars($book->subtitle) ?></p>
                        <p class="book-description"><?= htmlspecialchars($book->description) ?></p>

                        <div class="book-topics">
                            <?php foreach ($book->topics as $topic): ?>
                                <span class="book-topic"><?= htmlspecialchars($topic) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <div class="book-meta">
                            <span class="book-price">US$ <?= number_format($book->priceUsd, 2) ?></span>
                            <span class="book-pages"><?= $book->pages ?> páginas</span>
                        </div>
                    </div>

                    <div class="book-actions">
                        <?php if ($isOwned): ?>
                            <p class="book-owned">
                                <?= icon('check-circle','icon icon-sm') ?> Na sua biblioteca
                            </p>
                        <?php else: ?>
                            <button
                                class="btn btn-primary btn-full btn-add-cart"
                                id="btn-add-<?= htmlspecialchars($book->id) ?>"
                                data-book-id="<?= htmlspecialchars($book->id) ?>"
                                data-book-title="<?= htmlspecialchars($book->title) ?>"
                            >
                                + Adicionar ao carrinho
                            </button>
                        <?php endif; ?>
                    </div>

                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<div class="toast-container" id="toast-container"></div>

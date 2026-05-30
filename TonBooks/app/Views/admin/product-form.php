<?php
/** @var ?\TonBooks\Models\Book $book   null = criar, Book = editar */
/** @var array<string, string>  $errors */
/** @var array<string, mixed>   $old    valores anteriores ao erro de validação */
$isEdit = $book !== null;

// Helper: retorna valor do campo (prioridade: $old → $book → default)
$val = function(string $field, mixed $default = '') use ($book, $old): mixed {
    if (isset($old[$field])) return $old[$field];
    if ($book !== null) {
        return match($field) {
            'title'       => $book->title,
            'subtitle'    => $book->subtitle,
            'description' => $book->description,
            'price_usd'   => $book->priceUsd,
            'pages'       => $book->pages,
            'file'        => $book->file,
            'cover_color' => $book->coverColor,
            'topics'      => implode(', ', $book->topics),
            default       => $default,
        };
    }
    return $default;
};

$actionUrl = $isEdit
    ? '/admin/products/' . htmlspecialchars($book->id)
    : '/admin/products';
?>

<div class="page-header">
    <h1 class="page-title"><?= $isEdit ? 'Editar produto' : 'Novo produto' ?></h1>
    <p class="page-subtitle">
        <a href="/admin/products" style="color:var(--text-muted);">← Voltar ao catálogo</a>
    </p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom:var(--space-lg);">
        Corrija os campos destacados antes de salvar.
    </div>
<?php endif; ?>

<form action="<?= $actionUrl ?>" method="POST">

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-lg);">

        <!-- Coluna esquerda -->
        <div style="display:flex;flex-direction:column;gap:var(--space-md);">

            <div class="card">
                <p class="section-title" style="margin-bottom:var(--space-md);">Informações básicas</p>

                <div class="form-group" style="margin-bottom:var(--space-md);">
                    <label class="form-label" for="f-title">
                        Título <span style="color:var(--danger);">*</span>
                    </label>
                    <input type="text" id="f-title" name="title" class="form-input <?= isset($errors['title']) ? 'form-input-error' : '' ?>"
                           value="<?= htmlspecialchars((string) $val('title')) ?>" required
                           placeholder="ex: Mastering TON Development">
                    <?php if (isset($errors['title'])): ?>
                        <span style="color:var(--danger);font-size:.8rem;"><?= htmlspecialchars($errors['title']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group" style="margin-bottom:var(--space-md);">
                    <label class="form-label" for="f-subtitle">Subtítulo</label>
                    <input type="text" id="f-subtitle" name="subtitle" class="form-input"
                           value="<?= htmlspecialchars((string) $val('subtitle')) ?>"
                           placeholder="ex: Do zero ao smart contract">
                </div>

                <div class="form-group">
                    <label class="form-label" for="f-description">Descrição</label>
                    <textarea id="f-description" name="description"
                              style="height:100px;resize:vertical;"
                              class="form-input"
                              placeholder="Descrição que aparece na vitrine..."><?= htmlspecialchars((string) $val('description')) ?></textarea>
                </div>
            </div>

            <div class="card">
                <p class="section-title" style="margin-bottom:var(--space-md);">Preço e arquivo</p>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-md);margin-bottom:var(--space-md);">
                    <div class="form-group">
                        <label class="form-label" for="f-price">
                            Preço (USD) <span style="color:var(--danger);">*</span>
                        </label>
                        <input type="number" id="f-price" name="price_usd"
                               class="form-input <?= isset($errors['price_usd']) ? 'form-input-error' : '' ?>"
                               value="<?= htmlspecialchars((string) $val('price_usd', '9.90')) ?>"
                               step="0.01" min="0.01" required placeholder="9.90">
                        <?php if (isset($errors['price_usd'])): ?>
                            <span style="color:var(--danger);font-size:.8rem;"><?= htmlspecialchars($errors['price_usd']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="f-pages">
                            Páginas <span style="color:var(--danger);">*</span>
                        </label>
                        <input type="number" id="f-pages" name="pages"
                               class="form-input <?= isset($errors['pages']) ? 'form-input-error' : '' ?>"
                               value="<?= htmlspecialchars((string) $val('pages', '100')) ?>"
                               min="1" required placeholder="150">
                        <?php if (isset($errors['pages'])): ?>
                            <span style="color:var(--danger);font-size:.8rem;"><?= htmlspecialchars($errors['pages']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="f-file">
                        Nome do arquivo PDF <span style="color:var(--danger);">*</span>
                    </label>
                    <input type="text" id="f-file" name="file"
                           class="form-input <?= isset($errors['file']) ? 'form-input-error' : '' ?>"
                           value="<?= htmlspecialchars((string) $val('file')) ?>"
                           placeholder="ex: meu-ebook.pdf">
                    <span style="font-size:.75rem;color:var(--text-muted);">
                        Coloque o PDF em <code style="font-family:var(--font-mono);">storage/ebooks/</code> com este nome exato.
                    </span>
                    <?php if (isset($errors['file'])): ?>
                        <span style="color:var(--danger);font-size:.8rem;"><?= htmlspecialchars($errors['file']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <!-- Coluna direita -->
        <div style="display:flex;flex-direction:column;gap:var(--space-md);">

            <div class="card">
                <p class="section-title" style="margin-bottom:var(--space-md);">Visual</p>

                <div class="form-group" style="margin-bottom:var(--space-md);">
                    <label class="form-label" for="f-color">Cor da capa</label>
                    <div style="display:flex;align-items:center;gap:var(--space-sm);">
                        <input type="color" id="f-color" name="cover_color"
                               value="<?= htmlspecialchars((string) $val('cover_color', '#0088cc')) ?>"
                               style="width:48px;height:40px;border:1px solid var(--border);border-radius:var(--radius-md);cursor:pointer;background:none;padding:3px;">
                        <input type="text" id="f-color-text"
                               value="<?= htmlspecialchars((string) $val('cover_color', '#0088cc')) ?>"
                               class="form-input"
                               style="width:120px;"
                               placeholder="#0088cc"
                               oninput="document.getElementById('f-color').value=this.value">
                        <div id="color-preview"
                             style="flex:1;height:40px;border-radius:var(--radius-md);background:linear-gradient(135deg,<?= htmlspecialchars((string) $val('cover_color', '#0088cc')) ?>88,<?= htmlspecialchars((string) $val('cover_color', '#0088cc')) ?>cc);display:flex;align-items:center;justify-content:center;font-size:1.2rem;color:#fff;">
                            <?= icon('book','icon icon-md') ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="f-topics">Tópicos <small style="font-weight:400;">(separados por vírgula)</small></label>
                    <input type="text" id="f-topics" name="topics" class="form-input"
                           value="<?= htmlspecialchars((string) $val('topics')) ?>"
                           placeholder="ex: PHP, TON, Blockchain, Web3">
                    <span style="font-size:.75rem;color:var(--text-muted);">Aparecem como tags na vitrine.</span>
                </div>
            </div>

            <!-- Preview do card -->
            <div class="card">
                <p class="section-title" style="margin-bottom:var(--space-md);">Preview do card</p>
                <div class="book-card" style="pointer-events:none;max-width:100%;">
                    <div id="prev-cover" class="book-cover"
                         style="background:linear-gradient(135deg,<?= htmlspecialchars((string) $val('cover_color', '#0088cc')) ?>88,<?= htmlspecialchars((string) $val('cover_color', '#0088cc')) ?>cc);">
                        <span class="book-cover-icon"><?= icon('book','icon icon-xl') ?></span>
                    </div>
                    <div class="book-body">
                        <p id="prev-title" class="book-title"><?= htmlspecialchars((string) $val('title', 'Título do ebook')) ?></p>
                        <p id="prev-sub" class="book-subtitle"><?= htmlspecialchars((string) $val('subtitle', 'Subtítulo')) ?></p>
                        <div class="book-meta">
                            <span id="prev-price" class="book-price">
                                US$ <?= number_format((float) $val('price_usd', 9.9), 2) ?>
                            </span>
                            <span id="prev-pages" class="book-pages">
                                <?= htmlspecialchars((string) $val('pages', '100')) ?>p
                            </span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Ações -->
    <div style="display:flex;gap:var(--space-md);margin-top:var(--space-xl);align-items:center;">
        <button type="submit" class="btn btn-primary btn-lg">
            <?= $isEdit ? 'Salvar alterações' : 'Criar produto' ?>
        </button>
        <a href="/admin/products" class="btn btn-ghost">Cancelar</a>
    </div>

</form>

<script>
// Preview ao vivo
const colorInput = document.getElementById('f-color');
const colorText  = document.getElementById('f-color-text');
const preview    = document.getElementById('color-preview');
const prevCover  = document.getElementById('prev-cover');

function updateColor(hex) {
    colorText.value = hex;
    preview.style.background  = `linear-gradient(135deg,${hex}88,${hex}cc)`;
    prevCover.style.background = `linear-gradient(135deg,${hex}88,${hex}cc)`;
}

colorInput.addEventListener('input', e => updateColor(e.target.value));
colorText.addEventListener('input',  e => {
    if (/^#[0-9a-fA-F]{6}$/.test(e.target.value)) {
        colorInput.value = e.target.value;
        updateColor(e.target.value);
    }
});

document.getElementById('f-title')?.addEventListener('input', e =>
    document.getElementById('prev-title').textContent = e.target.value || 'Título do ebook'
);
document.getElementById('f-subtitle')?.addEventListener('input', e =>
    document.getElementById('prev-sub').textContent = e.target.value || 'Subtítulo'
);
document.getElementById('f-price')?.addEventListener('input', e => {
    const v = parseFloat(e.target.value);
    document.getElementById('prev-price').textContent = 'US$ ' + (isNaN(v) ? '0.00' : v.toFixed(2));
});
document.getElementById('f-pages')?.addEventListener('input', e =>
    document.getElementById('prev-pages').textContent = (e.target.value || '0') + 'p'
);
</script>

<style>
.form-input-error { border-color: var(--danger) !important; box-shadow: 0 0 0 3px var(--danger-bg) !important; }
textarea.form-input { height: auto; padding: var(--space-sm) var(--space-md); }
@media (max-width: 768px) { form > div { grid-template-columns: 1fr !important; } }
</style>

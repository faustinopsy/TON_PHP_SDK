<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'TonBooks') ?></title>
    <meta name="description" content="<?= htmlspecialchars($description ?? 'TonBooks — Loja de ebooks com pagamento TON') ?>">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">

    <!-- CSS via Vite -->
    <?php
    use TonBooks\Core\AssetHelper;
    $appEnv = $_ENV['APP_ENV'] ?? 'production';
    $cssHref = $appEnv === 'development'
        ? 'http://localhost:5173/src/styles/app.css'
        : AssetHelper::url('styles/app.css');
    ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($cssHref) ?>">

    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
</head>
<body class="<?= htmlspecialchars($bodyClass ?? '') ?>">

    <?php
    include __DIR__ . '/partials/icons.php';
    include __DIR__ . '/partials/header.php';
    ?>

    <main id="app" class="app-main">
        <?php include $template; ?>
    </main>

    <footer class="app-footer">
        <div class="container">
            <p>TonBooks &copy; <?= date('Y') ?> — Pagamentos em <a href="https://ton.org" target="_blank" rel="noopener">TON</a></p>
        </div>
    </footer>

    <!-- JS via Vite -->
    <?php
    $jsPage = $page ?? 'store';
    $jsSrc  = $appEnv === 'development'
        ? "http://localhost:5173/src/pages/{$jsPage}.js"
        : AssetHelper::url("pages/{$jsPage}.js");
    ?>
    <script type="module" src="<?= htmlspecialchars($jsSrc) ?>"></script>

</body>
</html>

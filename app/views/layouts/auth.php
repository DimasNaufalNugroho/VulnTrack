<?php
use App\Core\Auth;

/**
 * Layout untuk halaman login (tanpa sidebar).
 * Variabel: $content, $pageTitle.
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(config('app.name')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('favicon.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="auth-body">
    <?= $content ?>
    <div class="toast-stack" id="toastStack" aria-live="polite"></div>
    <script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>

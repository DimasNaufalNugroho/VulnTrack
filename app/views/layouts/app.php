<?php
use App\Core\Auth;

/**
 * Layout utama aplikasi: sidebar + topbar + konten halaman.
 * Variabel yang tersedia: $content, $pageTitle, $pageScripts (daftar file js tambahan).
 */
$user = Auth::user();
$pageScripts = $pageScripts ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="VulnTrack - platform manajemen kerentanan aplikasi web untuk mendokumentasikan hasil penetration testing.">
    <title><?= e($pageTitle) ?> · <?= e(config('app.name')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('favicon.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <div class="sidebar-backdrop" id="sidebarBackdrop" hidden></div>

    <div class="main">
        <?php include __DIR__ . '/../partials/topbar.php'; ?>

        <main class="content">
            <?php include __DIR__ . '/../partials/flash.php'; ?>
            <?= $content ?>
        </main>

        <footer class="app-footer">
            <span><?= e(config('app.name')) ?> v1.0 · Web Application Vulnerability Management Platform</span>
            <span>Dibuat dengan PHP Native, MySQL &amp; JavaScript</span>
        </footer>
    </div>
</div>

<?php include __DIR__ . '/../partials/confirm_modal.php'; ?>

<div class="toast-stack" id="toastStack" aria-live="polite"></div>

<script src="<?= asset('js/app.js') ?>" defer></script>
<?php foreach ($pageScripts as $script): ?>
    <script src="<?= asset('js/' . $script) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>

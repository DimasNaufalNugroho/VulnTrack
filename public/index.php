<?php
declare(strict_types=1);

/**
 * Titik masuk (front controller) VulnTrack.
 * Semua request HTTP masuk ke sini, lalu diteruskan ke Router.
 */

// Dengan PHP built-in server (php -S localhost:8000 -t public public/index.php),
// file statis (css, js, gambar) langsung dilayani tanpa melewati router.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = __DIR__ . $path;
    if ($path !== '/' && is_file($file) && strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'php') {
        return false;
    }
}

require __DIR__ . '/../app/core/bootstrap.php';

$router = require __DIR__ . '/../app/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', current_path());

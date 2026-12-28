<?php
declare(strict_types=1);

/**
 * Bootstrap: titik awal setiap request.
 * Urutan: konstanta -> autoloader -> fungsi bantu -> sesi aman -> header keamanan.
 */

define('APP_ROOT', dirname(__DIR__));       // .../vulntrack/app
define('PROJECT_ROOT', dirname(APP_ROOT));  // .../vulntrack
define('DEBUG', true);                      // true = tampilkan pesan error detail (untuk development)

$GLOBALS['_config'] = require APP_ROOT . '/config/config.php';

date_default_timezone_set('Asia/Jakarta');
mb_internal_encoding('UTF-8');

error_reporting(E_ALL);
ini_set('display_errors', DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// --- Autoloader sederhana: App\Core\Database -> app/core/Database.php ---
// Nama folder ditulis huruf kecil agar cocok di Linux/macOS (case-sensitive).
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, 4));
    $file = APP_ROOT . '/' . strtolower(dirname($relative)) . '/' . basename($relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require_once __DIR__ . '/helpers.php';

// --- Sesi dengan pengaturan aman ---
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');       // tolak ID sesi yang tidak dibuat server
    ini_set('session.use_only_cookies', '1');      // ID sesi hanya lewat cookie
    ini_set('session.cookie_httponly', '1');       // JavaScript tidak bisa membaca cookie sesi
    ini_set('session.cookie_samesite', 'Lax');     // cookie tidak dikirim pada request lintas situs
    ini_set('session.cookie_secure', $isHttps ? '1' : '0');
    ini_set('session.gc_maxlifetime', (string) config('app.session_lifetime'));

    session_name('vulntrack_sid');
    session_start();
}

// --- Header keamanan untuk semua respons HTML ---
if (PHP_SAPI !== 'cli') {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
}

// --- Penanganan kesalahan yang belum tertangani ---
set_exception_handler(static function (Throwable $e): void {
    if (!headers_sent()) {
        http_response_code(500);
    }
    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (DEBUG) {
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Error</title>'
            . '<style>body{font-family:system-ui;background:#0a0f1e;color:#e6ecf8;padding:40px;line-height:1.6}'
            . 'pre{background:#131c33;padding:16px;border-radius:10px;overflow:auto}</style></head><body>'
            . '<h1>Terjadi Kesalahan</h1><p>Pesan berikut hanya muncul saat DEBUG = true.</p>'
            . '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre></body></html>';
    } else {
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Error 500</title></head>'
            . '<body style="font-family:system-ui;background:#0a0f1e;color:#e6ecf8;padding:40px">'
            . '<h1>500 - Terjadi kesalahan pada server</h1><p>Silakan coba beberapa saat lagi.</p></body></html>';
    }
    exit;
});

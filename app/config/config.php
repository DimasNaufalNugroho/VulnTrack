<?php
declare(strict_types=1);

/**
 * Konfigurasi utama VulnTrack.
 *
 * Sesuaikan bagian "db" dengan pengaturan MySQL di XAMPP Anda
 * (default XAMPP: user "root" tanpa kata sandi, port 3306).
 *
 * Nilai juga bisa ditimpa lewat environment variable (DB_HOST, DB_PORT,
 * DB_NAME, DB_USER, DB_PASS) tanpa mengubah file ini.
 */

return [
    'app' => [
        'name'             => 'VulnTrack',
        'tagline'          => 'Web Application Vulnerability Management Platform',

        // 'path'  : URL rapi, contoh http://localhost/vulntrack/public/targets  (butuh mod_rewrite)
        // 'query' : URL cadangan, contoh http://localhost/vulntrack/public/index.php?route=targets
        'url_mode'         => 'path',

        // Sesi otomatis berakhir setelah tidak ada aktivitas selama ini (detik).
        'session_lifetime' => 3600,
    ],

    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME') ?: 'vulntrack',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
];

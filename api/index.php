<?php

define('APP_BASE_URL', '');

// Pindahkan direktori kerja ke folder public agar path relative (CSS, JS, require) tetap berjalan
chdir(__DIR__ . '/../public');

chdir(__DIR__ . '/../public');
// Jalankan file utama aplikasi
require __DIR__ . '/../public/index.php';
<?php

// Pindahkan direktori kerja ke folder public agar path relative (CSS, JS, require) tetap berjalan
chdir(__DIR__ . '/../public');

// Jalankan file utama aplikasi
require __DIR__ . '/../public/index.php';
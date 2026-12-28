<?php
/**
 * Halaman ketika koneksi database gagal (tanpa layout karena sesi mungkin belum siap).
 * Variabel: $detail (pesan teknis, hanya saat DEBUG).
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Koneksi Database Gagal · VulnTrack</title>
    <style>
        body { font-family: system-ui, "Segoe UI", sans-serif; background: #070b17; color: #e6ecf8; margin: 0; padding: 40px 16px; line-height: 1.6; }
        .box { max-width: 640px; margin: 0 auto; background: #111a31; border: 1px solid rgba(148,163,184,.18); border-radius: 16px; padding: 32px; }
        h1 { margin: 0 0 8px; font-size: 22px; }
        p { color: #a9b7d3; }
        ol { color: #c8d3ea; }
        code, pre { background: #0b1226; border-radius: 8px; padding: 2px 8px; }
        pre { padding: 12px; overflow: auto; color: #fca5a5; }
    </style>
</head>
<body>
<div class="box">
    <h1>Koneksi ke database gagal</h1>
    <p>VulnTrack tidak dapat terhubung ke MySQL. Periksa hal berikut:</p>
    <ol>
        <li>Buka <strong>XAMPP Control Panel</strong>, pastikan modul <strong>MySQL</strong> sedang berjalan (hijau).</li>
        <li>Pastikan database <code>vulntrack</code> sudah diimpor melalui phpMyAdmin (file <code>database/vulntrack.sql</code>).</li>
        <li>Sesuaikan pengaturan di <code>app/config/config.php</code> (host, nama database, user, kata sandi).</li>
    </ol>
    <?php if ($detail !== ''): ?><pre><?= e($detail) ?></pre><?php endif; ?>
</div>
</body>
</html>

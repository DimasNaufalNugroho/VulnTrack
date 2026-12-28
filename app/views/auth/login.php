<?php
/**
 * Halaman login.
 * $pageTitle sudah diisi controller. Nilai identifier lama diambil dari old().
 */
$identifier = old('identifier');
?>
<div class="auth-wrap">
    <section class="auth-hero">
        <a class="brand" href="<?= url('/login') ?>">
            <span class="brand-mark"><?= icon('shield', 22) ?></span>
            <span class="brand-text"><strong>Vuln<span>Track</span></strong><small>Vulnerability Management</small></span>
        </a>

        <div class="auth-hero-body">
            <p class="auth-eyebrow">Portfolio Project · Cybersecurity</p>
            <h1>Dokumentasikan setiap temuan keamanan dengan rapi.</h1>
            <p class="auth-lead">VulnTrack membantu pentester mencatat kerentanan aplikasi web, menghitung skor CVSS v3.1, memantau status perbaikan, dan menyusun laporan pengujian dalam satu tempat.</p>

            <ul class="auth-features">
                <li><?= icon('target', 18) ?><span><strong>Target Management</strong>Kelola aplikasi yang diuji beserta lingkungannya</span></li>
                <li><?= icon('bug', 18) ?><span><strong>Vulnerability Tracking</strong>Catat temuan berdasarkan OWASP Top 10 2021</span></li>
                <li><?= icon('calculator', 18) ?><span><strong>CVSS v3.1 Calculator</strong>Skor risiko sesuai standar FIRST</span></li>
                <li><?= icon('report', 18) ?><span><strong>Security Reports</strong>Laporan pengujian yang dapat diekspor ke PDF</span></li>
            </ul>
        </div>

        <div class="auth-hero-foot">
            <div class="auth-stat"><strong>OWASP</strong><span>Top 10 2021</span></div>
            <div class="auth-stat"><strong>CVSS</strong><span>Version 3.1</span></div>
            <div class="auth-stat"><strong>PHP Native</strong><span>PDO &amp; MySQL</span></div>
        </div>
    </section>

    <section class="auth-panel">
        <?php include __DIR__ . '/../partials/flash.php'; ?>
        <div class="auth-card">
            <span class="auth-card-icon"><?= icon('lock', 22) ?></span>
            <h2>Selamat Datang Kembali</h2>
            <p class="auth-sub">Masuk untuk mengelola temuan keamanan aplikasi web Anda.</p>

            <form method="POST" action="<?= url('/login') ?>" novalidate>
                <?= csrf_field() ?>
                <div class="form-group<?= form_has_error('identifier') ? ' has-error' : '' ?>">
                    <label class="form-label" for="identifier">Username atau Email</label>
                    <div class="input-with-icon">
                        <?= icon('user', 18) ?>
                        <input type="text" id="identifier" name="identifier" value="<?= e($identifier) ?>" class="form-control" autocomplete="username" autofocus required>
                    </div>
                    <?= form_error('identifier') ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Kata Sandi</label>
                    <div class="input-with-icon">
                        <?= icon('lock', 18) ?>
                        <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Tampilkan kata sandi"><?= icon('eye', 18) ?></button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Masuk ke Dashboard</button>
            </form>

            <p class="auth-hint">Akun bawaan: <code>admin</code> / kata sandi <code>Admin123!</code> (hanya untuk pertama kali, segera ganti setelah masuk).</p>
        </div>
        <p class="auth-copy">© <?= date('Y') ?> VulnTrack · Proyek portofolio untuk pemula Cybersecurity</p>
    </section>
</div>

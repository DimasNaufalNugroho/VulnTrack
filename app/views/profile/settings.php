<?php
/**
 * Profile Settings: ringkasan akun, formulir profil (nama, username, email, warna avatar),
 * formulir ubah kata sandi, informasi sesi, dan temuan terbaru milik pengguna.
 *
 * Variabel: $user (baris users), $stats (targets/vulnerabilities/reports), $recent (temuan terbaru), $colors (daftar warna avatar).
 */
use App\Core\Auth;

$title = 'Profile Settings';
$subtitle = 'Kelola data akun, warna avatar, dan kata sandi Anda.';
$val = static fn (string $key): string => e((string) old($key, $user[$key] ?? ''));
$checked = static fn (string $color): string => (string) old('avatar_color', $user['avatar_color'] ?? '') === $color ? ' checked' : '';
$lifetime = (int) config('session.session_lifetime', 3600);
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>

<div class="profile-grid">
    <div class="stack-col">
        <section class="card profile-card">
            <?= avatar_tag((string) ($user['name'] ?? ''), (string) old('avatar_color', $user['avatar_color'] ?? '#6366f1'), 'lg') ?>
            <h3><?= e($user['name'] ?? '-') ?></h3>
            <p class="profile-email"><?= e($user['email'] ?? '-') ?></p>
            <div class="profile-stats">
                <div class="pstat"><strong><?= (int) ($stats['targets'] ?? 0) ?></strong><span>Target</span></div>
                <div class="pstat"><strong><?= (int) ($stats['vulnerabilities'] ?? 0) ?></strong><span>Temuan</span></div>
                <div class="pstat"><strong><?= (int) ($stats['reports'] ?? 0) ?></strong><span>Laporan</span></div>
            </div>
        </section>

        <section class="card">
            <header class="card-header"><div><h3>Informasi Akun</h3></div></header>
            <div class="card-body">
                <dl class="session-box">
                    <div><dt>Username</dt><dd><?= e($user['username'] ?? '-') ?></dd></div>
                    <div><dt>Email</dt><dd><?= e($user['email'] ?? '-') ?></dd></div>
                    <div><dt>Terakhir login</dt><dd><?= e(format_date_long(is_string($user['last_login_at'] ?? null) ? $user['last_login_at'] : null)) ?></dd></div>
                    <div><dt>Bergabung sejak</dt><dd><?= e(format_date_long(is_string($user['created_at'] ?? null) ? $user['created_at'] : null)) ?></dd></div>
                    <div><dt>Kata sandi</dt><dd>Tersimpan sebagai hash bcrypt</dd></div>
                    <div><dt>Sesi berakhir</dt><dd><?= $lifetime >= 3600 ? ($lifetime / 3600) . ' jam' : ceil($lifetime / 60) . ' menit' ?> tanpa aktivitas</dd></div>
                </dl>
            </div>
        </section>
    </div>

    <div class="stack-col">
        <form method="POST" action="<?= url('/profile') ?>" class="card form-card" novalidate>
            <?= csrf_field() ?>
            <header class="card-header">
                <div>
                    <h3>Data Profil</h3>
                    <p class="card-sub">Nama dan warna avatar tampil di pojok kanan atas aplikasi.</p>
                </div>
            </header>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group span-2<?= form_has_error('name') ? ' has-error' : '' ?>">
                        <label class="form-label" for="name">Nama Lengkap <span class="req">*</span></label>
                        <input type="text" id="name" name="name" value="<?= $val('name') ?>" class="form-control" maxlength="100" required autofocus>
                        <?= form_error('name') ?>
                    </div>
                    <div class="form-group<?= form_has_error('username') ? ' has-error' : '' ?>">
                        <label class="form-label" for="username">Username <span class="req">*</span></label>
                        <input type="text" id="username" name="username" value="<?= $val('username') ?>" class="form-control" maxlength="50" required autocomplete="username">
                        <?= form_error('username') ?>
                    </div>
                    <div class="form-group<?= form_has_error('email') ? ' has-error' : '' ?>">
                        <label class="form-label" for="email">Email <span class="req">*</span></label>
                        <input type="email" id="email" name="email" value="<?= $val('email') ?>" class="form-control" maxlength="120" required autocomplete="email">
                        <?= form_error('email') ?>
                    </div>
                    <div class="form-group span-2<?= form_has_error('avatar_color') ? ' has-error' : '' ?>">
                        <span class="form-label">Warna Avatar <span class="req">*</span></span>
                        <div class="color-options">
                            <?php foreach ($colors as $color): ?>
                                <label class="color-option" title="<?= e($color) ?>">
                                    <input type="radio" name="avatar_color" value="<?= e($color) ?>"<?= $checked($color) ?>>
                                    <span style="background:<?= e($color) ?>"></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?= form_error('avatar_color') ?>
                    </div>
                </div>
                <div class="form-actions-bar">
                    <span class="form-hint">Perubahan langsung berlaku pada sesi ini.</span>
                    <button type="submit" class="btn btn-primary"><?= icon('check', 16) ?> Simpan Profil</button>
                </div>
            </div>
        </form>

        <form method="POST" action="<?= url('/profile/password') ?>" class="card form-card" novalidate>
            <?= csrf_field() ?>
            <header class="card-header">
                <div>
                    <h3>Ubah Kata Sandi</h3>
                    <p class="card-sub">Minimal 8 karakter. Kata sandi lama tetap diperlukan untuk konfirmasi.</p>
                </div>
            </header>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group span-2<?= form_has_error('current_password') ? ' has-error' : '' ?>">
                        <label class="form-label" for="current_password">Kata Sandi Saat Ini <span class="req">*</span></label>
                        <div class="password-field">
                            <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
                            <button type="button" class="password-toggle" data-password-toggle="current_password" aria-label="Tampilkan kata sandi"><?= icon('eye', 18) ?></button>
                        </div>
                        <?= form_error('current_password') ?>
                    </div>
                    <div class="form-group<?= form_has_error('new_password') ? ' has-error' : '' ?>">
                        <label class="form-label" for="new_password">Kata Sandi Baru <span class="req">*</span></label>
                        <div class="password-field">
                            <input type="password" id="new_password" name="new_password" class="form-control" minlength="8" required autocomplete="new-password">
                            <button type="button" class="password-toggle" data-password-toggle="new_password" aria-label="Tampilkan kata sandi"><?= icon('eye', 18) ?></button>
                        </div>
                        <?= form_error('new_password') ?>
                    </div>
                    <div class="form-group<?= form_has_error('new_password_confirmation') ? ' has-error' : '' ?>">
                        <label class="form-label" for="new_password_confirmation">Ulangi Kata Sandi Baru <span class="req">*</span></label>
                        <div class="password-field">
                            <input type="password" id="new_password_confirmation" name="new_password_confirmation" class="form-control" minlength="8" required autocomplete="new-password">
                            <button type="button" class="password-toggle" data-password-toggle="new_password_confirmation" aria-label="Tampilkan kata sandi"><?= icon('eye', 18) ?></button>
                        </div>
                        <?= form_error('new_password_confirmation') ?>
                    </div>
                </div>
                <div class="form-actions-bar">
                    <span class="form-hint">Setelah diubah, sesi lain tetap aktif sampai waktu sesinya habis.</span>
                    <button type="submit" class="btn btn-secondary"><?= icon('lock', 16) ?> Simpan Kata Sandi</button>
                </div>
            </div>
        </form>

        <section class="card">
            <header class="card-header">
                <div>
                    <h3>Temuan Terbaru Saya</h3>
                    <p class="card-sub">Lima kerentanan terakhir yang Anda catat.</p>
                </div>
            </header>
            <div class="card-body">
                <?php if ($recent === []): ?>
                    <p class="form-hint">Belum ada temuan yang Anda catat. Mulai dari menu <a href="<?= url('/vulnerabilities/create') ?>">Vulnerability Management</a>.</p>
                <?php else: ?>
                    <ul class="plain-list">
                        <?php foreach ($recent as $vuln): ?>
                            <li class="flex-between">
                                <div>
                                    <a class="cell-main" href="<?= url('/vulnerabilities/' . $vuln['id']) ?>"><?= e($vuln['title']) ?></a>
                                    <span class="cell-sub"><?= e($vuln['owasp_code'] ?? '') ?> - <?= e($vuln['target_name'] ?? '') ?></span>
                                </div>
                                <span class="badge sev-<?= e($vuln['severity']) ?>"><span class="dot"></span><?= severity_label((string) $vuln['severity']) ?> <?= e(number_format((float) $vuln['cvss_score'], 1)) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

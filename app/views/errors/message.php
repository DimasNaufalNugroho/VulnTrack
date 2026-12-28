<?php
/**
 * Halaman pesan kesalahan HTTP (404, 405, 419) dengan layout aplikasi.
 * Variabel: $code, $title, $message.
 */
$backUrl = in_array((int) $code, [404, 405], true) && auth_user() ? '/dashboard' : '/login';
?>
<div class="empty-state error-state">
    <span class="empty-icon"><?= icon('alert', 30) ?></span>
    <p class="error-code"><?= (int) $code ?></p>
    <h3><?= e($title) ?></h3>
    <p><?= e($message) ?></p>
    <div class="empty-action">
        <a class="btn btn-primary" href="<?= url($backUrl) ?>">Kembali ke Dashboard</a>
    </div>
</div>

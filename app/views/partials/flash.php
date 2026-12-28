<?php
/**
 * Pesan sekali-pakai (flash) dari sesi: success, error, warning, info.
 * JavaScript akan menyembunyikannya otomatis setelah beberapa detik.
 */
$flashTypes = ['success' => 'check', 'error' => 'alert', 'warning' => 'alert', 'info' => 'info'];
$flashTitles = ['success' => 'Berhasil', 'error' => 'Gagal', 'warning' => 'Perhatian', 'info' => 'Info'];

$flashMessages = [];
foreach ($flashTypes as $type => $flashIcon) {
    if ($message = flash($type)) {
        $flashMessages[] = ['type' => $type, 'icon' => $flashIcon, 'title' => $flashTitles[$type], 'message' => $message];
    }
}
?>
<?php if ($flashMessages): ?>
<div class="flash-stack">
    <?php foreach ($flashMessages as $flash): ?>
        <div class="flash flash-<?= e($flash['type']) ?>" role="alert">
            <span class="flash-icon"><?= icon($flash['icon'], 18) ?></span>
            <div>
                <strong><?= e($flash['title']) ?></strong>
                <p><?= e($flash['message']) ?></p>
            </div>
            <button type="button" class="flash-close" aria-label="Tutup"><?= icon('x', 16) ?></button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

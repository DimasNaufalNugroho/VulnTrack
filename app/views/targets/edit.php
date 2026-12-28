<?php
/** Halaman ubah target. */
$title = 'Ubah Target';
$subtitle = 'Perbarui informasi untuk target "' . $target['name'] . '".';
$actions = '<a class="btn btn-secondary" href="' . url('/targets/' . $target['id']) . '">' . icon('arrow-left', 16) . ' Kembali ke Detail</a>';
$action = url('/targets/' . $target['id']);
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>
<div class="form-layout">
    <?php include __DIR__ . '/_form.php'; ?>
    <aside class="card tips-card">
        <div class="card-body">
            <h3 class="tips-title"><?= icon('info', 18) ?> Informasi</h3>
            <dl class="info-list">
                <dt>Dibuat</dt><dd><?= e(format_date($target['created_at'])) ?></dd>
                <dt>Dibuat oleh</dt><dd><?= e($target['creator_name'] ?? '-') ?></dd>
                <dt>Terakhir diubah</dt><dd><?= e(format_date($target['updated_at'])) ?></dd>
            </dl>
        </div>
    </aside>
</div>

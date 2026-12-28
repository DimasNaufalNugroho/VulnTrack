<?php
/**
 * Kepala halaman: judul, keterangan, dan tombol aksi.
 * Variabel: $title, $subtitle, $actions (HTML tombol, boleh kosong).
 */
$actions = $actions ?? '';
$subtitle = $subtitle ?? '';
?>
<div class="page-header">
    <div>
        <h1><?= e($title) ?></h1>
        <?php if ($subtitle !== ''): ?><p><?= e($subtitle) ?></p><?php endif; ?>
    </div>
    <?php if ($actions !== ''): ?><div class="page-actions"><?= $actions ?></div><?php endif; ?>
</div>

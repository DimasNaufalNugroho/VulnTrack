<?php
/**
 * Tampilan saat belum ada data.
 * Variabel: $emptyIcon, $emptyTitle, $emptyText, $emptyAction (HTML, opsional).
 */
$emptyAction = $emptyAction ?? '';
$emptyIcon = $emptyIcon ?? 'box';
?>
<div class="empty-state">
    <span class="empty-icon"><?= icon($emptyIcon, 30) ?></span>
    <h3><?= e($emptyTitle) ?></h3>
    <p><?= e($emptyText) ?></p>
    <?php if ($emptyAction !== ''): ?><div class="empty-action"><?= $emptyAction ?></div><?php endif; ?>
</div>

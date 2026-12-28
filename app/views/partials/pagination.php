<?php
/**
 * Navigasi halaman (paginasi).
 * Variabel: $pagination = ['total', 'perPage', 'current', 'lastPage'], $baseUrl (path), $params (query string lainnya).
 */
$params = $params ?? [];
$baseUrl = $baseUrl ?? '/';
$lastPage = max(1, (int) $pagination['lastPage']);
$current = min(max(1, (int) $pagination['current']), $lastPage);
$from = $pagination['total'] > 0 ? ($current - 1) * $pagination['perPage'] + 1 : 0;
$to = min($pagination['total'], $current * $pagination['perPage']);

$window = range(max(1, $current - 2), min($lastPage, $current + 2));
?>
<div class="pagination">
    <p class="pagination-info">Menampilkan <strong><?= $from ?>-<?= $to ?></strong> dari <strong><?= (int) $pagination['total'] ?></strong> data</p>
    <?php if ($lastPage > 1): ?>
        <nav class="pagination-links" aria-label="Navigasi halaman">
            <a class="page-link<?= $current === 1 ? ' disabled' : '' ?>" href="<?= $current === 1 ? '#' : url($baseUrl, array_merge($params, ['page' => $current - 1])) ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
            <?php foreach ($window as $page): ?>
                <a class="page-link<?= $page === $current ? ' active' : '' ?>" href="<?= url($baseUrl, array_merge($params, ['page' => $page])) ?>"><?= $page ?></a>
            <?php endforeach; ?>
            <a class="page-link<?= $current === $lastPage ? ' disabled' : '' ?>" href="<?= $current === $lastPage ? '#' : url($baseUrl, array_merge($params, ['page' => $current + 1])) ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
        </nav>
    <?php endif; ?>
</div>

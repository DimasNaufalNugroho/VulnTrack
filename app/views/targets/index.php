<?php
/**
 * Daftar target: pencarian, filter, urutan, tabel, dan paginasi.
 */
use App\Models\Target;

$totalTargets = (int) (Target::countByStatus()['active'] + Target::countByStatus()['archived']);

$title = 'Target Management';
$subtitle = 'Kelola aplikasi web yang menjadi objek pengujian keamanan (' . $totalTargets . ' target terdaftar).';
$actions = '<a class="btn btn-primary" href="' . url('/targets/create') . '">' . icon('plus', 16) . ' Tambah Target</a>';

$baseUrl = '/targets';
$params = ['q' => $filters['q'], 'environment' => $filters['environment'], 'status' => $filters['status'], 'sort' => $filters['sort']];
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>

<form method="GET" action="<?= url('/targets') ?>" class="toolbar">
    <div class="toolbar-search">
        <?= icon('search', 18) ?>
        <input type="search" name="q" value="<?= e($filters['q']) ?>" class="form-control" placeholder="Cari nama target atau URL..." aria-label="Cari target">
    </div>
    <div class="toolbar-field">
        <label for="environment">Environment</label>
        <select name="environment" id="environment" class="form-control" data-autosubmit>
            <option value="">Semua</option>
            <?php foreach (['production', 'staging', 'development'] as $env): ?>
                <option value="<?= $env ?>"<?= $filters['environment'] === $env ? ' selected' : '' ?>><?= environment_label($env) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="toolbar-field">
        <label for="status">Status</label>
        <select name="status" id="status" class="form-control" data-autosubmit>
            <option value="">Semua</option>
            <?php foreach (['active', 'archived'] as $option): ?>
                <option value="<?= $option ?>"<?= $filters['status'] === $option ? ' selected' : '' ?>><?= target_status_label($option) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="toolbar-field">
        <label for="sort">Urutkan</label>
        <select name="sort" id="sort" class="form-control" data-autosubmit>
            <option value="newest"<?= $filters['sort'] === 'newest' ? ' selected' : '' ?>>Terbaru</option>
            <option value="name"<?= $filters['sort'] === 'name' ? ' selected' : '' ?>>Nama (A-Z)</option>
            <option value="risk"<?= $filters['sort'] === 'risk' ? ' selected' : '' ?>>Risiko tertinggi</option>
        </select>
    </div>
    <div class="toolbar-actions">
        <?php if ($filters['q'] !== '' || $filters['environment'] !== '' || $filters['status'] !== ''): ?>
            <a class="btn btn-ghost btn-sm" href="<?= url('/targets') ?>"><?= icon('x', 14) ?> Reset</a>
        <?php endif; ?>
        <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
    </div>
</form>

<section class="card">
    <div class="table-wrap is-card">
        <table class="table">
            <thead>
                <tr>
                    <th>Target</th>
                    <th>Environment</th>
                    <th>Status</th>
                    <th>Kerentanan</th>
                    <th>Terbuka</th>
                    <th>Dibuat</th>
                    <th style="text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($targets) === 0): ?>
                    <tr>
                        <td colspan="7">
                            <?php
                            $emptyIcon = 'target';
                            $emptyTitle = 'Belum ada target';
                            $emptyText = $filters['q'] !== '' || $filters['environment'] !== '' || $filters['status'] !== ''
                                ? 'Tidak ada target yang cocok dengan filter. Coba ubah kata kunci atau reset filter.'
                                : 'Mulai dengan menambahkan aplikasi web yang akan diuji, lalu catat kerentanannya.';
                            $emptyAction = '<a class="btn btn-primary btn-sm" href="' . url('/targets/create') . '">' . icon('plus', 16) . ' Tambah Target Pertama</a>';
                            include __DIR__ . '/../partials/empty_state.php';
                            ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($targets as $target): ?>
                    <tr>
                        <td>
                            <a class="cell-main" href="<?= url('/targets/' . $target['id']) ?>"><?= e($target['name']) ?></a>
                            <span class="cell-sub mono"><?= e($target['url']) ?></span>
                        </td>
                        <td><?= environment_badge($target['environment']) ?></td>
                        <td><span class="badge tone-<?= e($target['status']) ?>"><span class="dot"></span><?= target_status_label($target['status']) ?></span></td>
                        <td><?= severity_mini([
                            'critical' => $target['vuln_critical'],
                            'high'     => $target['vuln_high'],
                            'medium'   => $target['vuln_medium'],
                            'low'      => $target['vuln_low'],
                            'info'     => $target['vuln_info'],
                        ]) ?></td>
                        <td class="num"><?= (int) $target['vuln_open'] > 0 ? '<strong>' . (int) $target['vuln_open'] . '</strong>' : '<span class="text-dim">0</span>' ?></td>
                        <td>
                            <?= e(format_date($target['created_at'])) ?>
                            <span class="cell-sub"><?= e($target['creator_name'] ?? '-') ?></span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a class="icon-btn" href="<?= url('/targets/' . $target['id']) ?>" title="Lihat detail" aria-label="Lihat detail"><?= icon('eye', 16) ?></a>
                                <a class="icon-btn" href="<?= url('/targets/' . $target['id'] . '/edit') ?>" title="Ubah" aria-label="Ubah"><?= icon('edit', 16) ?></a>
                                <form method="POST" action="<?= url('/targets/' . $target['id'] . '/delete') ?>" data-confirm="Target &quot;<?= e($target['name']) ?>&quot; beserta seluruh kerentanan dan laporannya akan dihapus permanen. Lanjutkan?" data-confirm-title="Hapus Target?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="icon-btn danger" title="Hapus" aria-label="Hapus target"><?= icon('trash', 16) ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php include __DIR__ . '/../partials/pagination.php'; ?>
</section>

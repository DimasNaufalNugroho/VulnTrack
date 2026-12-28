<?php
/**
 * Daftar kerentanan: pencarian, filter lengkap, urutan, tabel dengan ubah status cepat, paginasi.
 */
use App\Models\Vulnerability;

$statusCounts = Vulnerability::countByStatus();
$isFiltered = $filters['q'] !== '' || $filters['target_id'] !== '' || $filters['severity'] !== '' || $filters['status'] !== '' || $filters['owasp_category_id'] !== '';

$title = 'Vulnerability Management';
$subtitle = 'Semua temuan keamanan (' . (int) array_sum($statusCounts) . ' kerentanan, ' . (int) ($statusCounts['open'] + $statusCounts['in_progress']) . ' masih terbuka).';
$actions = '<a class="btn btn-primary" href="' . url('/vulnerabilities/create') . '">' . icon('plus', 16) . ' Catat Kerentanan</a>';

$baseUrl = '/vulnerabilities';
$params = array_diff_key($filters, ['page' => 1]);
$quickStatus = $filters['status'] !== '' ? $filters['status'] : '';
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>

<div class="severity-tabs">
    <a class="sev-tab<?= $filters['severity'] === '' ? ' active' : '' ?>" href="<?= url('/vulnerabilities', array_diff_key($params, ['severity' => 1, 'page' => 1])) ?>">Semua <strong><?= (int) array_sum($statusCounts) ?></strong></a>
    <?php foreach (Vulnerability::countBySeverity() as $level => $count): ?>
        <a class="sev-tab sev-tab-<?= $level ?><?= $filters['severity'] === $level ? ' active' : '' ?>" href="<?= url('/vulnerabilities', array_merge(array_diff_key($params, ['severity' => 1, 'page' => 1]), ['severity' => $level])) ?>">
            <span class="dot"></span><?= severity_label($level) ?> <strong><?= (int) $count ?></strong>
        </a>
    <?php endforeach; ?>
</div>

<form method="GET" action="<?= url('/vulnerabilities') ?>" class="toolbar">
    <div class="toolbar-search">
        <?= icon('search', 18) ?>
        <input type="search" name="q" value="<?= e($filters['q']) ?>" class="form-control" placeholder="Cari judul atau endpoint..." aria-label="Cari kerentanan">
    </div>
    <div class="toolbar-field">
        <label for="f_target">Target</label>
        <select name="target_id" id="f_target" class="form-control" data-autosubmit>
            <option value="">Semua target</option>
            <?php foreach ($targets as $id => $name): ?>
                <option value="<?= (int) $id ?>"<?= $filters['target_id'] === (string) $id ? ' selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="toolbar-field">
        <label for="f_owasp">OWASP</label>
        <select name="owasp_category_id" id="f_owasp" class="form-control" data-autosubmit>
            <option value="">Semua kategori</option>
            <?php foreach ($owaspList as $category): ?>
                <option value="<?= (int) $category['id'] ?>"<?= $filters['owasp_category_id'] === (string) $category['id'] ? ' selected' : '' ?>><?= e($category['code']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="toolbar-field">
        <label for="f_status">Status</label>
        <select name="status" id="f_status" class="form-control" data-autosubmit>
            <option value="">Semua status</option>
            <?php foreach (vuln_status_options() as $value => $label): ?>
                <option value="<?= $value ?>"<?= $filters['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="toolbar-field">
        <label for="f_sort">Urutkan</label>
        <select name="sort" id="f_sort" class="form-control" data-autosubmit>
            <option value="risk"<?= $filters['sort'] === 'risk' ? ' selected' : '' ?>>Risiko tertinggi</option>
            <option value="newest"<?= $filters['sort'] === 'newest' ? ' selected' : '' ?>>Terbaru ditemukan</option>
            <option value="oldest"<?= $filters['sort'] === 'oldest' ? ' selected' : '' ?>>Terlama ditemukan</option>
            <option value="title"<?= $filters['sort'] === 'title' ? ' selected' : '' ?>>Judul (A-Z)</option>
            <option value="target"<?= $filters['sort'] === 'target' ? ' selected' : '' ?>>Target (A-Z)</option>
            <option value="lowest"<?= $filters['sort'] === 'lowest' ? ' selected' : '' ?>>Risiko terendah</option>
        </select>
    </div>
    <div class="toolbar-actions">
        <?php if ($isFiltered): ?><a class="btn btn-ghost btn-sm" href="<?= url('/vulnerabilities') ?>"><?= icon('x', 14) ?> Reset</a><?php endif; ?>
        <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
    </div>
</form>

<section class="card">
    <div class="table-wrap is-card">
        <table class="table">
            <thead>
                <tr>
                    <th>Kerentanan</th>
                    <th>Target</th>
                    <th>OWASP</th>
                    <th>Tingkat</th>
                    <th>Status</th>
                    <th>Ditemukan</th>
                    <th style="text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($vulns) === 0): ?>
                    <tr>
                        <td colspan="7">
                            <?php
                            $emptyIcon = 'bug';
                            $emptyTitle = 'Belum ada kerentanan';
                            $emptyText = $isFiltered ? 'Tidak ada temuan yang cocok dengan filter. Coba ubah kata kunci atau reset filter.' : 'Catat temuan pertama Anda, atau gunakan Kalkulator CVSS untuk menghitung skor sebelum mendokumentasikannya.';
                            $emptyAction = '<a class="btn btn-primary btn-sm" href="' . url('/vulnerabilities/create') . '">' . icon('plus', 16) . ' Catat Kerentanan</a>';
                            include __DIR__ . '/../partials/empty_state.php';
                            ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($vulns as $vuln): ?>
                    <tr>
                        <td>
                            <a class="cell-main" href="<?= url('/vulnerabilities/' . $vuln['id']) ?>"><?= e($vuln['title']) ?></a>
                            <span class="cell-sub"><?= method_chip($vuln['http_method']) ?> <span class="mono"><?= e(str_limit($vuln['endpoint'], 48)) ?></span></span>
                        </td>
                        <td>
                            <a class="cell-link" href="<?= url('/targets/' . $vuln['target_id']) ?>"><?= e(str_limit($vuln['target_name'], 26)) ?></a>
                        </td>
                        <td><span class="mono owasp-code"><?= e($vuln['owasp_code']) ?></span></td>
                        <td><?= severity_badge($vuln['severity'], (float) $vuln['cvss_score']) ?></td>
                        <td class="table-status">
                            <form method="POST" action="<?= url('/vulnerabilities/' . $vuln['id'] . '/status') ?>" class="status-form">
                                <?= csrf_field() ?>
                                <select name="status" class="form-control status-select status-<?= e($vuln['status']) ?>" data-autosubmit aria-label="Ubah status perbaikan">
                                    <?php foreach (vuln_status_options() as $value => $label): ?>
                                        <option value="<?= $value ?>"<?= $vuln['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td><?= e(format_date($vuln['discovered_at'])) ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="icon-btn" href="<?= url('/vulnerabilities/' . $vuln['id']) ?>" title="Lihat detail" aria-label="Lihat detail"><?= icon('eye', 16) ?></a>
                                <a class="icon-btn" href="<?= url('/vulnerabilities/' . $vuln['id'] . '/edit') ?>" title="Ubah" aria-label="Ubah"><?= icon('edit', 16) ?></a>
                                <form method="POST" action="<?= url('/vulnerabilities/' . $vuln['id'] . '/delete') ?>" data-confirm="Kerentanan &quot;<?= e($vuln['title']) ?>&quot; akan dihapus permanen. Lanjutkan?" data-confirm-title="Hapus Kerentanan?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="icon-btn danger" title="Hapus" aria-label="Hapus kerentanan"><?= icon('trash', 16) ?></button>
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

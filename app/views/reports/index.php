<?php
/**
 * Daftar laporan: pencarian, filter jenis, tabel, dan paginasi.
 */
use App\Models\Report;

$isFiltered = $filters['q'] !== '' || $filters['type'] !== '';
$title = 'Security Reports';
$subtitle = 'Laporan pengujian keamanan per target (' . (int) $pagination['total'] . ' laporan). Setiap laporan dapat diunduh sebagai PDF.';
$actions = '<a class="btn btn-primary" href="' . url('/reports/create') . '">' . icon('plus', 16) . ' Buat Laporan</a>';

$baseUrl = '/reports';
$params = array_diff_key($filters, ['page' => 1]);
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>

<form method="GET" action="<?= url('/reports') ?>" class="toolbar">
    <div class="toolbar-search">
        <?= icon('search', 18) ?>
        <input type="search" name="q" value="<?= e($filters['q']) ?>" class="form-control" placeholder="Cari judul, nomor laporan, atau target..." aria-label="Cari laporan">
    </div>
    <div class="toolbar-field">
        <label for="f_type">Jenis</label>
        <select name="type" id="f_type" class="form-control" data-autosubmit>
            <option value="">Semua jenis</option>
            <?php foreach (Report::TYPES as $type): ?>
                <option value="<?= $type ?>"<?= $filters['type'] === $type ? ' selected' : '' ?>><?= e(report_type_label($type)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="toolbar-actions">
        <?php if ($isFiltered): ?><a class="btn btn-ghost btn-sm" href="<?= url('/reports') ?>"><?= icon('x', 14) ?> Reset</a><?php endif; ?>
        <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
    </div>
</form>

<section class="card">
    <div class="table-wrap is-card">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Laporan</th>
                    <th>Judul</th>
                    <th>Target</th>
                    <th>Periode</th>
                    <th>Penyusun</th>
                    <th style="text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($reports) === 0): ?>
                    <tr>
                        <td colspan="6">
                            <?php
                            $emptyIcon = 'report';
                            $emptyTitle = 'Belum ada laporan';
                            $emptyText = $isFiltered ? 'Tidak ada laporan yang cocok dengan pencarian. Coba kata kunci lain atau reset filter.' : 'Buat laporan pertama Anda dari temuan yang sudah dicatat, lalu unduh dalam format PDF.';
                            $emptyAction = '<a class="btn btn-primary btn-sm" href="' . url('/reports/create') . '">' . icon('plus', 16) . ' Buat Laporan</a>';
                            include __DIR__ . '/../partials/empty_state.php';
                            ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($reports as $report): ?>
                    <tr>
                        <td>
                            <a class="cell-main mono" href="<?= url('/reports/' . $report['id']) ?>"><?= e($report['report_no']) ?></a>
                            <span class="cell-sub"><span class="badge tone-report"><?= e(report_type_label((string) $report['report_type'])) ?></span></span>
                        </td>
                        <td>
                            <a class="cell-main" href="<?= url('/reports/' . $report['id']) ?>"><?= e($report['title']) ?></a>
                            <span class="cell-sub"><?= (int) $report['vuln_total'] ?> temuan dimuat</span>
                        </td>
                        <td>
                            <a class="cell-link" href="<?= url('/targets/' . $report['target_id']) ?>"><?= e(str_limit($report['target_name'], 30)) ?></a>
                        </td>
                        <td>
                            <?= e(format_date($report['period_start'])) ?>
                            <span class="cell-sub">s.d. <?= e(format_date($report['period_end'])) ?></span>
                        </td>
                        <td>
                            <?= e($report['author_name'] ?? '-') ?>
                            <span class="cell-sub"><?= e(format_date($report['created_at'])) ?></span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a class="icon-btn" href="<?= url('/reports/' . $report['id']) ?>" title="Lihat laporan" aria-label="Lihat laporan"><?= icon('eye', 16) ?></a>
                                <a class="icon-btn" href="<?= url('/reports/' . $report['id'] . '/pdf') ?>" title="Unduh PDF" aria-label="Unduh PDF"><?= icon('download', 16) ?></a>
                                <a class="icon-btn" href="<?= url('/reports/' . $report['id'] . '/edit') ?>" title="Ubah" aria-label="Ubah laporan"><?= icon('edit', 16) ?></a>
                                <form method="POST" action="<?= url('/reports/' . $report['id'] . '/delete') ?>" data-confirm="Laporan <?= e($report['report_no']) ?> akan dihapus permanen. Lanjutkan?" data-confirm-title="Hapus Laporan?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="icon-btn danger" title="Hapus" aria-label="Hapus laporan"><?= icon('trash', 16) ?></button>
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

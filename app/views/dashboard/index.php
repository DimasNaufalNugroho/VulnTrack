<?php
/**
 * Dashboard utama.
 * Semua angka berasal dari database (dihitung di DashboardController).
 */
use App\Core\Auth;

$greeting = match (true) {
    (int) date('G') < 11 => 'Selamat pagi',
    (int) date('G') < 15 => 'Selamat siang',
    (int) date('G') < 19 => 'Selamat sore',
    default              => 'Selamat malam',
};
$firstName = explode(' ', trim($user['name']))[0];
$days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$today = $days[(int) date('w')] . ', ' . date('j') . ' ' . $months[(int) date('n')] . ' ' . date('Y');
$sevLink = ['critical' => 'critical', 'high' => 'high', 'medium' => 'medium', 'low' => 'low', 'info' => 'info'];

$title = 'Dashboard';
$subtitle = $greeting . ', ' . $firstName . '. ' . $today . ' — ringkasan kondisi keamanan aplikasi web Anda.';
$actions = '<a class="btn btn-secondary" href="' . url('/reports/create') . '">' . icon('report', 16) . ' Buat Laporan</a>'
    . '<a class="btn btn-primary" href="' . url('/vulnerabilities/create') . '">' . icon('plus', 16) . ' Catat Temuan</a>';
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>

<div class="stat-grid">
    <article class="stat-card">
        <span class="stat-icon tone-blue"><?= icon('target', 22) ?></span>
        <div class="stat-body">
            <p class="stat-label">Total Target</p>
            <p class="stat-value"><?= (int) ($targetCounts['active'] + $targetCounts['archived']) ?></p>
            <p class="stat-foot"><?= (int) $targetCounts['active'] ?> aktif · <?= (int) $targetCounts['archived'] ?> diarsipkan</p>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon tone-red"><?= icon('bug', 22) ?></span>
        <div class="stat-body">
            <p class="stat-label">Kerentanan Terbuka</p>
            <p class="stat-value"><?= (int) $openCount ?></p>
            <p class="stat-foot"><span class="text-danger"><?= (int) $openHighRisk ?> critical/high</span> perlu ditangani</p>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon tone-green"><?= icon('check', 22) ?></span>
        <div class="stat-body">
            <p class="stat-label">Sudah Diperbaiki</p>
            <p class="stat-value"><?= (int) $fixedCount ?></p>
            <p class="stat-foot"><span class="up"><?= (int) $fixedRate ?>%</span> dari <?= (int) $vulnTotal ?> temuan</p>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon tone-purple"><?= icon('report', 22) ?></span>
        <div class="stat-body">
            <p class="stat-label">Laporan Keamanan</p>
            <p class="stat-value"><?= (int) $reportCount ?></p>
            <p class="stat-foot"><?= (int) $reportsMonth ?> laporan dibuat bulan ini</p>
        </div>
    </article>
</div>

<div class="grid grid-main-side mt-24">
    <section class="card">
        <header class="card-header">
            <div>
                <h2>Tren Temuan &amp; Perbaikan</h2>
                <p class="card-sub">Enam bulan terakhir: temuan baru vs. temuan yang sudah diperbaiki</p>
            </div>
            <div class="chart-legend" style="margin-top:0">
                <span class="legend-item"><span class="legend-dot" style="background:#8b5cf6"></span>Temuan baru</span>
                <span class="legend-item"><span class="legend-dot" style="background:#22c55e"></span>Diperbaiki</span>
            </div>
        </header>
        <div class="card-body">
            <?= $trendChart ?>
        </div>
    </section>

    <section class="card">
        <header class="card-header">
            <div>
                <h2>Tingkat Keparahan</h2>
                <p class="card-sub">Sebaran <?= (int) $vulnTotal ?> kerentanan berdasarkan skor CVSS</p>
            </div>
        </header>
        <div class="card-body">
            <div class="donut-layout">
                <?= $donutChart ?>
                <ul class="donut-legend">
                    <?php foreach ($donutData as $segment): ?>
                        <li>
                            <a class="legend-link" href="<?= url('/vulnerabilities', ['severity' => $segment['key']]) ?>">
                                <span class="legend-dot" style="background:<?= e($segment['color']) ?>"></span>
                                <span class="legend-name"><?= e($segment['label']) ?></span>
                                <strong><?= (int) $segment['value'] ?></strong>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <p class="text-dim text-sm mt-16">Rata-rata skor CVSS seluruh temuan: <strong class="text-muted"><?= e(number_format($avgScore, 1)) ?></strong> / 10</p>
        </div>
    </section>
</div>

<div class="grid grid-2 mt-24">
    <section class="card">
        <header class="card-header">
            <div>
                <h2>Kategori OWASP Top 10</h2>
                <p class="card-sub">Jumlah temuan per kategori OWASP 2021</p>
            </div>
            <div class="card-actions"><a class="btn btn-secondary btn-sm" href="<?= url('/vulnerabilities') ?>">Lihat Semua</a></div>
        </header>
        <div class="card-body">
            <?= $owaspChart ?>
        </div>
    </section>

    <section class="card">
        <header class="card-header">
            <div>
                <h2>Target Paling Berisiko</h2>
                <p class="card-sub">Target aktif dengan temuan critical/high terbanyak</p>
            </div>
            <div class="card-actions"><a class="btn btn-secondary btn-sm" href="<?= url('/targets') ?>">Semua Target</a></div>
        </header>
        <div class="card-body">
            <?php if (count($topTargets) === 0): ?>
                <?php $emptyIcon = 'target'; $emptyTitle = 'Belum ada target'; $emptyText = 'Tambahkan target pengujian terlebih dahulu untuk melihat peringkat risiko di sini.'; $emptyAction = '<a class="btn btn-primary btn-sm" href="' . url('/targets/create') . '">' . icon('plus', 16) . ' Tambah Target</a>'; ?>
                <?php include __DIR__ . '/../partials/empty_state.php'; ?>
            <?php else: ?>
                <ol class="risk-list">
                    <?php foreach ($topTargets as $i => $target): ?>
                        <li class="risk-item">
                            <span class="risk-rank"><?= $i + 1 ?></span>
                            <div class="risk-info">
                                <a class="risk-name" href="<?= url('/targets/' . $target['id']) ?>"><?= e($target['name']) ?></a>
                                <small><?= e($target['url']) ?></small>
                            </div>
                            <?php if ((int) $target['vuln_total'] === 0): ?>
                                <span class="badge tone-active"><span class="dot"></span>Bersih</span>
                            <?php else: ?>
                                <span class="risk-counts">
                                    <?php if ((int) $target['vuln_critical'] > 0): ?><span class="badge sev-critical"><span class="dot"></span><?= (int) $target['vuln_critical'] ?> critical</span><?php endif; ?>
                                    <?php if ((int) $target['vuln_high'] > 0): ?><span class="badge sev-high"><span class="dot"></span><?= (int) $target['vuln_high'] ?> high</span><?php endif; ?>
                                    <?php if ((int) $target['vuln_critical'] + (int) $target['vuln_high'] === 0): ?><span class="badge sev-medium"><span class="dot"></span><?= (int) $target['vuln_total'] ?> temuan</span><?php endif; ?>
                                </span>
                                <span class="risk-open"><?= (int) $target['vuln_open'] ?> terbuka</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
    </section>
</div>

<div class="grid grid-2 mt-24">
    <section class="card" id="activity">
        <header class="card-header">
            <div>
                <h2>Aktivitas Terbaru</h2>
                <p class="card-sub">Catatan tindakan pengguna di VulnTrack</p>
            </div>
        </header>
        <div class="card-body">
            <?php if (count($activities) === 0): ?>
                <p class="text-muted text-sm">Belum ada aktivitas tercatat.</p>
            <?php else: ?>
                <ul class="activity-list">
                    <?php foreach ($activities as $activity): ?>
                        <li>
                            <span class="activity-icon act-<?= e($activity['action']) ?>"><?= icon(activity_icon($activity['action']), 15) ?></span>
                            <span class="activity-text">
                                <?php if (!empty($activity['user_name'])): ?>
                                    <span class="activity-user"><?= avatar_tag($activity['user_name'], $activity['user_color'] ?? '#6366f1', 'sm') ?><?= e($activity['user_name']) ?></span>
                                <?php endif; ?>
                                <?= e($activity['description']) ?>
                                <small><?= e(time_ago($activity['created_at'])) ?></small>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <header class="card-header">
            <div>
                <h2>Temuan Terbaru</h2>
                <p class="card-sub">Lima kerentanan terakhir yang dicatat</p>
            </div>
            <div class="card-actions"><a class="btn btn-secondary btn-sm" href="<?= url('/vulnerabilities/create') ?>">Catat Temuan</a></div>
        </header>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kerentanan</th>
                        <th>Tingkat</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recentVulns) === 0): ?>
                        <tr><td colspan="3" class="text-muted">Belum ada kerentanan yang dicatat.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($recentVulns as $vuln): ?>
                        <tr>
                            <td>
                                <a class="cell-main" href="<?= url('/vulnerabilities/' . $vuln['id']) ?>"><?= e(str_limit($vuln['title'], 46)) ?></a>
                                <span class="cell-sub"><?= e($vuln['owasp_code']) ?> · <?= e($vuln['target_name']) ?> · <?= e(format_date($vuln['discovered_at'])) ?></span>
                            </td>
                            <td><?= severity_badge($vuln['severity'], (float) $vuln['cvss_score']) ?></td>
                            <td><?= status_badge($vuln['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

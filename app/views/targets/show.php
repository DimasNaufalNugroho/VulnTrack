<?php
/**
 * Detail target: ringkasan, statistik kerentanan, dan daftar temuannya.
 */
$stats = $stats ?? ['total' => 0, 'critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'info' => 0, 'open' => 0, 'fixed' => 0, 'avg_score' => 0, 'max_score' => 0];
$levels = ['critical', 'high', 'medium', 'low', 'info'];
$maxLevel = max(1, max(array_map(static fn ($l) => (int) $stats[$l], $levels)));
?>

<div class="detail-hero">
    <div class="flex-between">
        <div>
            <p class="auth-eyebrow">Target Pengujian</p>
            <h1><?= e($target["name"]) ?></h1>
            <div class="detail-badges">
                <?= environment_badge($target['environment']) ?>
                <span class="badge tone-<?= e($target['status']) ?>"><span class="dot"></span><?= target_status_label($target['status']) ?></span>
                <?php if ((int) $stats['total'] > 0): ?><span class="badge tone-report">Skor maks <?= e(number_format((float) $stats['max_score'], 1)) ?></span><?php endif; ?>
            </div>
        </div>
        <div class="detail-actions">
            <a class="btn btn-secondary btn-sm" href="<?= e($target['url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('link', 15) ?> Buka Aplikasi</a>
            <a class="btn btn-secondary btn-sm" href="<?= url('/targets/' . $target['id'] . '/edit') ?>"><?= icon('edit', 15) ?> Ubah</a>
            <a class="btn btn-primary btn-sm" href="<?= url('/vulnerabilities/create', ['target_id' => $target['id']]) ?>"><?= icon('plus', 15) ?> Catat Kerentanan</a>
            <form method="POST" action="<?= url('/targets/' . $target['id'] . '/delete') ?>" data-confirm="Target ini beserta seluruh kerentanan dan laporannya akan dihapus permanen. Lanjutkan?" data-confirm-title="Hapus Target?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 15) ?> Hapus</button>
            </form>
        </div>
    </div>
    <div class="detail-meta">
        <div class="meta-item"><small>URL</small><span class="mono"><?= e($target['url']) ?></span></div>
        <div class="meta-item"><small>Dibuat</small><span><?= e(format_date($target['created_at'])) ?></span></div>
        <div class="meta-item"><small>Dibuat oleh</small><span><?= e($target['creator_name'] ?? '-') ?></span></div>
        <div class="meta-item"><small>Total kerentanan</small><span><?= (int) $stats['total'] ?></span></div>
    </div>
</div>

<div class="stat-grid">
    <article class="stat-card">
        <span class="stat-icon tone-purple"><?= icon('bug', 22) ?></span>
        <div class="stat-body">
            <p class="stat-label">Total Kerentanan</p>
            <p class="stat-value"><?= (int) $stats['total'] ?></p>
            <p class="stat-foot">Sejak target didaftarkan</p>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon tone-red"><?= icon('alert', 22) ?></span>
        <div class="stat-body">
            <p class="stat-label">Masih Terbuka</p>
            <p class="stat-value"><?= (int) $stats['open'] ?></p>
            <p class="stat-foot"><?= (int) ($stats['critical'] + $stats['high']) ?> di antaranya critical/high</p>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon tone-green"><?= icon('check', 22) ?></span>
        <div class="stat-body">
            <p class="stat-label">Sudah Diperbaiki</p>
            <p class="stat-value"><?= (int) $stats['fixed'] ?></p>
            <p class="stat-foot"><?= $stats['total'] > 0 ? (int) round($stats['fixed'] / $stats['total'] * 100) : 0 ?>% dari seluruh temuan</p>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon tone-blue"><?= icon('calculator', 22) ?></span>
        <div class="stat-body">
            <p class="stat-label">Rata-rata CVSS</p>
            <p class="stat-value"><?= e(number_format((float) $stats['avg_score'], 1)) ?></p>
            <p class="stat-foot">Tertinggi <?= e(number_format((float) $stats['max_score'], 1)) ?> / 10</p>
        </div>
    </article>
</div>

<div class="grid grid-main-side mt-24">
    <section class="card">
        <header class="card-header">
            <div>
                <h2>Kerentanan pada Target Ini</h2>
                <p class="card-sub"><?= count($vulns) ?> temuan, diurutkan dari skor risiko tertinggi</p>
            </div>
            <div class="card-actions">
                <a class="btn btn-secondary btn-sm" href="<?= url('/vulnerabilities', ['target_id' => $target['id']]) ?>">Filter di Daftar Kerentanan</a>
            </div>
        </header>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kerentanan</th>
                        <th>OWASP</th>
                        <th>Tingkat</th>
                        <th>Status</th>
                        <th style="text-align:right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($vulns) === 0): ?>
                        <tr>
                            <td colspan="5">
                                <?php
                                $emptyIcon = 'bug';
                                $emptyTitle = 'Belum ada kerentanan';
                                $emptyText = 'Belum ada temuan yang dicatat untuk target ini. Catat temuan pertama Anda atau jalankan pengujian terlebih dahulu.';
                                $emptyAction = '<a class="btn btn-primary btn-sm" href="' . url('/vulnerabilities/create', ['target_id' => $target['id']]) . '">' . icon('plus', 16) . ' Catat Kerentanan</a>';
                                include __DIR__ . '/../partials/empty_state.php';
                                ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($vulns as $vuln): ?>
                        <tr>
                            <td>
                                <a class="cell-main" href="<?= url('/vulnerabilities/' . $vuln['id']) ?>"><?= e($vuln['title']) ?></a>
                                <span class="cell-sub mono"><?= method_chip($vuln['http_method']) ?> <?= e($vuln['endpoint']) ?></span>
                            </td>
                            <td><span class="mono owasp-code"><?= e($vuln['owasp_code'] ?? '') ?></span><span class="cell-sub"><?= e(str_limit($vuln['owasp_name'] ?? '', 34)) ?></span></td>
                            <td><?= severity_badge($vuln['severity'], (float) $vuln['cvss_score']) ?></td>
                            <td><?= status_badge($vuln['status']) ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="icon-btn" href="<?= url('/vulnerabilities/' . $vuln['id']) ?>" title="Lihat detail" aria-label="Lihat detail"><?= icon('eye', 16) ?></a>
                                    <a class="icon-btn" href="<?= url('/vulnerabilities/' . $vuln['id'] . '/edit') ?>" title="Ubah" aria-label="Ubah"><?= icon('edit', 16) ?></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="stack-col">
        <section class="card">
            <header class="card-header"><h3>Informasi Target</h3></header>
            <div class="card-body">
                <dl class="info-list">
                    <dt>URL</dt><dd class="mono"><a href="<?= e($target['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($target['url']) ?></a></dd>
                    <dt>Environment</dt><dd><?= environment_label($target['environment']) ?></dd>
                    <dt>Status</dt><dd><?= target_status_label($target['status']) ?></dd>
                    <dt>Dibuat</dt><dd><?= e(format_date($target['created_at'])) ?> oleh <?= e($target['creator_name'] ?? '-') ?></dd>
                    <dt>Deskripsi</dt><dd><?= $target['description'] ? e_nl($target['description']) : '<span class="text-dim">Tidak ada deskripsi.</span>' ?></dd>
                </dl>
            </div>
        </section>

        <section class="card">
            <header class="card-header">
                <div>
                    <h3>Sebaran Tingkat</h3>
                    <p class="card-sub">Jumlah temuan per tingkat keparahan</p>
                </div>
            </header>
            <div class="card-body">
                <ul class="level-list">
                    <?php foreach ($levels as $level): ?>
                        <?php $count = (int) $stats[$level]; ?>
                        <li>
                            <a class="level-row" href="<?= url('/vulnerabilities', ['target_id' => $target['id'], 'severity' => $level]) ?>">
                                <span class="legend-dot sev-<?= $level ?>-bg"></span>
                                <span class="level-name"><?= severity_label($level) ?></span>
                                <span class="level-track"><span class="level-fill sev-<?= $level ?>-bg" style="width:<?= (int) round($count / $maxLevel * 100) ?>%"></span></span>
                                <strong class="level-count"><?= $count ?></strong>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a class="btn btn-secondary btn-sm btn-block mt-16" href="<?= url('/reports/create', ['target_id' => $target['id']]) ?>"><?= icon('report', 15) ?> Buat Laporan untuk Target Ini</a>
            </div>
        </section>
    </div>
</div>

<?php
/**
 * Detail laporan: ditampilkan sebagai "kertas" terang yang sama susunannya dengan
 * ekspor PDF (ringkasan eksekutif, ringkasan risiko, daftar temuan, detail temuan,
 * metodologi, tanda tangan) sehingga bisa langsung dicetak melalui tombol Cetak.
 *
 * Variabel: $report (baris laporan + target_name, target_url, author_name),
 *           $stats (statistik temuan target), $findings (temuan target, paling berbahaya lebih dulu).
 */
$levels = ['critical', 'high', 'medium', 'low', 'info'];
$period = $report['period_start'] && $report['period_end']
    ? format_date_long((string) $report['period_start']) . ' s.d. ' . format_date_long((string) $report['period_end'])
    : '-';
$typeLabel = report_type_label((string) $report['report_type']);

$title = 'Laporan ' . $report['report_no'];
$subtitle = $typeLabel . ' untuk ' . $report['target_name'] . ' - ' . count($findings) . ' temuan dimuat.';
$actions = '<a class="btn btn-primary" href="' . url('/reports/' . $report['id'] . '/pdf') . '">' . icon('download', 16) . ' Unduh PDF</a>'
    . '<button type="button" class="btn btn-secondary" data-print>' . icon('printer', 16) . ' Cetak</button>'
    . '<a class="btn btn-secondary" href="' . url('/reports/' . $report['id'] . '/edit') . '">' . icon('edit', 16) . ' Ubah</a>'
    . '<form method="POST" action="' . url('/reports/' . $report['id'] . '/delete') . '" data-confirm="Laporan ' . e($report['report_no']) . ' akan dihapus permanen. Lanjutkan?" data-confirm-title="Hapus Laporan?">'
    . csrf_field()
    . '<button type="submit" class="btn btn-danger">' . icon('trash', 16) . ' Hapus</button>'
    . '</form>';
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>

<article class="report-paper">
    <header class="rp-head">
        <div class="rp-brand">
            <span class="rp-brand-mark"><?= icon('shield', 20) ?></span>
            VulnTrack
        </div>
        <div class="rp-no">
            <strong><?= e($report['report_no']) ?></strong>
            <?= e($typeLabel) ?>
        </div>
    </header>

    <h1 class="rp-title"><?= e($report['title']) ?></h1>
    <p class="rp-subtitle">Laporan Keamanan Aplikasi Web - target <?= e($report['target_name']) ?></p>

    <dl class="rp-meta">
        <div><dt>Target</dt><dd><?= e($report['target_name']) ?></dd></div>
        <div><dt>URL</dt><dd><?= e($report['target_url']) ?></dd></div>
        <div><dt>Jenis Pengujian</dt><dd><?= e($typeLabel) ?></dd></div>
        <div><dt>Periode</dt><dd><?= e($period) ?></dd></div>
        <div><dt>Disusun oleh</dt><dd><?= e($report['author_name'] ?? '-') ?></dd></div>
        <div><dt>Tanggal Dibuat</dt><dd><?= e(format_date_long(is_string($report['created_at']) ? $report['created_at'] : null)) ?></dd></div>
    </dl>

    <section class="rp-section">
        <h3>1. Ringkasan Eksekutif</h3>
        <p class="rp-text"><?= e_nl((string) $report['summary']) ?></p>
        <p class="rp-text"><?= e(report_overview_text($stats)) ?></p>
    </section>

    <section class="rp-section">
        <h3>2. Ringkasan Risiko</h3>
        <div class="rp-summary-grid">
            <div><strong><?= (int) $stats['total'] ?></strong><span>Total Temuan</span></div>
            <div><strong style="color:#dc2626"><?= (int) $stats['critical'] ?></strong><span>Critical</span></div>
            <div><strong style="color:#ea580c"><?= (int) $stats['high'] ?></strong><span>High</span></div>
            <div><strong style="color:#16a34a"><?= (int) $stats['fixed'] ?></strong><span>Sudah Diperbaiki</span></div>
        </div>
        <div class="rp-sev-row">
            <?php foreach ($levels as $level): ?>
                <span class="rp-sev <?= e($level) ?>"><?= severity_label($level) ?>: <?= (int) $stats[$level] ?></span>
            <?php endforeach; ?>
            <span class="rp-sev-row-note">Rata-rata CVSS <?= e(number_format((float) $stats['avg_score'], 1)) ?> - tertinggi <?= e(number_format((float) $stats['max_score'], 1)) ?></span>
        </div>
    </section>

    <section class="rp-section">
        <h3>3. Daftar Temuan</h3>
        <?php if ($findings === []): ?>
            <p class="rp-empty">Tidak ada temuan yang tercatat untuk target ini pada saat laporan disusun.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="rp-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Temuan</th>
                            <th>OWASP</th>
                            <th>CVSS</th>
                            <th>Tingkat</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($findings as $index => $vuln): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= e($vuln['title']) ?></td>
                                <td><?= e($vuln['owasp_code']) ?></td>
                                <td><?= e(number_format((float) $vuln['cvss_score'], 1)) ?></td>
                                <td><span class="rp-sev <?= e($vuln['severity']) ?>"><?= severity_label((string) $vuln['severity']) ?></span></td>
                                <td><?= vuln_status_label((string) $vuln['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="rp-section">
        <h3>4. Detail Temuan</h3>
        <?php if ($findings === []): ?>
            <p class="rp-empty">Bagian ini terisi setelah kerentanan dicatat melalui menu Vulnerability Management.</p>
        <?php else: ?>
            <div class="rp-findings">
                <?php foreach ($findings as $index => $vuln): ?>
                    <article class="rp-finding <?= e($vuln['severity']) ?>">
                        <h4><?= $index + 1 ?>. <?= e($vuln['title']) ?></h4>
                        <p class="rp-finding-meta">
                            <?= severity_label((string) $vuln['severity']) ?> (CVSS <?= e(number_format((float) $vuln['cvss_score'], 1)) ?>)
                            - <?= e($vuln['owasp_code'] . ' ' . $vuln['owasp_name']) ?>
                            - <span class="mono"><?= e(strtoupper((string) $vuln['http_method']) . ' ' . $vuln['endpoint']) ?></span>
                            - Status: <?= vuln_status_label((string) $vuln['status']) ?>
                            - Ditemukan: <?= e(format_date_long(is_string($vuln['discovered_at']) ? $vuln['discovered_at'] : null)) ?>
                        </p>
                        <p class="rp-finding-label">Deskripsi</p>
                        <p><?= e_nl((string) $vuln['description']) ?></p>
                        <?php if (trim((string) $vuln['evidence']) !== ''): ?>
                            <p class="rp-finding-label">Bukti Pengujian</p>
                            <pre class="rp-block"><?= e((string) $vuln['evidence']) ?></pre>
                        <?php endif; ?>
                        <?php if (trim((string) $vuln['impact']) !== ''): ?>
                            <p class="rp-finding-label">Dampak</p>
                            <p><?= e_nl((string) $vuln['impact']) ?></p>
                        <?php endif; ?>
                        <?php if (trim((string) $vuln['recommendation']) !== ''): ?>
                            <p class="rp-finding-label">Rekomendasi</p>
                            <p><?= e_nl((string) $vuln['recommendation']) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="rp-section">
        <h3>5. Metodologi Pengujian</h3>
        <?php if (trim((string) ($report['methodology'] ?? '')) !== ''): ?>
            <div class="rp-block rp-method"><?= e_nl((string) $report['methodology']) ?></div>
        <?php else: ?>
            <p class="rp-empty">Metodologi pengujian belum diisi pada laporan ini.</p>
        <?php endif; ?>
    </section>

    <div class="rp-sign">
        <div>Disusun oleh,<span class="rp-sign-line"><?= e($report['author_name'] ?? '-') ?></span></div>
        <div>Diperiksa oleh,<span class="rp-sign-line">(nama dan tanggal)</span></div>
    </div>

    <p class="rp-foot">Dokumen ini dihasilkan oleh VulnTrack pada <?= e(format_date_long(date('Y-m-d H:i:s'))) ?>. Nilai CVSS dihitung dengan standar CVSS v3.1.</p>
</article>

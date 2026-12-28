<?php
/**
 * Detail kerentanan: deskripsi, bukti, dampak, rekomendasi, rincian CVSS, dan status perbaikan.
 */
use App\Models\CvssCalculator;

$metricLabels = CvssCalculator::metricShortLabels();
$metricOptions = CvssCalculator::metricOptions();
$metricDescriptions = [
    'AV' => 'Attack Vector', 'AC' => 'Attack Complexity', 'PR' => 'Privileges Required', 'UI' => 'User Interaction',
    'S' => 'Scope', 'C' => 'Confidentiality', 'I' => 'Integrity', 'A' => 'Availability',
];
?>

<div class="detail-hero">
    <div class="flex-between">
        <div class="detail-hero-main">
            <p class="auth-eyebrow"><?= e($vuln['owasp_code']) ?> · <?= e($vuln['owasp_name']) ?></p>
            <h1><?= e($vuln['title']) ?></h1>
            <div class="detail-badges">
                <?= severity_badge($vuln['severity'], (float) $vuln['cvss_score']) ?>
                <?= status_badge($vuln['status']) ?>
                <?= method_chip($vuln['http_method']) ?>
            </div>
        </div>
        <div class="cvss-hero">
            <span class="cvss-score sev-<?= e($vuln['severity']) ?>"><?= e(number_format((float) $vuln['cvss_score'], 1)) ?></span>
            <small>CVSS v3.1 · <?= severity_label($vuln['severity']) ?></small>
        </div>
    </div>
    <div class="detail-meta">
        <div class="meta-item"><small>Target</small><span><a href="<?= url('/targets/' . $vuln['target_id']) ?>"><?= e($vuln['target_name']) ?></a></span></div>
        <div class="meta-item"><small>Endpoint</small><span class="mono"><?= e($vuln['endpoint']) ?></span></div>
        <div class="meta-item"><small>Ditemukan</small><span><?= e(format_date($vuln['discovered_at'])) ?></span></div>
        <?php if ($vuln['fixed_at']): ?><div class="meta-item"><small>Diperbaiki</small><span><?= e(format_date($vuln['fixed_at'])) ?></span></div><?php endif; ?>
        <div class="meta-item"><small>Dicatat oleh</small><span><?= e($vuln['reporter_name'] ?? '-') ?></span></div>
    </div>
    <div class="detail-actions detail-actions-bar">
        <a class="btn btn-secondary btn-sm" href="<?= url('/vulnerabilities/' . $vuln['id'] . '/edit') ?>"><?= icon('edit', 15) ?> Ubah Data</a>
        <a class="btn btn-secondary btn-sm" href="<?= url('/reports/create', ['target_id' => $vuln['target_id']]) ?>"><?= icon('report', 15) ?> Buat Laporan</a>
        <a class="btn btn-secondary btn-sm" href="<?= url('/cvss', ['vector' => $vuln['cvss_vector']]) ?>"><?= icon('calculator', 15) ?> Hitung Ulang di Kalkulator</a>
        <form method="POST" action="<?= url('/vulnerabilities/' . $vuln['id'] . '/delete') ?>" data-confirm="Kerentanan ini akan dihapus permanen. Lanjutkan?" data-confirm-title="Hapus Kerentanan?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 15) ?> Hapus</button>
        </form>
    </div>
</div>

<div class="grid grid-main-side">
    <div class="stack-col">
        <section class="card">
            <header class="card-header"><h3>Deskripsi</h3></header>
            <div class="card-body prose"><?= e_nl($vuln['description']) ?></div>
        </section>

        <section class="card">
            <header class="card-header">
                <div>
                    <h3>Bukti Pengujian</h3>
                    <p class="card-sub">Request, respons, atau langkah reproduksi yang dicatat</p>
                </div>
                <div class="card-actions"><button type="button" class="btn btn-secondary btn-sm" data-copy-target="#evidenceBlock"><?= icon('copy', 14) ?> Salin</button></div>
            </header>
            <div class="card-body">
                <?php if (trim((string) $vuln['evidence']) !== ''): ?>
                    <pre class="evidence" id="evidenceBlock"><?= e($vuln['evidence']) ?></pre>
                <?php else: ?>
                    <p class="text-muted text-sm">Tidak ada bukti pengujian yang dicatat untuk temuan ini.</p>
                <?php endif; ?>
            </div>
        </section>

        <div class="grid grid-2">
            <section class="card">
                <header class="card-header"><h3>Dampak</h3></header>
                <div class="card-body prose"><?= trim((string) $vuln['impact']) !== '' ? e_nl($vuln['impact']) : '<span class="text-dim">Belum diisi.</span>' ?></div>
            </section>
            <section class="card">
                <header class="card-header"><h3>Rekomendasi</h3></header>
                <div class="card-body prose"><?= trim((string) $vuln['recommendation']) !== '' ? e_nl($vuln['recommendation']) : '<span class="text-dim">Belum diisi.</span>' ?></div>
            </section>
        </div>
    </div>

    <div class="stack-col">
        <section class="card" data-cvss-scope>
            <header class="card-header">
                <div>
                    <h3>Rincian Skor CVSS</h3>
                    <p class="card-sub">Delapan metrik dasar yang menentukan skor</p>
                </div>
            </header>
            <div class="card-body">
                <code class="cvss-vector" id="cvssVectorText"><?= e($vuln['cvss_vector']) ?></code>
                <dl class="info-list metric-list">
                    <?php foreach ($cvss['metrics'] as $metric => $value): ?>
                        <dt><?= e($metricLabels[$metric] ?? $metric) ?> <span class="mono text-dim"><?= $metric ?></span></dt>
                        <dd><?= e(CvssCalculator::valueLabel($metric, $value)) ?> <span class="mono text-dim">(<?= e($value) ?>)</span></dd>
                    <?php endforeach; ?>
                </dl>
                <dl class="cvss-rows">
                    <div><dt>Impact Sub Score</dt><dd><?= e(number_format((float) $cvss['impact'], 1)) ?></dd></div>
                    <div><dt>Exploitability</dt><dd><?= e(number_format((float) $cvss['exploitability'], 1)) ?></dd></div>
                </dl>
                <div class="btn-group mt-16">
                    <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e($vuln['cvss_vector']) ?>"><?= icon('copy', 14) ?> Salin Vektor</button>
                </div>
            </div>
        </section>

        <section class="card">
            <header class="card-header">
                <div>
                    <h3>Status Perbaikan</h3>
                    <p class="card-sub">Ubah status kapan saja; perubahan tercatat di aktivitas</p>
                </div>
            </header>
            <div class="card-body">
                <form method="POST" action="<?= url('/vulnerabilities/' . $vuln['id'] . '/status') ?>" class="status-form-card">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label" for="quick_status">Status</label>
                        <select name="status" id="quick_status" class="form-control" data-autosubmit>
                            <?php foreach (vuln_status_options() as $value => $label): ?>
                                <option value="<?= $value ?>"<?= $vuln['status'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-hint">Pilih status lain untuk langsung menyimpan.</p>
                    </div>
                </form>
                <?php
                $isOpen = $vuln['status'] === 'open';
                $isProgress = $vuln['status'] === 'in_progress';
                $isFixed = $vuln['status'] === 'fixed';
                $isClosedOther = in_array($vuln['status'], ['accepted_risk', 'false_positive'], true);
                ?>
                <ul class="timeline mt-16">
                    <li class="done">Ditemukan<small><?= e(format_date($vuln['discovered_at'])) ?></small></li>
                    <li class="<?= $isFixed || $isProgress || $isClosedOther ? 'done' : '' ?>"><?= $isFixed ? 'Diperbaiki' : 'Sedang diperbaiki' ?>
                        <?php if ($isFixed || $isProgress): ?><small><?= $vuln['fixed_at'] ? e(format_date($vuln['fixed_at'])) : 'sedang berlangsung' ?></small><?php endif; ?>
                    </li>
                    <li class="<?= $isFixed || $isClosedOther ? 'done' : 'current' ?>">
                        <?php if ($isFixed): ?>Sudah diperbaiki
                        <?php elseif ($isProgress): ?>Menunggu verifikasi perbaikan
                        <?php elseif ($isClosedOther): ?><?= vuln_status_label($vuln['status']) ?>
                        <?php else: ?>Terbuka — menunggu ditangani<?php endif; ?>
                    </li>
                </ul>
            </div>
        </section>

        <section class="card">
            <header class="card-header"><h3>Target Terkait</h3></header>
            <div class="card-body">
                <a class="target-link" href="<?= url('/targets/' . $vuln['target_id']) ?>">
                    <span class="target-link-icon"><?= icon('target', 18) ?></span>
                    <span>
                        <strong><?= e($vuln['target_name']) ?></strong>
                        <small><?= e($vuln['target_url']) ?></small>
                    </span>
                    <?= environment_badge($vuln['target_environment']) ?>
                </a>
            </div>
        </section>
    </div>
</div>

<?php
/**
 * Halaman Kalkulator CVSS v3.1 (Base Metrics).
 * Skor tampil seketika lewat cvss.js; nilai awal dirender dari hasil perhitungan server
 * ($result) supaya halaman tetap benar walaupun JavaScript nonaktif.
 */
use App\Models\CvssCalculator;

$title = 'CVSS Calculator v3.1';
$subtitle = 'Hitung Base Score dari delapan metrik dasar sesuai dokumen resmi CVSS v3.1 (FIRST).';
$actions = '<a class="btn btn-secondary" href="' . url('/vulnerabilities') . '">' . icon('bug', 16) . ' Daftar Kerentanan</a>';
$pageScripts = ['cvss.js'];

$metricOptions = CvssCalculator::metricOptions();
$metricLabels = CvssCalculator::metricShortLabels();
$defaults = ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'N', 'I' => 'N', 'A' => 'N'];
$selected = static function (string $metric) use ($metrics, $defaults): string {
    return $metrics[$metric] ?? $defaults[$metric];
};

// Rentang skor tiap tingkat keparahan (CVSS v3.1 Specification, bagian 2.1.1 / qualitative severity).
$severityRanges = [
    'info'     => '0.0',
    'low'      => '0.1 - 3.9',
    'medium'   => '4.0 - 6.9',
    'high'     => '7.0 - 8.9',
    'critical' => '9.0 - 10.0',
];
$score = (float) $result['score'];
$scopeChanged = $selected('S') === 'C';
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>

<form method="POST" action="<?= url('/cvss') ?>" class="cvss-layout" data-cvss-picker novalidate
    data-sev-range-info="<?= e($severityRanges['info']) ?>" data-sev-range-low="<?= e($severityRanges['low']) ?>" data-sev-range-medium="<?= e($severityRanges['medium']) ?>" data-sev-range-high="<?= e($severityRanges['high']) ?>" data-sev-range-critical="<?= e($severityRanges['critical']) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="cvss_vector" value="<?= e($result['vector']) ?>">
    <p class="sr-only" aria-live="polite" data-cvss-announce></p>

    <div class="stack-col">
        <section class="card">
            <header class="card-header">
                <div>
                    <h3>Metrik Dasar (Base Metrics)</h3>
                    <p class="card-sub">Pilih satu nilai pada setiap metrik. Skor diperbarui seketika di panel hasil.</p>
                </div>
            </header>
            <div class="card-body">
                <?php foreach ($metricOptions as $metric => $group): ?>
                    <div class="metric-group" role="group" aria-labelledby="metric-label-<?= $metric ?>">
                        <div class="metric-group-head" id="metric-label-<?= $metric ?>">
                            <span class="metric-code"><?= $metric ?></span>
                            <h3><?= e($metricLabels[$metric]) ?></h3>
                        </div>
                        <div class="metric-options">
                            <?php foreach ($group['values'] as $value => $option): ?>
                                <?php $shortName = preg_replace('/\s*\(([A-Z])\)$/', '', $option['label']); ?>
                                <label class="metric-option">
                                    <input type="radio" name="<?= $metric ?>" value="<?= $value ?>" data-desc="<?= e($option['desc']) ?>"<?= $selected($metric) === $value ? ' checked' : '' ?>>
                                    <span class="metric-letter"><?= $value ?></span>
                                    <span class="metric-name"><?= e($shortName) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="metric-desc" data-cvss-desc="<?= $metric ?>"><?= e($group['values'][$selected($metric)]['desc']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card">
            <header class="card-header">
                <div>
                    <h3>Bagaimana Skor Dihitung?</h3>
                    <p class="card-sub">Ringkasan rumus Base Metrics CVSS v3.1</p>
                </div>
            </header>
            <div class="card-body prose calc-formula">
                <p>Skor dasar (Base Score) terdiri dari dua bagian. <strong>Impact</strong> dihitung dari tiga metrik dampak (Confidentiality, Integrity, Availability), sedangkan <strong>Exploitability</strong> dihitung dari empat metrik eksploitasi (Attack Vector, Attack Complexity, Privileges Required, User Interaction). Metrik Scope menentukan rumus yang dipakai.</p>
                <ul>
                    <li><span class="mono">ISS = 1 - (1 - C) x (1 - I) x (1 - A)</span></li>
                    <li><span class="mono">Impact = 6.42 x ISS</span> (Scope Unchanged) atau <span class="mono">7.52 x (ISS - 0.029) - 3.25 x (ISS - 0.02)<sup>15</sup></span> (Scope Changed)</li>
                    <li><span class="mono">Exploitability = 8.22 x AV x AC x PR x UI</span></li>
                    <li><span class="mono">Base = Roundup(min(Impact + Exploitability, 10))</span> (Scope Unchanged) atau <span class="mono">Roundup(min(1.08 x (Impact + Exploitability), 10))</span> (Scope Changed)</li>
                </ul>
                <p>Bobot tiap nilai metrik mengikuti tabel pada dokumen spesifikasi, misalnya AV:N = 0.85 dan AC:H = 0.44. Hasil akhir dibulatkan ke atas ke satu angka desimal. Pilihan Anda saat ini memakai rumus <strong>Scope <span data-cvss-scope-value><?= $scopeChanged ? 'Changed' : 'Unchanged' ?></span></strong>.</p>
            </div>
        </section>

        <section class="card">
            <header class="card-header">
                <div>
                    <h3>Tempel Vektor</h3>
                    <p class="card-sub">Hitung ulang vektor dari laporan atau tools lain</p>
                </div>
            </header>
            <div class="card-body">
                <div class="vector-import">
                    <input type="text" name="vector_text" class="form-control code" data-cvss-vector-input placeholder="CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H" aria-label="Vektor CVSS v3.1" autocomplete="off" spellcheck="false">
                    <button type="submit" class="btn btn-secondary">Terapkan</button>
                </div>
                <p class="field-error" data-cvss-vector-error role="alert"></p>
                <p class="form-hint">Kedelapan metrik wajib lengkap dan boleh ditulis huruf kecil. Contoh: <span class="mono">CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H</span></p>
            </div>
        </section>

        <section class="card">
            <header class="card-header">
                <div>
                    <h3>Tingkat Keparahan</h3>
                    <p class="card-sub">Kategori skor Base Metrics CVSS v3.1</p>
                </div>
            </header>
            <div class="card-body">
                <ul class="sev-legend">
                    <?php foreach (array_reverse($severityRanges, true) as $level => $range): ?>
                        <li class="sev-<?= $level ?>"><span class="dot"></span><span><?= e(severity_label($level)) ?></span><span class="mono"><?= e($range) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    </div>

    <aside class="stack-col">
        <section class="card cvss-result">
            <header class="card-header">
                <div>
                    <h3>Hasil Perhitungan</h3>
                    <p class="card-sub">Base Score · CVSS v3.1</p>
                </div>
            </header>
            <div class="card-body">
                <div class="calc-score-row">
                    <span class="cvss-score sev-<?= e($result['severity']) ?>" data-cvss-score><?= e(number_format($score, 1)) ?></span>
                    <span class="badge sev-<?= e($result['severity']) ?>" data-cvss-severity><span class="dot"></span><span data-sev-label><?= e(severity_label($result['severity'])) ?></span></span>
                </div>

                <div class="cvss-scale-wrap">
                    <div class="cvss-scale" aria-hidden="true">
                        <span class="s-none"></span><span class="s-low"></span><span class="s-medium"></span><span class="s-high"></span><span class="s-critical"></span>
                    </div>
                    <span class="cvss-scale-marker" data-cvss-marker style="left: <?= e(number_format($score * 10, 2, '.', '')) ?>%" aria-hidden="true"></span>
                </div>
                <div class="cvss-scale-labels" aria-hidden="true">
                    <span class="at-start">0.0</span><span style="left:1%">0.1</span><span style="left:40%">4.0</span><span style="left:70%">7.0</span><span style="left:90%">9.0</span><span class="at-end">10.0</span>
                </div>

                <p class="calc-range">Rentang tingkat <strong><?= e(severity_label($result['severity'])) ?></strong>: <span data-cvss-severity-range><?= e($severityRanges[$result['severity']]) ?></span></p>

                <div class="calc-vector">
                    <code class="cvss-vector" data-cvss-vector><?= e($result['vector']) ?></code>
                    <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e($result['vector']) ?>" data-copy-target><?= icon('copy', 14) ?> Salin Vektor</button>
                </div>

                <dl class="cvss-rows">
                    <div><dt>Impact</dt><dd data-cvss-impact><?= e(number_format((float) $result['impact'], 1)) ?></dd></div>
                    <div><dt>Exploitability</dt><dd data-cvss-exploitability><?= e(number_format((float) $result['exploitability'], 1)) ?></dd></div>
                    <div><dt>Scope</dt><dd data-cvss-scope-value><?= $scopeChanged ? 'Changed' : 'Unchanged' ?></dd></div>
                </dl>

                <div class="cvss-actions">
                    <a class="btn btn-primary" href="<?= url('/vulnerabilities/create', ['vector' => $result['vector']]) ?>" data-cvss-use-link="<?= e(url('/vulnerabilities/create')) ?>"><?= icon('plus', 16) ?> Catat Kerentanan dengan Vektor Ini</a>
                    <button type="submit" class="btn btn-secondary"><?= icon('calculator', 16) ?> Hitung Ulang di Server</button>
                    <button type="button" class="btn btn-ghost" data-cvss-reset="<?= e($defaultVector) ?>"><?= icon('x', 16) ?> Reset ke Nilai Awal</button>
                </div>
            </div>
        </section>
    </aside>
</form>

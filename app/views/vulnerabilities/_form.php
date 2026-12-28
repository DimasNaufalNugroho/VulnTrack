<?php
/**
 * Form kerentanan (dipakai bersama oleh halaman catat dan ubah).
 * Variabel: $vuln (array nilai awal), $action (URL submit), $targets (id => nama), $owaspOptions (id => label).
 */
use App\Models\CvssCalculator;

// Nilai awal kedelapan metrik: dari input lama / data tersimpan, atau pilihan pertama tiap metrik.
$defaults = ['AV' => 'N', 'AC' => 'L', 'PR' => 'N', 'UI' => 'N', 'S' => 'U', 'C' => 'N', 'I' => 'N', 'A' => 'N'];
$parsed = CvssCalculator::parseVector((string) old('cvss_vector', $vuln['cvss_vector'] ?? ''));
$metrics = ($parsed ?? []) + $defaults;
$metricOptions = CvssCalculator::metricOptions();
$val = static fn (string $key, string $default = ''): string => e(old($key, $vuln[$key] ?? $default));
$selected = static fn (string $key, string $default = ''): string => (string) old($key, $vuln[$key] ?? $default);
?>

<form method="POST" action="<?= e($action) ?>" class="stack-col" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="cvss_vector" id="cvssVectorHidden" value="<?= e(old('cvss_vector', $vuln['cvss_vector'] ?? CvssCalculator::buildVector($metrics))) ?>">

    <section class="card form-card">
        <header class="card-header">
            <div>
                <h3>1. Informasi Temuan</h3>
                <p class="card-sub">Target, kategori OWASP, dan lokasi kerentanan ditemukan</p>
            </div>
        </header>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group<?= form_has_error('target_id') ? ' has-error' : '' ?>">
                    <label class="form-label" for="target_id">Target <span class="req">*</span></label>
                    <select id="target_id" name="target_id" class="form-control" required>
                        <option value="">-- Pilih target --</option>
                        <?php foreach ($targets as $id => $name): ?>
                            <option value="<?= (int) $id ?>"<?= $selected('target_id') === (string) $id ? ' selected' : '' ?>><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= form_error('target_id') ?>
                </div>

                <div class="form-group<?= form_has_error('owasp_category_id') ? ' has-error' : '' ?>">
                    <label class="form-label" for="owasp_category_id">Kategori OWASP Top 10 <span class="req">*</span></label>
                    <select id="owasp_category_id" name="owasp_category_id" class="form-control" required>
                        <option value="">-- Pilih kategori --</option>
                        <?php foreach ($owaspOptions as $id => $label): ?>
                            <option value="<?= (int) $id ?>"<?= $selected('owasp_category_id') === (string) $id ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= form_error('owasp_category_id') ?>
                </div>

                <div class="form-group span-2<?= form_has_error('title') ? ' has-error' : '' ?>">
                    <label class="form-label" for="title">Judul Kerentanan <span class="req">*</span></label>
                    <p class="form-hint">Ringkas dan spesifik, misalnya "SQL Injection pada parameter id di halaman produk".</p>
                    <input type="text" id="title" name="title" value="<?= $val('title') ?>" class="form-control" maxlength="150" required autofocus>
                    <?= form_error('title') ?>
                </div>

                <div class="form-group span-2<?= form_has_error('endpoint') ? ' has-error' : '' ?>">
                    <label class="form-label" for="endpoint">Endpoint / URL yang Rentan <span class="req">*</span></label>
                    <input type="text" id="endpoint" name="endpoint" value="<?= $val('endpoint') ?>" class="form-control code" placeholder="/api/products?id=1" maxlength="255" required>
                    <?= form_error('endpoint') ?>
                </div>

                <div class="form-group<?= form_has_error('http_method') ? ' has-error' : '' ?>">
                    <label class="form-label" for="http_method">Metode HTTP <span class="req">*</span></label>
                    <select id="http_method" name="http_method" class="form-control" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'] as $method): ?>
                            <option value="<?= $method ?>"<?= $selected('http_method') === $method ? ' selected' : '' ?>><?= $method ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= form_error('http_method') ?>
                </div>

                <div class="form-group<?= form_has_error('status') ? ' has-error' : '' ?>">
                    <label class="form-label" for="status">Status Perbaikan <span class="req">*</span></label>
                    <select id="status" name="status" class="form-control" required>
                        <option value="">-- Pilih --</option>
                        <?php foreach (vuln_status_options() as $value => $label): ?>
                            <option value="<?= $value ?>"<?= $selected('status') === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= form_error('status') ?>
                </div>

                <div class="form-group<?= form_has_error('discovered_at') ? ' has-error' : '' ?>">
                    <label class="form-label" for="discovered_at">Tanggal Ditemukan <span class="req">*</span></label>
                    <input type="date" id="discovered_at" name="discovered_at" value="<?= $val('discovered_at') ?>" class="form-control" required>
                    <?= form_error('discovered_at') ?>
                </div>

                <div class="form-group<?= form_has_error('fixed_at') ? ' has-error' : '' ?>">
                    <label class="form-label" for="fixed_at">Tanggal Diperbaiki <span class="text-dim">(opsional)</span></label>
                    <input type="date" id="fixed_at" name="fixed_at" value="<?= $val('fixed_at') ?>" class="form-control">
                    <p class="form-hint">Terisi otomatis dengan hari ini saat status diubah menjadi "Sudah Diperbaiki" dari tabel.</p>
                    <?= form_error('fixed_at') ?>
                </div>
            </div>
        </div>
    </section>

    <section class="card form-card" data-cvss-scope>
        <header class="card-header">
            <div>
                <h3>2. Skor Risiko CVSS v3.1</h3>
                <p class="card-sub">Pilih kedelapan metrik; skor dihitung langsung dan diverifikasi ulang di server</p>
            </div>
            <div class="card-actions"><a class="btn btn-secondary btn-sm" href="<?= url('/cvss') ?>" target="_blank"><?= icon('calculator', 15) ?> Buka Kalkulator Lengkap</a></div>
        </header>
        <div class="card-body">
            <div class="cvss-picker" data-cvss-picker>
                <?= form_error('cvss_vector') ?>
                <div class="cvss-picker-grid">
                    <?php foreach ($metricOptions as $metric => $group): ?>
                        <div class="form-group">
                            <label class="form-label" for="metric_<?= $metric ?>"><?= e($group['label']) ?></label>
                            <select id="metric_<?= $metric ?>" name="<?= $metric ?>" class="form-control">
                                <?php foreach ($group['values'] as $value => $option): ?>
                                    <option value="<?= $value ?>"<?= ($metrics[$metric] ?? 'N') === $value ? ' selected' : '' ?>><?= e($option['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="cvss-live">
                    <span class="cvss-score" data-cvss-score>0.0</span>
                    <span class="badge" data-cvss-severity>Info / None</span>
                    <code class="cvss-vector" data-cvss-vector>CVSS:3.1</code>
                </div>
            </div>
        </div>
    </section>

    <section class="card form-card">
        <header class="card-header">
            <div>
                <h3>3. Detail Teknis</h3>
                <p class="card-sub">Deskripsi, bukti pengujian, dampak, dan rekomendasi perbaikan</p>
            </div>
        </header>
        <div class="card-body">
            <div class="form-group<?= form_has_error('description') ? ' has-error' : '' ?>">
                <label class="form-label" for="description">Deskripsi <span class="req">*</span></label>
                <p class="form-hint">Jelaskan apa yang salah, mengingga bisa terjadi, dan bagaimana perilaku normal yang diharapkan.</p>
                <textarea id="description" name="description" class="form-control" rows="5" maxlength="5000" required><?= $val('description') ?></textarea>
                <?= form_error('description') ?>
            </div>

            <div class="form-group<?= form_has_error('evidence') ? ' has-error' : '' ?>">
                <label class="form-label" for="evidence">Bukti Pengujian <span class="text-dim">(opsional)</span></label>
                <p class="form-hint">Tempel request/response HTTP, payload, tangkapan layar dalam bentuk teks, atau langkah reproduksi.</p>
                <textarea id="evidence" name="evidence" class="form-control code" rows="8" maxlength="10000" placeholder="GET /api/products?id=1' OR '1'='1&#10;Host: app.contoh.com&#10;&#10;HTTP/1.1 200 OK&#10;{&quot;error&quot;: &quot;SQL syntax error...&quot;}"><?= $val('evidence') ?></textarea>
                <?= form_error('evidence') ?>
            </div>

            <div class="form-grid">
                <div class="form-group<?= form_has_error('impact') ? ' has-error' : '' ?>">
                    <label class="form-label" for="impact">Dampak <span class="text-dim">(opsional)</span></label>
                    <p class="form-hint">Apa akibatnya jika dieksploitasi (kebocoran data, akses tanpa izin, dsb).</p>
                    <textarea id="impact" name="impact" class="form-control" rows="4" maxlength="3000"><?= $val('impact') ?></textarea>
                    <?= form_error('impact') ?>
                </div>

                <div class="form-group<?= form_has_error('recommendation') ? ' has-error' : '' ?>">
                    <label class="form-label" for="recommendation">Rekomendasi <span class="text-dim">(opsional)</span></label>
                    <p class="form-hint">Langkah perbaikan yang disarankan untuk pengembang.</p>
                    <textarea id="recommendation" name="recommendation" class="form-control" rows="4" maxlength="3000"><?= $val('recommendation') ?></textarea>
                    <?= form_error('recommendation') ?>
                </div>
            </div>
        </div>
    </section>

    <div class="form-actions form-actions-bar">
        <a class="btn btn-secondary" href="<?= isset($vuln['id']) ? url('/vulnerabilities/' . $vuln['id']) : url('/vulnerabilities') ?>">Batal</a>
        <button type="submit" class="btn btn-primary"><?= icon('check', 16) ?> <?= isset($vuln['id']) ? 'Simpan Perubahan' : 'Simpan Kerentanan' ?></button>
    </div>
</form>

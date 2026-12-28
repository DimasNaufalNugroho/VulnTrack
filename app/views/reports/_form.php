<?php
/**
 * Form laporan (dipakai bersama oleh halaman buat dan ubah).
 * Variabel: $report (nilai awal), $action (URL submit), $targets (id => nama), $hints (id => statistik temuan target).
 */
use App\Models\Report;

$isEdit = isset($report['id']);
$val = static fn (string $key, string $default = ''): string => e(old($key, $report[$key] ?? $default));
$selected = static fn (string $key, string $default = ''): string => (string) old($key, $report[$key] ?? $default);
?>

<form method="POST" action="<?= e($action) ?>" class="stack-col" novalidate>
    <?= csrf_field() ?>

    <section class="card form-card">
        <header class="card-header">
            <div>
                <h3>1. Informasi Laporan</h3>
                <p class="card-sub">Nomor laporan dibuat otomatis per tahun, misalnya VTR-<?= date('Y') ?>-0001</p>
            </div>
        </header>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group span-2<?= form_has_error('title') ? ' has-error' : '' ?>">
                    <label class="form-label" for="title">Judul Laporan <span class="req">*</span></label>
                    <input type="text" id="title" name="title" value="<?= $val('title') ?>" class="form-control" maxlength="160" required autofocus placeholder="Penetration Testing Aplikasi Portal Karyawan">
                    <?= form_error('title') ?>
                </div>

                <div class="form-group<?= form_has_error('target_id') ? ' has-error' : '' ?>">
                    <label class="form-label" for="target_id">Target Pengujian <span class="req">*</span></label>
                    <?php if ($isEdit): ?>
                        <?php // Target tidak diubah setelah laporan dibuat; nilainya tetap dikirim lewat input tersembunyi. ?>
                        <input type="hidden" name="target_id" value="<?= (int) $report['target_id'] ?>">
                        <input type="text" class="form-control" value="<?= e($report['target_name']) ?>" disabled>
                        <p class="form-hint">Target tidak dapat diubah setelah laporan dibuat.</p>
                    <?php else: ?>
                        <select id="target_id" name="target_id" class="form-control" required data-report-target>
                            <option value="">-- Pilih target --</option>
                            <?php foreach ($targets as $id => $name): ?>
                                <option value="<?= (int) $id ?>"<?= $selected('target_id') === (string) $id ? ' selected' : '' ?>><?= e($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div data-target-hints>
                            <?php foreach ($hints as $id => $stat): ?>
                                <?php
                                $hint = (int) $stat['total'] . ' temuan (' . (int) $stat['critical'] . ' critical, ' . (int) $stat['high'] . ' high, '
                                    . (int) $stat['medium'] . ' medium, ' . (int) $stat['low'] . ' low, ' . (int) $stat['info'] . ' info); '
                                    . (int) $stat['open'] . ' di antaranya masih terbuka atau sedang diperbaiki.';
                                ?>
                                <p class="form-hint" data-target-hint="<?= (int) $id ?>"<?= $selected('target_id') === (string) $id ? '' : ' hidden' ?>>Target ini memiliki <?= e($hint) ?> Seluruh temuan akan dimuat ke dalam laporan.</p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?= form_error('target_id') ?>
                </div>

                <div class="form-group<?= form_has_error('report_type') ? ' has-error' : '' ?>">
                    <label class="form-label" for="report_type">Jenis Laporan <span class="req">*</span></label>
                    <select id="report_type" name="report_type" class="form-control" required>
                        <option value="">-- Pilih jenis --</option>
                        <?php foreach (Report::TYPES as $type): ?>
                            <option value="<?= $type ?>"<?= $selected('report_type') === $type ? ' selected' : '' ?>><?= e(report_type_label($type)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= form_error('report_type') ?>
                </div>

                <div class="form-group<?= form_has_error('period_start') ? ' has-error' : '' ?>">
                    <label class="form-label" for="period_start">Tanggal Mulai <span class="text-dim">(opsional)</span></label>
                    <input type="date" id="period_start" name="period_start" value="<?= $val('period_start') ?>" class="form-control">
                    <?= form_error('period_start') ?>
                </div>

                <div class="form-group<?= form_has_error('period_end') ? ' has-error' : '' ?>">
                    <label class="form-label" for="period_end">Tanggal Selesai <span class="text-dim">(opsional)</span></label>
                    <input type="date" id="period_end" name="period_end" value="<?= $val('period_end') ?>" class="form-control">
                    <?= form_error('period_end') ?>
                </div>
            </div>
        </div>
    </section>

    <section class="card form-card">
        <header class="card-header">
            <div>
                <h3>2. Ringkasan Eksekutif</h3>
                <p class="card-sub">Gambaran umum hasil pengujian untuk dibaca oleh manajemen</p>
            </div>
        </header>
        <div class="card-body">
            <div class="form-group<?= form_has_error('summary') ? ' has-error' : '' ?>">
                <label class="form-label" for="summary">Ringkasan <span class="req">*</span></label>
                <p class="form-hint">Jelaskan cakupan pengujian, temuan paling penting, dan status perbaikannya. Paragraf ini muncul di bagian awal laporan.</p>
                <textarea id="summary" name="summary" class="form-control" rows="7" maxlength="5000" required><?= $val('summary') ?></textarea>
                <?= form_error('summary') ?>
            </div>
        </div>
    </section>

    <section class="card form-card">
        <header class="card-header">
            <div>
                <h3>3. Metodologi</h3>
                <p class="card-sub">Langkah dan standar yang dipakai saat pengujian</p>
            </div>
        </header>
        <div class="card-body">
            <div class="form-group<?= form_has_error('methodology') ? ' has-error' : '' ?>">
                <label class="form-label" for="methodology">Metodologi Pengujian <span class="text-dim">(opsional)</span></label>
                <p class="form-hint">Satu langkah per baris, misalnya "1. Information Gathering" lalu "2. Threat Modeling".</p>
                <textarea id="methodology" name="methodology" class="form-control" rows="6" maxlength="10000" placeholder="1. Information Gathering&#10;2. Threat Modeling&#10;3. Vulnerability Analysis&#10;4. Exploitation&#10;5. Reporting"><?= $val('methodology') ?></textarea>
                <?= form_error('methodology') ?>
            </div>
        </div>
    </section>

    <div class="form-actions form-actions-bar">
        <a class="btn btn-secondary" href="<?= $isEdit ? url('/reports/' . $report['id']) : url('/reports') ?>">Batal</a>
        <button type="submit" class="btn btn-primary"><?= icon('check', 16) ?> <?= $isEdit ? 'Simpan Perubahan' : 'Buat Laporan' ?></button>
    </div>
</form>

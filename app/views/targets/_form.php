<?php
/**
 * Form target (dipakai bersama oleh halaman tambah dan ubah).
 * Variabel: $target (array atau null), $action (URL submit).
 */
$target = $target ?? null;
$action = $action ?? url('/targets');
$value = static fn (string $key, string $default = ''): string => e(old($key, $target[$key] ?? $default));
?>
<form method="POST" action="<?= e($action) ?>" class="card form-card" novalidate>
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-grid">
            <div class="form-group<?= form_has_error('name') ? ' has-error' : '' ?>">
                <label class="form-label" for="name">Nama Target <span class="req">*</span></label>
                <p class="form-hint">Nama aplikasi atau sistem yang diuji, misalnya "Portal HR Company".</p>
                <input type="text" id="name" name="name" value="<?= $value('name') ?>" class="form-control" maxlength="120" required autofocus>
                <?= form_error('name') ?>
            </div>

            <div class="form-group<?= form_has_error('url') ? ' has-error' : '' ?>">
                <label class="form-label" for="url">URL Target <span class="req">*</span></label>
                <p class="form-hint">Alamat lengkap aplikasi, misalnya https://app.contoh.com</p>
                <input type="url" id="url" name="url" value="<?= $value('url') ?>" class="form-control" placeholder="https://" maxlength="255" required>
                <?= form_error('url') ?>
            </div>

            <div class="form-group<?= form_has_error('environment') ? ' has-error' : '' ?>">
                <label class="form-label" for="environment">Environment <span class="req">*</span></label>
                <select id="environment" name="environment" class="form-control" required>
                    <option value="">-- Pilih environment --</option>
                    <?php foreach (['production', 'staging', 'development'] as $env): ?>
                        <option value="<?= $env ?>"<?= (string) old('environment', $target['environment'] ?? '') === $env ? ' selected' : '' ?>><?= environment_label($env) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= form_error('environment') ?>
            </div>

            <div class="form-group<?= form_has_error('status') ? ' has-error' : '' ?>">
                <label class="form-label" for="status">Status <span class="req">*</span></label>
                <select id="status" name="status" class="form-control" required>
                    <?php foreach (['active', 'archived'] as $option): ?>
                        <option value="<?= $option ?>"<?= (string) old('status', $target['status'] ?? 'active') === $option ? ' selected' : '' ?>><?= target_status_label($option) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= form_error('status') ?>
            </div>

            <div class="form-group span-2<?= form_has_error('description') ? ' has-error' : '' ?>">
                <label class="form-label" for="description">Deskripsi <span class="text-dim">(opsional)</span></label>
                <textarea id="description" name="description" class="form-control" rows="5" maxlength="2000" placeholder="Tujuan pengujian, ruang lingkup, teknologi yang dipakai, atau catatan penting lainnya..."><?= $value('description') ?></textarea>
                <?= form_error('description') ?>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn-secondary" href="<?= $target === null ? url('/targets') : url('/targets/' . $target['id']) ?>">Batal</a>
            <button type="submit" class="btn btn-primary"><?= icon('check', 16) ?> <?= $target === null ? 'Simpan Target' : 'Simpan Perubahan' ?></button>
        </div>
    </div>
</form>

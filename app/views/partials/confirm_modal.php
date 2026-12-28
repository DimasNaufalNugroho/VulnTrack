<?php
/**
 * Dialog konfirmasi untuk aksi berisiko (hapus, dll).
 * Dipakai lewat atribut data-confirm="pesan" pada tombol atau form.
 */
?>
<div class="modal-backdrop" id="confirmBackdrop" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="confirmTitle" aria-hidden="true">
        <div class="modal-icon danger"><?= icon('alert', 22) ?></div>
        <h3 id="confirmTitle">Konfirmasi Tindakan</h3>
        <p id="confirmMessage">Apakah Anda yakin?</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" id="confirmCancel">Batal</button>
            <button type="button" class="btn btn-danger" id="confirmOk">Ya, Lanjutkan</button>
        </div>
    </div>
</div>

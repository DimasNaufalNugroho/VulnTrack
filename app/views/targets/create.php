<?php
/** Halaman tambah target. */
$title = 'Tambah Target';
$subtitle = 'Daftarkan aplikasi web yang akan diuji keamanannya.';
$actions = '<a class="btn btn-secondary" href="' . url('/targets') . '">' . icon('arrow-left', 16) . ' Kembali ke Daftar</a>';
$target = null;
$action = url('/targets');
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>
<div class="form-layout">
    <?php include __DIR__ . '/_form.php'; ?>
    <aside class="card tips-card">
        <div class="card-body">
            <h3 class="tips-title"><?= icon('info', 18) ?> Tips Pengisian</h3>
            <ul class="tips-list">
                <li><strong>URL lengkap</strong> memudahkan anggota tim lain membuka aplikasi langsung dari halaman detail.</li>
                <li><strong>Environment</strong> menandai apakah aplikasi yang diuji versi production, staging, atau development.</li>
                <li><strong>Status Diarsipkan</strong> digunakan untuk pengujian yang sudah selesai; target tetap tersimpan dan bisa dibuka kembali kapan saja.</li>
                <li>Setelah target dibuat, catat kerentanannya melalui menu <em>Vulnerabilities</em>.</li>
            </ul>
        </div>
    </aside>
</div>

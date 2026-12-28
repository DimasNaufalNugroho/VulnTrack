<?php
/** Halaman ubah laporan. */
$title = 'Ubah Laporan';
$subtitle = 'Perbarui judul, periode, ringkasan eksekutif, dan metodologi laporan ini.';
$actions = '<a class="btn btn-secondary" href="' . url('/reports/' . $report['id']) . '">' . icon('arrow-left', 16) . ' Kembali ke Laporan</a>';
$action = url('/reports/' . $report['id']);
$hints = [];
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>
<?php include __DIR__ . '/_form.php'; ?>

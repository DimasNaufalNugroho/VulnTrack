<?php
/** Halaman buat laporan baru; temuan target yang dipilih otomatis dimuat ke laporan. */
use App\Models\Target;

$title = 'Buat Laporan';
$subtitle = 'Susun laporan pengujian keamanan dari temuan yang sudah dicatat pada sebuah target.';
$actions = '<a class="btn btn-secondary" href="' . url('/reports') . '">' . icon('arrow-left', 16) . ' Kembali ke Daftar</a>';
$action = url('/reports');

// Statistik temuan tiap target dipakai sebagai petunjuk di bawah pilihan target.
$hints = [];
foreach ($targets as $id => $name) {
    $hints[$id] = Target::vulnerabilityStats((int) $id);
}
$pageScripts = ['reports.js'];
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>
<?php include __DIR__ . '/_form.php'; ?>

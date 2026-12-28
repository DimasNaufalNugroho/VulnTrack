<?php
/**
 * Halaman catat kerentanan baru.
 * $vuln berisi nilai awal (target_id / vektor dari halaman lain), bukan data tersimpan.
 */
use App\Models\OwaspCategory;
use App\Models\Target;

$title = 'Catat Kerentanan';
$subtitle = 'Dokumentasikan satu temuan keamanan lengkap dengan skor CVSS v3.1.';
$actions = '<a class="btn btn-secondary" href="' . url('/vulnerabilities') . '">' . icon('arrow-left', 16) . ' Kembali ke Daftar</a>';
$action = url('/vulnerabilities');
$targets = Target::options();
$owaspOptions = OwaspCategory::options();
$pageScripts = ['cvss.js'];
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>
<?php include __DIR__ . '/_form.php'; ?>

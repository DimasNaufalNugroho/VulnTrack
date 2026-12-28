<?php
/** Halaman ubah kerentanan. */
use App\Models\OwaspCategory;
use App\Models\Target;

$title = 'Ubah Kerentanan';
$subtitle = 'Perbarui detail dan status perbaikan untuk temuan ini.';
$actions = '<a class="btn btn-secondary" href="' . url('/vulnerabilities/' . $vuln['id']) . '">' . icon('arrow-left', 16) . ' Kembali ke Detail</a>';
$action = url('/vulnerabilities/' . $vuln['id']);
$targets = Target::options();
$owaspOptions = OwaspCategory::options();
$pageScripts = ['cvss.js'];
?>

<?php include __DIR__ . '/../partials/page_header.php'; ?>
<?php include __DIR__ . '/_form.php'; ?>

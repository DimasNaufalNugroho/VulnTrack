<?php
declare(strict_types=1);

/**
 * Kumpulan fungsi bantu global yang dipakai di controller dan view.
 * Fungsi e() adalah satu-satunya cara aman untuk mencetak data pengguna (pencegahan XSS).
 */

use App\Core\Auth;

// ---------------------------------------------------------------- Konfigurasi

function config(string $key, mixed $default = null): mixed
{
    $data = $GLOBALS['_config'] ?? [];
    foreach (explode('.', $key) as $segment) {
        if (!is_array($data) || !array_key_exists($segment, $data)) {
            return $default;
        }
        $data = $data[$segment];
    }

    return $data;
}

// ---------------------------------------------------------------- Keamanan & URL

/** Escape output HTML (pencegahan XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Alias e() untuk teks multi-baris: escape lalu ubah baris baru menjadi <br>. */
function e_nl(mixed $value): string
{
    return nl2br(e($value), false);
}

/** IP address klien (hanya REMOTE_ADDR, tidak mempercayai header X-Forwarded-For). */
function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/** Path dasar aplikasi, terdeteksi otomatis, mis. "/vulntrack/public" atau "". */
function base_url(): string
{
    if (defined('APP_BASE_URL')) {
        return APP_BASE_URL;
    }

    static $base = null;
    if ($base === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $base = rtrim(dirname($script), '/');
    }

    return $base;
}

/** Bangun URL aplikasi, contoh: url('targets') -> /vulntrack/public/targets */
function url(string $path = '', array $params = []): string
{
    $path = '/' . ltrim($path, '/');

    if (config('app.url_mode') === 'query') {
        $params = ['route' => ltrim($path, '/')] + $params;
        return base_url() . '/index.php?' . http_build_query($params);
    }

    return base_url() . $path . ($params ? '?' . http_build_query($params) : '');
}

/** URL file statis di folder public/assets. */
function asset(string $path): string
{
    return base_url() . '/assets/' . ltrim($path, '/');
}

/** Arahkan browser ke path aplikasi, lalu hentikan eksekusi. */
function redirect(string $path, array $params = []): never
{
    header('Location: ' . url($path, $params), true, 302);
    exit;
}

/** Path request saat ini relatif terhadap aplikasi, mis. "/targets/3/edit". */
function current_path(): string
{
    if (config('app.url_mode') === 'query') {
        $route = (string) ($_GET['route'] ?? '/');
        return '/' . trim($route, '/');
    }

    $path = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $base = base_url();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }

    return '/' . trim($path, '/');
}

/** Cek menu sidebar aktif berdasarkan awal path. */
function is_active(string $prefix): bool
{
    $path = '/' . trim(current_path(), '/');

    return $prefix === '' ? $path === '/' : ($path === '/' . $prefix || str_starts_with($path, '/' . $prefix . '/'));
}

// ---------------------------------------------------------------- View

/**
 * Render template dari app/views lalu bungkus dengan layout.
 * Setelah render, input lama dan error validasi dibersihkan agar tidak muncul di halaman lain.
 */
function view(string $template, array $data = [], string $layout = 'app'): void
{
    $file = APP_ROOT . '/views/' . $template . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('View tidak ditemukan: ' . $template);
    }

    extract($data, EXTR_SKIP);
    $pageTitle = $pageTitle ?? config('app.name');
    $pageScripts = $pageScripts ?? [];

    ob_start();
    include $file;
    $content = ob_get_clean();

    old_input_clear();
    form_errors_clear();

    if ($layout === '') {
        echo $content;
        return;
    }

    require APP_ROOT . '/views/layouts/' . $layout . '.php';
}

// ---------------------------------------------------------------- Flash, input lama, error validasi

/** Simpan (dengan pesan) atau ambil (tanpa pesan) pesan sekali-pakai. */
function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    if (isset($_SESSION['_flash'][$key])) {
        $value = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    return null;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old_input'][$key] ?? $default;
}

function old_input_set(array $data): void
{
    $_SESSION['_old_input'] = $data;
}

function old_input_clear(): void
{
    unset($_SESSION['_old_input']);
}

function form_errors_set(array $errors): void
{
    $_SESSION['_form_errors'] = $errors;
}

function form_errors(): array
{
    return $_SESSION['_form_errors'] ?? [];
}

function form_has_error(string $field): bool
{
    return isset($_SESSION['_form_errors'][$field]);
}

function form_error(string $field): string
{
    $errors = form_errors();

    return isset($errors[$field]) ? '<p class="field-error">' . e($errors[$field]) . '</p>' : '';
}

function form_errors_clear(): void
{
    unset($_SESSION['_form_errors']);
}

/** Simpan error validasi + input lama, lalu kembali ke form (pola Post/Redirect/Get). */
function redirect_back_with_errors(string $path, array $errors, array $input): never
{
    form_errors_set($errors);
    old_input_set($input);
    redirect($path);
}

// ---------------------------------------------------------------- Autentikasi

function auth_user(): ?array
{
    return Auth::user();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Auth::csrfToken()) . '">';
}

/** Ambil input POST yang sudah di-trim (string saja). */
function post_input(array $keys): array
{
    $data = [];
    foreach ($keys as $key) {
        $value = $_POST[$key] ?? '';
        $data[$key] = is_string($value) ? trim($value) : '';
    }

    return $data;
}

// ---------------------------------------------------------------- Tanggal & teks

/** Format tanggal Indonesia, mis. "26 Des 2026". */
function format_date(?string $date): string
{
    if ($date === null || $date === '' || !($ts = strtotime($date))) {
        return '-';
    }
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    return date('j ', $ts) . $months[(int) date('n', $ts) - 1] . date(' Y', $ts);
}

/** Format tanggal Indonesia lengkap untuk laporan, mis. "26 Desember 2026". */
function format_date_long(?string $date): string
{
    if ($date === null || $date === '' || !($ts = strtotime($date))) {
        return '-';
    }
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    return date('j ', $ts) . $months[(int) date('n', $ts) - 1] . date(' Y', $ts);
}

/** Kalimat ringkasan jumlah temuan dan skor untuk laporan (dipakai halaman laporan dan PDF). */
function report_overview_text(array $stats): string
{
    $total = (int) ($stats['total'] ?? 0);
    $open = (int) ($stats['open'] ?? 0);
    $fixed = (int) ($stats['fixed'] ?? 0);
    $others = $total - $open - $fixed;

    $text = 'Berdasarkan data yang tercatat di VulnTrack, target ini memiliki ' . $total . ' temuan: '
        . $open . ' di antaranya masih terbuka atau sedang diperbaiki dan ' . $fixed . ' sudah diperbaiki';
    if ($others > 0) {
        $text .= ', sementara ' . $others . ' lainnya berstatus diterima sebagai risiko atau positif palsu';
    }

    return $text . '. Rata-rata skor CVSS temuan adalah ' . number_format((float) ($stats['avg_score'] ?? 0), 1)
        . ' dan skor tertinggi ' . number_format((float) ($stats['max_score'] ?? 0), 1) . ' dari skala 10.';
}

/** Waktu relatif Indonesia, mis. "2 jam yang lalu". */
function time_ago(?string $datetime): string
{
    if ($datetime === null || $datetime === '' || !($ts = strtotime($datetime))) {
        return '-';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'baru saja';
    }
    $units = [[31536000, 'tahun'], [2592000, 'bulan'], [604800, 'minggu'], [86400, 'hari'], [3600, 'jam'], [60, 'menit']];
    foreach ($units as [$seconds, $label]) {
        if ($diff >= $seconds) {
            return floor($diff / $seconds) . ' ' . $label . ' yang lalu';
        }
    }

    return 'baru saja';
}

/** Potong teks panjang dengan elipsis. */
function str_limit(string $text, int $limit = 60): string
{
    return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit - 1) . '…' : $text;
}

/** Inisial nama untuk avatar, mis. "Rizky Pratama" -> "RP". */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '?', 0, 1);
    $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
}

// ---------------------------------------------------------------- Label domain

function severity_label(string $severity): string
{
    return ['critical' => 'Critical', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low', 'info' => 'Info'][$severity] ?? ucfirst($severity);
}

function vuln_status_label(string $status): string
{
    return [
        'open'           => 'Terbuka',
        'in_progress'    => 'Sedang Diperbaiki',
        'fixed'          => 'Sudah Diperbaiki',
        'accepted_risk'  => 'Risiko Diterima',
        'false_positive' => 'False Positive',
    ][$status] ?? $status;
}

function environment_label(string $environment): string
{
    return ['production' => 'Production', 'staging' => 'Staging', 'development' => 'Development'][$environment] ?? $environment;
}

function target_status_label(string $status): string
{
    return ['active' => 'Aktif', 'archived' => 'Diarsipkan'][$status] ?? $status;
}

function report_type_label(string $type): string
{
    return [
        'penetration_test'      => 'Penetration Testing',
        'vulnerability_assessment' => 'Vulnerability Assessment',
        'retest'                => 'Retest (Verifikasi Perbaikan)',
    ][$type] ?? $type;
}

/** Daftar pilihan untuk dropdown, dipakai di form dan filter. */
function vuln_status_options(): array
{
    return [
        'open'           => vuln_status_label('open'),
        'in_progress'    => vuln_status_label('in_progress'),
        'fixed'          => vuln_status_label('fixed'),
        'accepted_risk'  => vuln_status_label('accepted_risk'),
        'false_positive' => vuln_status_label('false_positive'),
    ];
}

function severity_options(): array
{
    return ['critical' => 'Critical', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low', 'info' => 'Info'];
}

/** Warna avatar dari daftar palet (dipakai di Profile Settings). */
function avatar_colors(): array
{
    return ['#6366f1', '#8b5cf6', '#3b82f6', '#06b6d4', '#10b981', '#f59e0b', '#ef4444', '#ec4899'];
}

// ---------------------------------------------------------------- Badge

/** Badge tingkat keparahan, mis. "● Critical 9.8". */
function severity_badge(string $severity, ?float $score = null): string
{
    $text = severity_label($severity) . ($score !== null ? ' ' . number_format($score, 1) : '');

    return '<span class="badge sev-' . e($severity) . '"><span class="dot"></span>' . e($text) . '</span>';
}

/** Badge status perbaikan kerentanan. */
function status_badge(string $status): string
{
    return '<span class="badge status-' . e($status) . '"><span class="dot"></span>' . e(vuln_status_label($status)) . '</span>';
}

/** Badge environment target. */
function environment_badge(string $environment): string
{
    return '<span class="badge env-' . e($environment) . '">' . e(environment_label($environment)) . '</span>';
}

/** Chip metode HTTP (GET, POST, ...). */
function method_chip(string $method): string
{
    return '<span class="method method-' . e(strtolower($method)) . '">' . e(strtoupper($method)) . '</span>';
}

/** Avatar berwarna dengan inisial nama. */
function avatar_tag(string $name, string $color, string $size = 'md'): string
{
    return '<span class="avatar avatar-' . e($size) . '" style="background:' . e($color) . '" title="' . e($name) . '">'
        . e(initials($name)) . '</span>';
}

// ---------------------------------------------------------------- Elemen form
// Semua nilai dicetak lewat e() agar aman dari XSS. Nilai lama (old) dipakai lebih dulu
// jika form gagal validasi, sehingga pengguna tidak perlu mengetik ulang.

function input_field(string $name, string $label, array $opts = []): string
{
    $type = $opts['type'] ?? 'text';
    $value = e(old($name, $opts['value'] ?? ''));
    $attrs = '';
    foreach ($opts['attrs'] ?? [] as $key => $val) {
        $attrs .= ' ' . e($key) . '="' . e($val) . '"';
    }

    return '<div class="form-group' . (form_has_error($name) ? ' has-error' : '') . '">'
        . '<label class="form-label" for="' . e($name) . '">' . e($label)
        . (empty($opts['optional']) ? ' <span class="req">*</span>' : '') . '</label>'
        . (empty($opts['hint']) ? '' : '<p class="form-hint">' . e($opts['hint']) . '</p>')
        . '<input type="' . e($type) . '" id="' . e($name) . '" name="' . e($name) . '" value="' . $value
        . '" class="form-control" ' . $attrs . '>'
        . form_error($name) . '</div>';
}

function select_field(string $name, string $label, array $options, array $opts = []): string
{
    $selected = old($name, $opts['selected'] ?? '');
    $placeholder = $opts['placeholder'] ?? '-- Pilih --';
    $attrs = '';
    foreach ($opts['attrs'] ?? [] as $key => $val) {
        $attrs .= ' ' . e($key) . '="' . e($val) . '"';
    }

    $html = '<div class="form-group' . (form_has_error($name) ? ' has-error' : '') . '">'
        . '<label class="form-label" for="' . e($name) . '">' . e($label)
        . (empty($opts['optional']) ? ' <span class="req">*</span>' : '') . '</label>'
        . (empty($opts['hint']) ? '' : '<p class="form-hint">' . e($opts['hint']) . '</p>')
        . '<select id="' . e($name) . '" name="' . e($name) . '" class="form-control" ' . $attrs . '>'
        . '<option value="">' . e($placeholder) . '</option>';

    foreach ($options as $value => $text) {
        $html .= '<option value="' . e($value) . '"'
            . ((string) $selected === (string) $value ? ' selected' : '') . '>' . e($text) . '</option>';
    }

    return $html . '</select>' . form_error($name) . '</div>';
}

function textarea_field(string $name, string $label, array $opts = []): string
{
    $value = e(old($name, $opts['value'] ?? ''));
    $attrs = '';
    foreach ($opts['attrs'] ?? [] as $key => $val) {
        $attrs .= ' ' . e($key) . '="' . e($val) . '"';
    }

    return '<div class="form-group' . (form_has_error($name) ? ' has-error' : '') . '">'
        . '<label class="form-label" for="' . e($name) . '">' . e($label)
        . (empty($opts['optional']) ? ' <span class="req">*</span>' : '') . '</label>'
        . (empty($opts['hint']) ? '' : '<p class="form-hint">' . e($opts['hint']) . '</p>')
        . '<textarea id="' . e($name) . '" name="' . e($name) . '" class="form-control' . (empty($opts['code']) ? '' : ' code')
        . '" rows="' . (int) ($opts['rows'] ?? 4) . '" ' . $attrs . '>' . $value . '</textarea>'
        . form_error($name) . '</div>';
}

/** Tombol submit dengan CSRF token, dipakai bersama form_field_open(). */
function form_open(string $action, array $opts = []): string
{
    return '<form method="POST" action="' . e($action) . '" class="' . e($opts['class'] ?? '') . '"'
        . (empty($opts['id']) ? '' : ' id="' . e($opts['id']) . '"')
        . (empty($opts['data']) ? '' : ' ' . e($opts['data']))
        . '>' . csrf_field();
}

/** Ringkasan jumlah kerentanan per tingkat pada satu baris (dipakai di tabel target). */
function severity_mini(array $counts): string
{
    $html = '<div class="sev-mini">';
    foreach (['critical', 'high', 'medium', 'low', 'info'] as $severity) {
        $count = (int) ($counts[$severity] ?? 0);
        $html .= '<span class="sev-mini-item sev-' . e($severity) . '" title="' . e(severity_label($severity)) . '">'
            . '<span class="dot"></span>' . $count . '</span>';
    }

    return $html . '</div>';
}

// ---------------------------------------------------------------- Ikon SVG
// Ikon garis (terinspirasi Feather Icons, lisensi MIT) agar tidak perlu memuat
// pustaka eksternal dan tetap tampil saat offline.

function icon(string $name, int $size = 20, string $class = ''): string
{
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'target'    => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
        'bug'       => '<path d="M8 2l1.5 2.5M16 2l-1.5 2.5"/><rect x="7" y="7" width="10" height="12" rx="5"/><path d="M2 13h5M17 13h5M4 7l3.5 2.5M20 7l-3.5 2.5M4 20l3.5-2.5M20 20l-3.5-2.5M12 7v12"/>',
        'calculator' => '<rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><path d="M8 11h.01M12 11h.01M16 11h.01M8 15h.01M12 15h.01M16 15h.01M8 19h.01M12 19h.01M16 19h.01"/>',
        'report'    => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'settings'  => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'bell'      => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'chevron'   => '<polyline points="6 9 12 15 18 9"/>',
        'plus'      => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'edit'      => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'trash'     => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'eye'       => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'menu'      => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'download'  => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'printer'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'x'         => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'copy'      => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'check'     => '<polyline points="20 6 9 17 4 12"/>',
        'arrow-left' => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'activity'  => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'link'      => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'info'      => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'filter'    => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        'alert'     => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'box'       => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>',
    ];

    if (! isset($paths[$name])) {
        return '';
    }

    return '<svg class="icon ' . e($class) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" '
        . 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $paths[$name] . '</svg>';
}

/** Ikon untuk setiap jenis aktivitas pada log. */
function activity_icon(string $action): string
{
    return [
        'login' => 'user', 'logout' => 'logout', 'create' => 'plus', 'update' => 'edit', 'delete' => 'trash',
        'status' => 'check', 'export' => 'download', 'password' => 'lock',
    ][$action] ?? 'activity';
}

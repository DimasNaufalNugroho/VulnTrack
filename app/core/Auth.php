<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\ActivityLog;
use App\Models\LoginAttempt;
use App\Models\User;

/**
 * Autentikasi dan perlindungan sesi.
 *
 * - Kata sandi diverifikasi dengan password_verify() (bcrypt).
 * - ID sesi diperbarui saat login dan setiap 15 menit (mengurangi risiko session fixation).
 * - Sesi berakhir setelah melewati batas waktu idle.
 * - Sesi diikat ke fingerprint User-Agent browser (deteksi session hijacking).
 * - Semua request POST wajib membawa token CSRF.
 */
final class Auth
{
    /** Hash dummy untuk menyamakan waktu respons ketika username tidak ditemukan. */
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    /** Kata sandi bawaan dari file SQL; pengguna akan diingatkan untuk menggantinya. */
    private const DEFAULT_PASSWORD = 'Admin123!';

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        return (int) ($_SESSION['user']['id'] ?? 0);
    }

    /** Perbarui data pengguna di sesi (dipanggil setelah profil diubah). */
    public static function refresh(array $user): void
    {
        $_SESSION['user'] = [
            'id'           => (int) $user['id'],
            'name'         => $user['name'],
            'username'     => $user['username'],
            'email'        => $user['email'],
            'avatar_color' => $user['avatar_color'],
        ];
    }

    /** Jalankan di setiap request: cek batas waktu idle dan fingerprint browser. */
    public static function guard(): void
    {
        if (!self::check()) {
            return;
        }

        $now = time();
        $lifetime = (int) config('app.session_lifetime');

        if (($now - (int) ($_SESSION['_last_activity'] ?? $now)) > $lifetime) {
            self::endSession('Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan masuk kembali.');
            return;
        }

        $fingerprint = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if (isset($_SESSION['_fingerprint']) && !hash_equals($_SESSION['_fingerprint'], $fingerprint)) {
            self::endSession('Sesi tidak lagi valid untuk browser ini. Silakan masuk kembali.');
            return;
        }

        $_SESSION['_last_activity'] = $now;

        // Perbarui ID sesi secara berkala agar satu ID tidak dipakai terlalu lama.
        if (!isset($_SESSION['_created_at']) || ($now - (int) $_SESSION['_created_at']) > 900) {
            session_regenerate_id(true);
            $_SESSION['_created_at'] = $now;
        }
    }

    /** Coba login. Mengembalikan ['ok' => bool, 'message' => string]. */
    public static function attempt(string $identifier, string $password): array
    {
        $ip = client_ip();

        if (LoginAttempt::isBlocked($identifier, $ip)) {
            return ['ok' => false, 'message' => 'Terlalu banyak percobaan login yang gagal. Silakan coba lagi dalam 5 menit.'];
        }

        $user = User::findByIdentifier($identifier);

        // password_verify tetap dipanggil walau user tidak ada, agar waktu respons seragam.
        $hash = $user['password'] ?? self::DUMMY_HASH;
        if ($user && password_verify($password, $hash)) {
            LoginAttempt::clearFailed($identifier, $ip);
            self::login($user);

            return [
                'ok'               => true,
                'message'          => '',
                'default_password' => password_verify(self::DEFAULT_PASSWORD, $hash),
            ];
        }

        LoginAttempt::record($identifier, $ip, false);
        return ['ok' => false, 'message' => 'Username/email atau kata sandi salah.'];
    }

    /** Buat sesi baru untuk pengguna yang berhasil login. */
    public static function login(array $user): void
    {
        session_regenerate_id(true); // wajib: hindari session fixation
        self::refresh($user);
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        $_SESSION['_last_activity'] = time();
        $_SESSION['_created_at'] = time();
        $_SESSION['_fingerprint'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));

        User::updateLastLogin((int) $user['id']);
        ActivityLog::log('login', 'user', (int) $user['id'], 'Login ke sistem');
    }

    /** Hapus sesi karena berakhir, lalu buat sesi baru hanya untuk menampilkan pesan. */
    private static function endSession(string $message): void
    {
        self::logout(false);
        session_start();
        flash('warning', $message);
    }

    /** Hapus sesi dan cookie sesi. $logActivity = false saat sesi berakhir otomatis. */
    public static function logout(bool $logActivity = true): void
    {
        if ($logActivity && self::check()) {
            ActivityLog::log('logout', 'user', self::id(), 'Logout dari sistem');
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }

    /** Token CSRF untuk sesi ini (dibuat sekali per sesi). */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    /** Verifikasi token CSRF pada request POST. Gagal -> halaman 419 dan hentikan. */
    public static function verifyCsrf(): void
    {
        $sent = $_POST['_token'] ?? null;

        if (!is_string($sent) || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $sent)) {
            if (!self::check()) {
                // Belum login (mis. sesi habis saat form login terbuka): kembali ke form login.
                flash('error', 'Sesi telah berakhir. Silakan masuk kembali.');
                redirect('/login');
            }

            http_response_code(419);
            view('errors/message', [
                'code'    => 419,
                'title'   => 'Halaman Kedaluwarsa',
                'message' => 'Token keamanan (CSRF) tidak valid. Halaman ini mungkin sudah dibuka terlalu lama. Silakan muat ulang lalu coba lagi.',
            ]);
            exit;
        }
    }
}

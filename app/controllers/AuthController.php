<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;

/** Login dan logout administrator. */
final class AuthController extends Controller
{
    public function __construct()
    {
        parent::__construct(false); // halaman login tidak mewajibkan sesi
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/dashboard');
        }

        view('auth/login', ['pageTitle' => 'Masuk'], 'auth');
    }

    public function login(): void
    {
        $this->requirePost();
        Auth::verifyCsrf();

        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($identifier === '' || $password === '') {
            redirect_back_with_errors('/login', ['identifier' => 'Username/email dan kata sandi wajib diisi.'], ['identifier' => $identifier]);
        }

        $result = Auth::attempt($identifier, $password);

        if (! $result['ok']) {
            redirect_back_with_errors('/login', ['identifier' => $result['message']], ['identifier' => $identifier]);
        }

        if (! empty($result['default_password'])) {
            flash('warning', 'Anda masih memakai kata sandi bawaan. Segera ganti melalui Profile Settings.');
        }

        // Kembali ke halaman yang tadi diminta (jika ada), jika tidak ke dashboard.
        $intended = (string) ($_SESSION['_intended_url'] ?? '');
        unset($_SESSION['_intended_url']);
        flash('success', 'Selamat datang, ' . Auth::user()['name'] . '!');

        redirect($intended !== '' && str_starts_with($intended, '/') ? $intended : '/dashboard');
    }

    public function logout(): void
    {
        $this->requirePost();
        Auth::verifyCsrf();

        Auth::logout();

        // Sesi lama sudah dihapus; buat sesi baru hanya untuk menampilkan pesan.
        session_start();
        flash('success', 'Anda telah keluar dari sistem.');
        redirect('/login');
    }
}

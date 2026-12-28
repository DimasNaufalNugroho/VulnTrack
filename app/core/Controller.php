<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Kelas dasar semua controller.
 * Secara default halaman hanya bisa dibuka setelah login; AuthController
 * memanggil parent::__construct(false) karena halaman login tidak butuh sesi.
 */
abstract class Controller
{
    protected ?array $user = null;

    public function __construct(bool $requireAuth = true)
    {
        Auth::guard();

        if ($requireAuth && ! Auth::check()) {
            // Simpan halaman yang ingin dibuka agar bisa kembali ke sana setelah login.
            $_SESSION['_intended_url'] = current_path();
            redirect('/login');
        }

        $this->user = Auth::user();
    }

    /** Pastikan request adalah POST (pengaman tambahan untuk aksi yang mengubah data). */
    protected function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Metode tidak diizinkan.');
        }
    }

    /** Hentikan request dengan halaman kesalahan (404, 405, dll). */
    protected function abort(int $code, string $title, string $message): never
    {
        http_response_code($code);
        view('errors/message', ['code' => $code, 'title' => $title, 'message' => $message]);
        exit;
    }

    /** Halaman 404 untuk data yang tidak ditemukan. */
    protected function abortNotFound(string $what): never
    {
        $this->abort(404, 'Data Tidak Ditemukan', $what . ' yang Anda cari tidak tersedia atau sudah dihapus.');
    }
}

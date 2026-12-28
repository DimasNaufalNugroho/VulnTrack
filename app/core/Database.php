<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/**
 * Koneksi database tunggal (Singleton) menggunakan PHP PDO.
 * Semua kueri di aplikasi ini melewati objek ini dengan prepared statement.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $db = config('db');
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $db['host'],
                $db['port'],
                $db['name'],
                $db['charset']
            );

            try {
                self::$pdo = new PDO($dsn, $db['user'], $db['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // kesalahan melempar exception
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // hasil berupa array asosiatif
                    PDO::ATTR_EMULATE_PREPARES   => false,                    // prepared statement asli MySQL
                    PDO::ATTR_STRINGIFY_FETCHES  => false,                    // angka tetap angka
                ]);
            } catch (PDOException $e) {
                // Koneksi gagal: tampilkan halaman bantu, bukan pesan mentah.
                http_response_code(500);
                view('errors/db', ['detail' => DEBUG ? $e->getMessage() : ''], '');
                exit;
            }
        }

        return self::$pdo;
    }
}

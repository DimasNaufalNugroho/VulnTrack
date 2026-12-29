<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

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
                $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ];
                // Aktifkan SSL otomatis jika berjalan di server Linux/Vercel (bukan localhost)
                if ($db['host'] !== '127.0.0.1' && $db['host'] !== 'localhost') {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
                }

                self::$pdo = new PDO($dsn, $db['user'], $db['pass'], $options);
                    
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

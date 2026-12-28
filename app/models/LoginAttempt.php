<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Catatan percobaan login untuk membatasi brute-force.
 * Setelah 5 percobaan gagal dalam 5 menit (per username atau per IP), login ditolak sementara.
 */
final class LoginAttempt
{
    public const MAX_ATTEMPTS = 5;
    private const WINDOW_MINUTES = 5;

    public static function record(string $identifier, string $ip, bool $success): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO login_attempts (identifier, ip_address, success) VALUES (:identifier, :ip, :success)'
        );
        $stmt->execute(['identifier' => mb_substr($identifier, 0, 120), 'ip' => $ip, 'success' => $success ? 1 : 0]);

        // Bersihkan catatan lama agar tabel tidak membengkak.
        Database::pdo()->exec('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
    }

    /** Jumlah percobaan gagal dalam jendela waktu, dihitung per username dan per IP. */
    public static function isBlocked(string $identifier, string $ip): bool
    {
        $sql = 'SELECT
            SUM(CASE WHEN identifier = :identifier THEN 1 ELSE 0 END) AS by_identifier,
            SUM(CASE WHEN ip_address = :ip THEN 1 ELSE 0 END) AS by_ip
            FROM login_attempts
            WHERE success = 0 AND created_at >= NOW() - INTERVAL :minutes MINUTE
              AND (identifier = :identifier2 OR ip_address = :ip2)';

        $stmt = Database::pdo()->prepare($sql);
        $stmt->bindValue(':identifier', $identifier, \PDO::PARAM_STR);
        $stmt->bindValue(':identifier2', $identifier, \PDO::PARAM_STR);
        $stmt->bindValue(':ip', $ip, \PDO::PARAM_STR);
        $stmt->bindValue(':ip2', $ip, \PDO::PARAM_STR);
        $stmt->bindValue(':minutes', self::WINDOW_MINUTES, \PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch() ?: [];

        return (int) ($row['by_identifier'] ?? 0) >= self::MAX_ATTEMPTS
            || (int) ($row['by_ip'] ?? 0) >= self::MAX_ATTEMPTS * 2;
    }

    /** Hapus catatan gagal setelah login berhasil. */
    public static function clearFailed(string $identifier, string $ip): void
    {
        $stmt = Database::pdo()->prepare(
            'DELETE FROM login_attempts WHERE success = 0 AND (identifier = :identifier OR ip_address = :ip)'
        );
        $stmt->execute(['identifier' => $identifier, 'ip' => $ip]);
    }
}

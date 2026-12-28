<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Data dan statistik pengguna (admin). */
final class User
{
    public static function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT id, name, username, email, avatar_color, last_login_at, created_at FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    /** Cari pengguna berdasarkan username atau email (untuk login). */
    public static function findByIdentifier(string $identifier): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE username = :username OR email = :email LIMIT 1');
        $stmt->execute(['username' => $identifier, 'email' => $identifier]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public static function updateLastLogin(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Perbarui profil (tanpa kata sandi). */
    public static function updateProfile(int $id, array $data): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE users SET name = :name, username = :username, email = :email, avatar_color = :avatar_color WHERE id = :id'
        );
        $stmt->execute([
            'name'         => $data['name'],
            'username'     => $data['username'],
            'email'        => $data['email'],
            'avatar_color' => $data['avatar_color'],
            'id'           => $id,
        ]);
    }

    /** Simpan hash kata sandi baru (hasil password_hash). */
    public static function updatePassword(int $id, string $hash): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET password = :password WHERE id = :id');
        $stmt->execute(['password' => $hash, 'id' => $id]);
    }

    /** Ringkasan kontribusi pengguna untuk halaman Profile. */
    public static function stats(int $id): array
    {
        $pdo = Database::pdo();
        $sql = 'SELECT
            (SELECT COUNT(*) FROM targets WHERE user_id = :id) AS targets,
            (SELECT COUNT(*) FROM vulnerabilities WHERE user_id = :id2) AS vulnerabilities,
            (SELECT COUNT(*) FROM reports WHERE user_id = :id3) AS reports';

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $id, 'id2' => $id, 'id3' => $id]);

        return $stmt->fetch() ?: ['targets' => 0, 'vulnerabilities' => 0, 'reports' => 0];
    }
}

<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** OWASP Top 10 2021: daftar kategori untuk mengelompokkan kerentanan. */
final class OwaspCategory
{
    /** Semua kategori, urut berdasarkan kode (A01 .. A10). */
    public static function all(): array
    {
        return Database::pdo()->query('SELECT * FROM owasp_categories ORDER BY code ASC')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM owasp_categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function findByCode(string $code): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM owasp_categories WHERE code = :code');
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /** Daftar pilihan untuk <select>: id => "A01:2021 - Broken Access Control". */
    public static function options(): array
    {
        $options = [];
        foreach (self::all() as $category) {
            $options[(int) $category['id']] = $category['code'] . ' - ' . $category['name'];
        }

        return $options;
    }
}

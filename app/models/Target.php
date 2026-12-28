<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/** Target pengujian: aplikasi web/API yang diuji keamanannya. */
final class Target
{
    public const ENVIRONMENTS = ['production', 'staging', 'development'];
    public const STATUSES = ['active', 'archived'];

    /**
     * Daftar target dengan filter, urutan, dan paginasi.
     * Filter: q, environment, status, sort (newest|name|risk), page.
     */
    public static function paginate(array $filters, int $perPage = 8): array
    {
        [$where, $params] = self::buildWhere($filters);

        $sort = match ($filters['sort'] ?? 'newest') {
            'name' => 't.name ASC',
            'risk' => 'vuln_critical DESC, vuln_high DESC, vuln_total DESC',
            default => 't.created_at DESC, t.id DESC',
        };

        $sql = 'SELECT t.*, u.name AS creator_name,
                       COALESCE(s.total, 0) AS vuln_total,
                       COALESCE(s.critical, 0) AS vuln_critical,
                       COALESCE(s.high, 0) AS vuln_high,
                       COALESCE(s.medium, 0) AS vuln_medium,
                       COALESCE(s.low, 0) AS vuln_low,
                       COALESCE(s.info, 0) AS vuln_info,
                       COALESCE(s.open_count, 0) AS vuln_open,
                       COALESCE(s.fixed_count, 0) AS vuln_fixed
                FROM targets t
                LEFT JOIN users u ON u.id = t.user_id
                LEFT JOIN (
                    SELECT target_id,
                           COUNT(*) AS total,
                           SUM(severity = \'critical\') AS critical,
                           SUM(severity = \'high\') AS high,
                           SUM(severity = \'medium\') AS medium,
                           SUM(severity = \'low\') AS low,
                           SUM(severity = \'info\') AS info,
                           SUM(status IN (\'open\', \'in_progress\')) AS open_count,
                           SUM(status = \'fixed\') AS fixed_count
                    FROM vulnerabilities
                    GROUP BY target_id
                ) s ON s.target_id = t.id
                WHERE ' . $where . '
                ORDER BY ' . $sort;

        $items = self::fetchPage($sql, $params, (int) ($filters['page'] ?? 1), $perPage);

        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM targets t WHERE ' . $where);
        $stmt->execute($params);

        return ['items' => $items, 'total' => (int) $stmt->fetchColumn()];
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT t.*, u.name AS creator_name FROM targets t LEFT JOIN users u ON u.id = t.user_id WHERE t.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /** Statistik kerentanan untuk satu target (dipakai di halaman detail). */
    public static function vulnerabilityStats(int $id): array
    {
        $sql = 'SELECT
                    COUNT(*) AS total,
                    SUM(severity = \'critical\') AS critical,
                    SUM(severity = \'high\') AS high,
                    SUM(severity = \'medium\') AS medium,
                    SUM(severity = \'low\') AS low,
                    SUM(severity = \'info\') AS info,
                    SUM(status IN (\'open\', \'in_progress\')) AS open_count,
                    SUM(status = \'fixed\') AS fixed_count,
                    COALESCE(AVG(cvss_score), 0) AS avg_score,
                    COALESCE(MAX(cvss_score), 0) AS max_score
                FROM vulnerabilities WHERE target_id = :id';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch() ?: [];

        return [
            'total'      => (int) ($row['total'] ?? 0),
            'critical'   => (int) ($row['critical'] ?? 0),
            'high'       => (int) ($row['high'] ?? 0),
            'medium'     => (int) ($row['medium'] ?? 0),
            'low'        => (int) ($row['low'] ?? 0),
            'info'       => (int) ($row['info'] ?? 0),
            'open'       => (int) ($row['open_count'] ?? 0),
            'fixed'      => (int) ($row['fixed_count'] ?? 0),
            'avg_score'  => round((float) ($row['avg_score'] ?? 0), 1),
            'max_score'  => (float) ($row['max_score'] ?? 0),
        ];
    }

    public static function create(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO targets (user_id, name, url, environment, status, description)
             VALUES (:user_id, :name, :url, :environment, :status, :description)'
        );
        $stmt->execute([
            'user_id'     => $data['user_id'],
            'name'        => $data['name'],
            'url'         => $data['url'],
            'environment' => $data['environment'],
            'status'      => $data['status'],
            'description' => $data['description'] ?: null,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE targets SET name = :name, url = :url, environment = :environment, status = :status, description = :description
             WHERE id = :id'
        );
        $stmt->execute([
            'name'        => $data['name'],
            'url'         => $data['url'],
            'environment' => $data['environment'],
            'status'      => $data['status'],
            'description' => $data['description'] ?: null,
            'id'          => $id,
        ]);
    }

    /** Hapus target; kerentanan dan laporan terkait ikut terhapus (ON DELETE CASCADE). */
    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM targets WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Pilihan untuk dropdown: hanya target aktif lebih dulu. */
    public static function options(bool $activeOnly = false): array
    {
        $sql = 'SELECT id, name, url, status FROM targets' . ($activeOnly ? ' WHERE status = \'active\'' : '')
            . ' ORDER BY status = \'archived\', name ASC';
        $options = [];
        foreach (Database::pdo()->query($sql)->fetchAll() as $row) {
            $options[(int) $row['id']] = $row['name'] . ($row['status'] === 'archived' ? ' (Diarsipkan)' : '');
        }

        return $options;
    }

    /** Target dengan risiko tertinggi untuk dashboard. */
    public static function topRisky(int $limit = 5): array
    {
        $sql = 'SELECT t.id, t.name, t.url,
                       COALESCE(s.total, 0) AS vuln_total,
                       COALESCE(s.critical, 0) AS vuln_critical,
                       COALESCE(s.high, 0) AS vuln_high,
                       COALESCE(s.open_count, 0) AS vuln_open
                FROM targets t
                LEFT JOIN (
                    SELECT target_id, COUNT(*) AS total,
                           SUM(severity = \'critical\') AS critical,
                           SUM(severity = \'high\') AS high,
                           SUM(status IN (\'open\', \'in_progress\')) AS open_count
                    FROM vulnerabilities GROUP BY target_id
                ) s ON s.target_id = t.id
                WHERE t.status = \'active\'
                ORDER BY vuln_critical DESC, vuln_high DESC, vuln_total DESC
                LIMIT :limit';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function countByStatus(): array
    {
        $rows = Database::pdo()->query('SELECT status, COUNT(*) AS total FROM targets GROUP BY status')->fetchAll();
        $counts = ['active' => 0, 'archived' => 0];
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }

        return $counts;
    }

    /** WHERE clause + parameter untuk filter daftar target. */
    private static function buildWhere(array $filters): array
    {
        $clauses = [];
        $params = [];

        if (! empty($filters['q'])) {
            $clauses[] = '(t.name LIKE :q1 OR t.url LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . $filters['q'] . '%';
        }
        if (in_array($filters['environment'] ?? '', self::ENVIRONMENTS, true)) {
            $clauses[] = 't.environment = :environment';
            $params['environment'] = $filters['environment'];
        }
        if (in_array($filters['status'] ?? '', self::STATUSES, true)) {
            $clauses[] = 't.status = :status';
            $params['status'] = $filters['status'];
        }

        return [$clauses ? implode(' AND ', $clauses) : '1 = 1', $params];
    }

    /** Jalankan kueri dengan LIMIT/OFFSET (parameter wajib integer pada prepared statement asli). */
    private static function fetchPage(string $sql, array $params, int $page, int $perPage): array
    {
        $stmt = Database::pdo()->prepare($sql . ' LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, ($page - 1)) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}

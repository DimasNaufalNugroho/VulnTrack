<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/** Laporan pengujian keamanan untuk sebuah target. */
final class Report
{
    public const TYPES = ['penetration_test', 'vulnerability_assessment', 'retest'];

    /** Kolom tambahan dari JOIN untuk menampilkan laporan. */
    private const SELECT = 'SELECT r.*, t.name AS target_name, t.url AS target_url, u.name AS author_name,
                                   (SELECT COUNT(*) FROM vulnerabilities v WHERE v.target_id = r.target_id) AS vuln_total
                            FROM reports r
                            INNER JOIN targets t ON t.id = r.target_id
                            LEFT JOIN users u ON u.id = r.user_id';

    public static function paginate(array $filters, int $perPage = 8): array
    {
        $clauses = [];
        $params = [];

        if (! empty($filters['q'])) {
            $clauses[] = '(r.title LIKE :q1 OR r.report_no LIKE :q2 OR t.name LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $filters['q'] . '%';
        }
        if (in_array($filters['type'] ?? '', self::TYPES, true)) {
            $clauses[] = 'r.report_type = :type';
            $params['type'] = $filters['type'];
        }
        $where = $clauses ? implode(' AND ', $clauses) : '1 = 1';

        $stmt = Database::pdo()->prepare(self::SELECT . ' WHERE ' . $where . ' ORDER BY r.created_at DESC, r.id DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, ((int) ($filters['page'] ?? 1)) - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        $count = Database::pdo()->prepare('SELECT COUNT(*) FROM reports r INNER JOIN targets t ON t.id = r.target_id WHERE ' . $where);
        $count->execute($params);

        return ['items' => $stmt->fetchAll(), 'total' => (int) $count->fetchColumn()];
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(self::SELECT . ' WHERE r.id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /** Nomor laporan berurutan per tahun, mis. VTR-2026-0001. */
    public static function nextReportNo(): string
    {
        $year = date('Y');
        $stmt = Database::pdo()->prepare(
            "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(report_no, '-', -1) AS UNSIGNED)), 0) + 1
             FROM reports WHERE report_no LIKE :prefix"
        );
        $stmt->bindValue(':prefix', 'VTR-' . $year . '-%', PDO::PARAM_STR);
        $stmt->execute();

        return sprintf('VTR-%s-%04d', $year, (int) $stmt->fetchColumn());
    }

    public static function create(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO reports (report_no, target_id, user_id, title, report_type, period_start, period_end, summary, methodology)
             VALUES (:report_no, :target_id, :user_id, :title, :report_type, :period_start, :period_end, :summary, :methodology)'
        );
        $stmt->execute([
            'report_no'    => self::nextReportNo(),
            'target_id'    => (int) $data['target_id'],
            'user_id'      => (int) $data['user_id'],
            'title'        => $data['title'],
            'report_type'  => $data['report_type'],
            'period_start' => $data['period_start'] ?: null,
            'period_end'   => $data['period_end'] ?: null,
            'summary'      => $data['summary'],
            'methodology'  => $data['methodology'] ?: null,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE reports SET title = :title, report_type = :report_type, period_start = :period_start,
                period_end = :period_end, summary = :summary, methodology = :methodology
             WHERE id = :id'
        );
        $stmt->execute([
            'title'        => $data['title'],
            'report_type'  => $data['report_type'],
            'period_start' => $data['period_start'] ?: null,
            'period_end'   => $data['period_end'] ?: null,
            'summary'      => $data['summary'],
            'methodology'  => $data['methodology'] ?: null,
            'id'           => $id,
        ]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM reports WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public static function countAll(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM reports')->fetchColumn();
    }

    /** Laporan yang dibuat pada bulan berjalan. */
    public static function countThisMonth(): int
    {
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM reports WHERE created_at >= :start');
        $stmt->bindValue(':start', date('Y-m-01'), PDO::PARAM_STR);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }
}

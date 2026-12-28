<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\Database;

/**
 * Log aktivitas pengguna, ditampilkan di Dashboard ("Aktivitas Terbaru").
 * Nilai action: login, logout, create, update, delete, status, export, password.
 */
final class ActivityLog
{
    public static function log(string $action, string $entityType, ?int $entityId, string $description, ?int $userId = null): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO activities (user_id, action, entity_type, entity_id, description) VALUES (:user_id, :action, :entity_type, :entity_id, :description)'
        );
        $stmt->execute([
            'user_id'     => $userId ?? (Auth::check() ? Auth::id() : null),
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'description' => mb_substr($description, 0, 255),
        ]);
    }

    /** Aktivitas terbaru beserta nama pengguna. */
    public static function recent(int $limit = 8, int $offset = 0): array
    {
        $sql = 'SELECT a.*, u.name AS user_name, u.avatar_color AS user_color
                FROM activities a
                LEFT JOIN users u ON u.id = a.user_id
                ORDER BY a.created_at DESC, a.id DESC
                LIMIT :limit OFFSET :offset';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function countAll(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM activities')->fetchColumn();
    }
}

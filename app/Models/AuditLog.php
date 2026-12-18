<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class AuditLog extends Model
{
    protected static string $table = 'audit_logs';

    public static function query(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $sql = 'SELECT a.*, u.name AS user_name
                FROM audit_logs a
                LEFT JOIN users u ON u.id = a.user_id
                WHERE 1 = 1';
        $params = [];
        if (!empty($filters['user_id'])) {
            $sql .= ' AND a.user_id = ?';
            $params[] = (int) $filters['user_id'];
        }
        if (!empty($filters['entity'])) {
            $sql .= ' AND a.entity = ?';
            $params[] = $filters['entity'];
        }
        if (!empty($filters['action'])) {
            $sql .= ' AND a.action = ?';
            $params[] = $filters['action'];
        }
        if (!empty($filters['date_from'])) {
            $sql .= ' AND a.created_at >= ?';
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $sql .= ' AND a.created_at <= ?';
            $params[] = $filters['date_to'] . ' 23:59:59';
        }
        $sql .= ' ORDER BY a.created_at DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        return Database::select($sql, $params);
    }

    public static function countQuery(array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) FROM audit_logs a WHERE 1 = 1';
        $params = [];
        if (!empty($filters['user_id'])) {
            $sql .= ' AND a.user_id = ?';
            $params[] = (int) $filters['user_id'];
        }
        if (!empty($filters['entity'])) {
            $sql .= ' AND a.entity = ?';
            $params[] = $filters['entity'];
        }
        return (int) Database::scalar($sql, $params);
    }
}

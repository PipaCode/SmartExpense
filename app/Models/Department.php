<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Department extends Model
{
    protected static string $table = 'departments';

    public static function allWithManager(): array
    {
        return Database::select(
            'SELECT d.*, u.name AS manager_name,
                    (SELECT COUNT(*) FROM users us WHERE us.department_id = d.id) AS users_count
             FROM departments d
             LEFT JOIN users u ON u.id = d.manager_id
             ORDER BY d.name ASC'
        );
    }

    public static function activeOptions(): array
    {
        return Database::select('SELECT id, name, code FROM departments WHERE status = ? ORDER BY name', ['active']);
    }

    public static function codeExists(string $code, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM departments WHERE code = ?';
        $params = [$code];
        if ($exceptId) {
            $sql .= ' AND id != ?';
            $params[] = $exceptId;
        }
        return (int) Database::scalar($sql, $params) > 0;
    }

    /** Departamentos elegíveis como "pai" (excluindo o próprio e descendentes directos). */
    public static function parentOptions(?int $exceptId = null): array
    {
        $sql = 'SELECT id, name FROM departments WHERE 1 = 1';
        $params = [];
        if ($exceptId) {
            $sql .= ' AND id != ?';
            $params[] = $exceptId;
        }
        return Database::select($sql . ' ORDER BY name', $params);
    }
}

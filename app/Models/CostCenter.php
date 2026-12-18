<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class CostCenter extends Model
{
    protected static string $table = 'cost_centers';

    public static function allWithRelations(): array
    {
        return Database::select(
            'SELECT cc.*, d.name AS department_name, u.name AS manager_name
             FROM cost_centers cc
             LEFT JOIN departments d ON d.id = cc.department_id
             LEFT JOIN users u ON u.id = cc.manager_id
             ORDER BY cc.name ASC'
        );
    }

    public static function activeOptions(): array
    {
        return Database::select('SELECT id, name, code FROM cost_centers WHERE status = ? ORDER BY name', ['active']);
    }

    public static function codeExists(string $code, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM cost_centers WHERE code = ?';
        $params = [$code];
        if ($exceptId) {
            $sql .= ' AND id != ?';
            $params[] = $exceptId;
        }
        return (int) Database::scalar($sql, $params) > 0;
    }
}

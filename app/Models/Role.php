<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

/**
 * Modelo de perfis (roles).
 */
final class Role extends Model
{
    protected static string $table = 'roles';

    /** Perfis com contagem de utilizadores e permissões. */
    public static function allWithCounts(): array
    {
        return Database::select(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM user_roles ur WHERE ur.role_id = r.id) AS users_count,
                    (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS permissions_count
             FROM roles r ORDER BY r.level DESC'
        );
    }

    /** @return array<int,int> */
    public static function permissionIds(int $roleId): array
    {
        return array_map('intval', array_column(
            Database::select('SELECT permission_id FROM role_permissions WHERE role_id = ?', [$roleId]),
            'permission_id'
        ));
    }

    public static function syncPermissions(int $roleId, array $permissionIds): void
    {
        Database::delete('role_permissions', ['role_id' => $roleId]);
        foreach (array_unique(array_map('intval', $permissionIds)) as $permissionId) {
            Database::insert('role_permissions', ['role_id' => $roleId, 'permission_id' => $permissionId]);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

/**
 * Modelo de utilizador.
 */
final class User extends Model
{
    protected static string $table = 'users';

    public static function findByLogin(string $login): ?array
    {
        return Database::selectOne(
            'SELECT * FROM users WHERE (email = ? OR username = ?) LIMIT 1',
            [$login, $login]
        );
    }

    /** Devolve utilizadores com o departamento e perfis associados. */
    public static function allWithDetails(string $search = '', ?int $departmentId = null, ?string $status = null): array
    {
        $sql = 'SELECT u.*, d.name AS department_name
                FROM users u
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE 1 = 1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($departmentId) {
            $sql .= ' AND u.department_id = ?';
            $params[] = $departmentId;
        }
        if ($status) {
            $sql .= ' AND u.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY u.name ASC';

        $users = Database::select($sql, $params);

        if ($users !== []) {
            $ids = array_column($users, 'id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $roleRows = Database::select(
                "SELECT ur.user_id, r.name, r.slug
                 FROM user_roles ur
                 INNER JOIN roles r ON r.id = ur.role_id
                 WHERE ur.user_id IN ({$placeholders})",
                $ids
            );
            $grouped = [];
            foreach ($roleRows as $row) {
                $grouped[$row['user_id']][] = ['name' => $row['name'], 'slug' => $row['slug']];
            }
            foreach ($users as &$user) {
                $user['roles'] = $grouped[$user['id']] ?? [];
            }
            unset($user);
        }

        return $users;
    }

    /** @return array<int,array<string,mixed>> */
    public static function rolesOf(int $userId): array
    {
        return Database::select(
            'SELECT r.* FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = ? ORDER BY r.level DESC',
            [$userId]
        );
    }

    /** @return array<int,int> */
    public static function roleIdsOf(int $userId): array
    {
        return array_map('intval', array_column(
            Database::select('SELECT role_id FROM user_roles WHERE user_id = ?', [$userId]),
            'role_id'
        ));
    }

    public static function syncRoles(int $userId, array $roleIds): void
    {
        Database::delete('user_roles', ['user_id' => $userId]);
        foreach (array_unique(array_map('intval', $roleIds)) as $roleId) {
            Database::insert('user_roles', ['user_id' => $userId, 'role_id' => $roleId]);
        }
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        return self::valueExists('email', $email, $exceptId);
    }

    public static function usernameExists(string $username, ?int $exceptId = null): bool
    {
        return self::valueExists('username', $username, $exceptId);
    }

    private static function valueExists(string $column, string $value, ?int $exceptId): bool
    {
        $sql = "SELECT COUNT(*) FROM users WHERE {$column} = ?";
        $params = [$value];
        if ($exceptId) {
            $sql .= ' AND id != ?';
            $params[] = $exceptId;
        }
        return (int) Database::scalar($sql, $params) > 0;
    }

    /** Utilizadores activos (para selecção de responsáveis). */
    public static function activeOptions(): array
    {
        return Database::select('SELECT id, name FROM users WHERE status = ? ORDER BY name', ['active']);
    }

    /** Utilizadores com permissão para aprovar despesas (gestores/responsáveis/admin). */
    public static function approvers(?int $departmentId = null): array
    {
        $sql = 'SELECT DISTINCT u.* FROM users u
                INNER JOIN user_roles ur ON ur.user_id = u.id
                INNER JOIN role_permissions rp ON rp.role_id = ur.role_id
                INNER JOIN permissions p ON p.id = rp.permission_id
                WHERE p.slug = ? AND u.status = ?';
        $params = ['expenses.approve', 'active'];
        if ($departmentId) {
            $sql .= ' AND (u.department_id = ? OR u.department_id IS NULL)';
            $params[] = $departmentId;
        }
        $sql .= ' ORDER BY u.name ASC';
        return Database::select($sql, $params);
    }
}

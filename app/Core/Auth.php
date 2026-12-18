<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Gestão da identidade do utilizador autenticado e das suas permissões (RBAC).
 */
final class Auth
{
    private const SESSION_KEY  = '_auth_user_id';
    private const REMEMBER_KEY = '_auth_remember';

    private static ?Auth $instance = null;

    /** @var array<string,mixed>|null */
    private ?array $user = null;
    private bool $resolved = false;

    /** @var array<int,string>|null */
    private ?array $permissions = null;

    /** @var array<int,string>|null */
    private ?array $roles = null;

    public static function instance(): Auth
    {
        return self::$instance ??= new self();
    }

    public function id(): ?int
    {
        return $this->user()['id'] ?? null;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function user(): ?array
    {
        if ($this->resolved) {
            return $this->user;
        }
        $this->resolved = true;

        $userId = Session::get(self::SESSION_KEY);
        if (!$userId) {
            $userId = $this->resolveFromRememberCookie();
        }

        if ($userId) {
            $user = User::find((int) $userId);
            if ($user && $user['status'] === 'active') {
                $this->user = $user;
            } else {
                $this->clearSession();
            }
        }
        return $this->user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    public function login(int $userId, bool $remember = false): void
    {
        Session::regenerate();
        Session::set(self::SESSION_KEY, $userId);
        $this->user = null;
        $this->resolved = false;
        $this->permissions = null;
        $this->roles = null;

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            Database::update('users', ['remember_token' => hash('sha256', $token)], ['id' => $userId]);
            $days = (int) config('session.remember_days', 30);
            setcookie(self::REMEMBER_KEY, $token, [
                'expires'  => time() + ($days * 86400),
                'path'     => '/',
                'secure'   => (bool) config('session.secure', false),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    public function logout(): void
    {
        $userId = Session::get(self::SESSION_KEY);
        if ($userId) {
            Database::update('users', ['remember_token' => null], ['id' => $userId]);
        }
        if (isset($_COOKIE[self::REMEMBER_KEY])) {
            setcookie(self::REMEMBER_KEY, '', time() - 3600, '/');
        }
        $this->clearSession();
        Session::destroy();
    }

    private function resolveFromRememberCookie(): ?int
    {
        $token = $_COOKIE[self::REMEMBER_KEY] ?? null;
        if (!$token) {
            return null;
        }
        $row = Database::selectOne(
            'SELECT id FROM users WHERE remember_token = ? AND status = ? LIMIT 1',
            [hash('sha256', $token), 'active']
        );
        if ($row) {
            Session::set(self::SESSION_KEY, (int) $row['id']);
            return (int) $row['id'];
        }
        return null;
    }

    private function clearSession(): void
    {
        Session::remove(self::SESSION_KEY);
        $this->user = null;
        $this->resolved = true;
    }

    /**
     * Verifica se o utilizador possui uma permissão (RBAC).
     */
    public function can(string $permission): bool
    {
        if (!$this->check()) {
            return false;
        }
        if (in_array('super_admin', $this->roleSlugs(), true)) {
            return true;
        }
        return in_array($permission, $this->permissions(), true);
    }

    /**
     * Verifica se o utilizador possui qualquer uma das permissões.
     * @param array<int,string> $permissions
     */
    public function canAny(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->can($permission)) {
                return true;
            }
        }
        return false;
    }

    public function hasRole(string $slug): bool
    {
        return in_array($slug, $this->roleSlugs(), true);
    }

    /** @return array<int,string> */
    public function roleSlugs(): array
    {
        if ($this->roles !== null) {
            return $this->roles;
        }
        $this->roles = array_column(
            Database::select(
                'SELECT r.slug FROM roles r
                 INNER JOIN user_roles ur ON ur.role_id = r.id
                 WHERE ur.user_id = ?',
                [$this->id()]
            ),
            'slug'
        );
        return $this->roles;
    }

    /** @return array<int,string> */
    private function permissions(): array
    {
        if ($this->permissions !== null) {
            return $this->permissions;
        }
        $rows = Database::select(
            'SELECT DISTINCT p.slug FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = ?',
            [$this->id()]
        );
        $this->permissions = array_column($rows, 'slug');
        return $this->permissions;
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Models\User;

/**
 * Lógica de autenticação: tentativas de login, bloqueio e recuperação de palavra-passe.
 */
final class AuthService
{
    /**
     * Tenta autenticar um utilizador.
     * @return array{success:bool,message:string,user:array<string,mixed>|null}
     */
    public static function attempt(string $login, string $password, string $ip, bool $remember = false): array
    {
        $maxAttempts = (int) config('security.max_login_attempts', 5);
        $lockMinutes = (int) config('security.lockout_minutes', 15);

        $user = User::findByLogin($login);

        if ($user && $user['locked_until'] !== null && strtotime((string) $user['locked_until']) > time()) {
            $remaining = (int) ceil((strtotime((string) $user['locked_until']) - time()) / 60);
            self::recordAttempt($login, $ip, false);
            return [
                'success' => false,
                'message' => "Conta temporariamente bloqueada. Tente novamente em {$remaining} minuto(s).",
                'user'    => null,
            ];
        }

        if (!$user || !password_verify($password, $user['password_hash'])) {
            self::handleFailure($user, $login, $ip, $maxAttempts, $lockMinutes);
            return ['success' => false, 'message' => 'Credenciais inválidas.', 'user' => null];
        }

        if ($user['status'] !== 'active') {
            self::recordAttempt($login, $ip, false);
            return ['success' => false, 'message' => 'A conta encontra-se inactiva. Contacte o administrador.', 'user' => null];
        }

        // Sucesso
        Database::update('users', [
            'failed_attempts' => 0,
            'locked_until'    => null,
            'last_login_at'   => date('Y-m-d H:i:s'),
            'last_login_ip'   => $ip,
        ], ['id' => $user['id']]);

        self::recordAttempt($login, $ip, true);
        Auth::instance()->login((int) $user['id'], $remember);
        AuditService::log('login', 'users', (int) $user['id']);

        return ['success' => true, 'message' => 'Autenticação efectuada com sucesso.', 'user' => $user];
    }

    private static function handleFailure(?array $user, string $login, string $ip, int $maxAttempts, int $lockMinutes): void
    {
        self::recordAttempt($login, $ip, false);

        if ($user) {
            $attempts = (int) $user['failed_attempts'] + 1;
            $update = ['failed_attempts' => $attempts];
            if ($attempts >= $maxAttempts) {
                $update['locked_until'] = date('Y-m-d H:i:s', time() + ($lockMinutes * 60));
                $update['failed_attempts'] = 0;
                Logger::warning("Conta bloqueada por tentativas excessivas: user_id={$user['id']} ip={$ip}");
            }
            Database::update('users', $update, ['id' => $user['id']]);
        }
    }

    private static function recordAttempt(string $identifier, string $ip, bool $successful): void
    {
        Database::insert('login_attempts', [
            'identifier' => mb_substr($identifier, 0, 180),
            'ip_address' => $ip,
            'successful' => $successful ? 1 : 0,
        ]);
    }

    /**
     * Cria um pedido de recuperação de palavra-passe.
     * @return array{token:string,user:array<string,mixed>}|null
     */
    public static function createPasswordReset(string $email): ?array
    {
        $user = User::first(['email' => $email]);
        if (!$user) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $ttl = (int) config('security.password_reset_ttl', 60);

        Database::insert('password_resets', [
            'user_id'    => $user['id'],
            'token'      => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + ($ttl * 60)),
        ]);

        return ['token' => $token, 'user' => $user];
    }

    /** @return array<string,mixed>|null */
    public static function validateResetToken(string $token): ?array
    {
        $row = Database::selectOne(
            'SELECT * FROM password_resets
             WHERE token = ? AND used_at IS NULL AND expires_at > NOW()
             ORDER BY id DESC LIMIT 1',
            [hash('sha256', $token)]
        );
        return $row;
    }

    public static function resetPassword(string $token, string $newPassword): bool
    {
        $reset = self::validateResetToken($token);
        if (!$reset) {
            return false;
        }

        Database::transaction(function () use ($reset, $newPassword) {
            Database::update('users', [
                'password_hash'        => password_hash($newPassword, PASSWORD_DEFAULT),
                'must_change_password' => 0,
                'failed_attempts'      => 0,
                'locked_until'         => null,
            ], ['id' => $reset['user_id']]);

            Database::update('password_resets', ['used_at' => date('Y-m-d H:i:s')], ['id' => $reset['id']]);
        });

        AuditService::log('password_reset', 'users', (int) $reset['user_id']);
        return true;
    }

    /**
     * Altera a palavra-passe de um utilizador autenticado.
     * @return array{success:bool,message:string}
     */
    public static function changePassword(int $userId, string $current, string $new): array
    {
        $user = User::find($userId);
        if (!$user || !password_verify($current, $user['password_hash'])) {
            return ['success' => false, 'message' => 'A palavra-passe actual está incorrecta.'];
        }
        Database::update('users', [
            'password_hash'        => password_hash($new, PASSWORD_DEFAULT),
            'must_change_password' => 0,
        ], ['id' => $userId]);

        AuditService::log('password_change', 'users', $userId);
        return ['success' => true, 'message' => 'Palavra-passe alterada com sucesso.'];
    }
}

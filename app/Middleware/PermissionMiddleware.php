<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;

/**
 * Exige que o utilizador autenticado possua determinada permissão.
 */
final class PermissionMiddleware
{
    public function __construct(private ?string $permission = null)
    {
    }

    public function handle(Request $request): void
    {
        $auth = Auth::instance();
        if (!$auth->check()) {
            header('Location: ' . url('login'));
            exit;
        }
        if ($this->permission !== null && !$auth->can($this->permission)) {
            Logger::warning(sprintf(
                'Acesso negado: user_id=%s permissao=%s ip=%s',
                (string) $auth->id(),
                $this->permission,
                $request->ip()
            ));
            abort(403, 'Não possui permissões para aceder a esta área.');
        }
    }
}

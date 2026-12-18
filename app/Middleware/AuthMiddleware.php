<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;

/**
 * Exige que o utilizador esteja autenticado.
 */
final class AuthMiddleware
{
    public function handle(Request $request): void
    {
        $auth = Auth::instance();
        if (!$auth->check()) {
            Session::set('_intended', $request->path());
            if ($request->wantsJson()) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(401);
                echo json_encode(['error' => 'Não autenticado.']);
                exit;
            }
            header('Location: ' . url('login'));
            exit;
        }

        // Alteração obrigatória de palavra-passe no primeiro acesso
        $user = $auth->user();
        if ($user && (int) $user['must_change_password'] === 1) {
            $allowed = ['/change-password', '/logout'];
            if (!in_array($request->path(), $allowed, true) && !str_starts_with($request->path(), '/api/')) {
                header('Location: ' . url('change-password'));
                exit;
            }
        }
    }
}

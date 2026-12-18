<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Request;

/**
 * Valida o token CSRF em pedidos POST.
 */
final class CsrfMiddleware
{
    public function handle(Request $request): void
    {
        if (!$request->isPost()) {
            return;
        }
        $token = (string) ($request->input('_token') ?? $request->server['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!Csrf::check($token)) {
            if ($request->wantsJson()) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(419);
                echo json_encode(['error' => 'Token de segurança inválido ou expirado.']);
                exit;
            }
            abort(419, 'A sessão expirou. Actualize a página e tente novamente.');
        }
    }
}

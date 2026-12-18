<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;

/**
 * Restringe o acesso a utilizadores não autenticados (login, registo).
 */
final class GuestMiddleware
{
    public function handle(Request $request): void
    {
        if (Auth::instance()->check()) {
            header('Location: ' . url('dashboard'));
            exit;
        }
    }
}

<?php

declare(strict_types=1);

/**
 * Funções auxiliares globais do SmartExpense.
 */

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;

if (!function_exists('config')) {
    /**
     * Obtém um valor de configuração (notação com pontos).
     */
    function config(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = $GLOBALS['config'] ?? [];
        foreach ($segments as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }
        return $value;
    }
}

if (!function_exists('e')) {
    /**
     * Escapa texto para saída segura em HTML (protecção XSS).
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    /**
     * Constrói um URL absoluto a partir do caminho relativo.
     */
    function url(string $path = ''): string
    {
        $base = rtrim((string) config('url', ''), '/');
        $path = ltrim($path, '/');
        return $path === '' ? $base . '/' : $base . '/' . $path;
    }
}

if (!function_exists('asset')) {
    /**
     * URL para um recurso estático (css, js, imagens).
     */
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('redirect')) {
    /**
     * Redireciona para um caminho e termina a execução.
     */
    function redirect(string $path): never
    {
        $target = preg_match('#^https?://#', $path) ? $path : url($path);
        header('Location: ' . $target);
        exit;
    }
}

if (!function_exists('back')) {
    function back(string $default = '/'): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '') {
            header('Location: ' . $referer);
            exit;
        }
        redirect($default);
    }
}

if (!function_exists('old')) {
    /**
     * Recupera um valor de formulário anterior (após falha de validação).
     */
    function old(string $key, mixed $default = ''): mixed
    {
        $old = Session::get('_old', []);
        return $old[$key] ?? $default;
    }
}

if (!function_exists('flash')) {
    /**
     * Define (ou obtém) uma mensagem flash.
     */
    function flash(string $key, mixed $value = null): mixed
    {
        if ($value === null) {
            return Session::get('_flash_' . $key);
        }
        Session::set('_flash_' . $key, $value);
        return null;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('auth')) {
    function auth(): Auth
    {
        return Auth::instance();
    }
}

if (!function_exists('can')) {
    /**
     * Verifica se o utilizador autenticado possui uma permissão.
     */
    function can(string $permission): bool
    {
        return Auth::instance()->can($permission);
    }
}

if (!function_exists('money')) {
    /**
     * Formata um valor monetário.
     */
    function money(float|int|string|null $amount, string $currency = 'AOA'): string
    {
        $value = (float) ($amount ?? 0);
        $symbol = match (strtoupper($currency)) {
            'AOA' => 'Kz',
            'USD' => '$',
            'EUR' => '€',
            default => $currency,
        };
        return $symbol . ' ' . number_format($value, 2, ',', '.');
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, string $format = 'd/m/Y'): string
    {
        if (empty($date)) {
            return '—';
        }
        $ts = strtotime($date);
        return $ts ? date($format, $ts) : '—';
    }
}

if (!function_exists('active_if')) {
    /**
     * Devolve a classe "active" quando o caminho actual corresponde.
     */
    function active_if(string $path, string $class = 'active'): string
    {
        $current = trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/', '/');
        $base = trim(parse_url((string) config('url', ''), PHP_URL_PATH) ?? '', '/');
        if ($base !== '' && str_starts_with($current, $base)) {
            $current = trim(substr($current, strlen($base)), '/');
        }
        $path = trim($path, '/');
        return ($current === $path || str_starts_with($current, $path . '/')) ? $class : '';
    }
}

if (!function_exists('abort')) {
    function abort(int $code, string $message = ''): never
    {
        http_response_code($code);
        $title = match ($code) {
            403 => 'Acesso Negado',
            404 => 'Página não encontrada',
            419 => 'Sessão expirada',
            500 => 'Erro interno',
            default => 'Erro',
        };
        $file = BASE_PATH . '/resources/views/errors/' . $code . '.php';
        if (!is_file($file)) {
            $file = BASE_PATH . '/resources/views/errors/error.php';
        }
        $data = ['code' => $code, 'title' => $title, 'message' => $message];
        extract($data, EXTR_SKIP);
        require $file;
        exit;
    }
}

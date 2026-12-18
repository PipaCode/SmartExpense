<?php

declare(strict_types=1);

/**
 * SmartExpense — Controlador frontal (front controller).
 * Ponto de entrada único da aplicação.
 */

use App\Core\Request;
use App\Core\Router;
use App\Core\Session;
use App\Core\ValidationException;
use App\Core\Logger;

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/bootstrap.php';

$request = Request::capture();

try {
    $router = new Router();

    // Carregar definições de rotas
    require BASE_PATH . '/routes/web.php';
    require BASE_PATH . '/routes/api.php';

    $router->dispatch($request);
} catch (ValidationException $e) {
    Session::set('_errors', $e->errors);
    Session::set('_old', $e->input);
    $referer = $_SERVER['HTTP_REFERER'] ?? url('/');
    header('Location: ' . $referer);
    exit;
} catch (\Throwable $e) {
    Logger::error(sprintf(
        '%s: %s em %s:%d',
        $e::class,
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));

    if (config('debug')) {
        http_response_code(500);
        echo '<h1>Erro interno</h1>';
        echo '<p><strong>' . e($e->getMessage()) . '</strong></p>';
        echo '<pre>' . e($e->getTraceAsString()) . '</pre>';
        exit;
    }

    abort(500, 'Ocorreu um erro interno. A equipa técnica foi notificada.');
}

<?php

declare(strict_types=1);

/**
 * Rotas de API (respostas JSON) para gráficos e dados dinâmicos.
 * @var App\Core\Router $router
 */

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Controllers\Api\DashboardDataController;
use App\Controllers\Api\LookupController;
use App\Controllers\Api\NotificationApiController;

$auth = AuthMiddleware::class;
$csrf = CsrfMiddleware::class;

$router->get('/api/dashboard', [DashboardDataController::class, 'index'], [$auth]);
$router->get('/api/dashboard/charts', [DashboardDataController::class, 'charts'], [$auth]);
$router->get('/api/subcategories', [LookupController::class, 'subcategories'], [$auth]);
$router->get('/api/notifications/unread', [NotificationApiController::class, 'unread'], [$auth]);
$router->get('/api/notifications/recent', [NotificationApiController::class, 'recent'], [$auth]);
$router->post('/api/notifications/read', [NotificationApiController::class, 'markRead'], [$auth, $csrf]);

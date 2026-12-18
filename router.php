<?php

declare(strict_types=1);

/**
 * Router do servidor de desenvolvimento (servidor embutido do PHP).
 *
 * Uso:
 *     php -S localhost:8000 -t public router.php
 *
 * O Apache/XAMPP não precisa deste ficheiro (usa public/.htaccess + index.php).
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . '/public' . $path;

// Servir ficheiros estáticos existentes (css, js, imagens) directamente.
if ($path !== '/' && is_file($file)) {
    return false;
}

// Encaminhar tudo o resto pelo front controller.
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/public/index.php';

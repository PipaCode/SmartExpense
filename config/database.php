<?php

declare(strict_types=1);

use App\Helpers\Env;

/**
 * Configuração da ligação à base de dados (PDO / MySQL).
 */

return [
    'driver'   => 'mysql',
    'host'     => Env::get('DB_HOST', '127.0.0.1'),
    'port'     => Env::getInt('DB_PORT', 3306),
    'database' => Env::get('DB_DATABASE', 'smart_expense'),
    'username' => Env::get('DB_USERNAME', 'root'),
    'password' => Env::get('DB_PASSWORD', ''),
    'charset'  => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];

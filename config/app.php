<?php

declare(strict_types=1);

use App\Helpers\Env;

/**
 * Configuração geral da aplicação SmartExpense.
 * Os valores sensíveis são lidos do ficheiro .env (ver .env.example).
 */

return [
    'name'      => Env::get('APP_NAME', 'SmartExpense'),
    'slogan'    => 'Gestão inteligente, controlo financeiro e decisões melhores.',
    'env'       => Env::get('APP_ENV', 'production'),
    'debug'     => Env::getBool('APP_DEBUG', false),
    'url'       => rtrim(Env::get('APP_URL', 'http://localhost/smart-expense'), '/'),
    'timezone'  => Env::get('APP_TIMEZONE', 'Africa/Luanda'),
    'locale'    => Env::get('APP_LOCALE', 'pt_PT'),
    'key'       => Env::get('APP_KEY', 'smartexpense-insecure-default-key'),

    'session' => [
        'name'          => Env::get('SESSION_NAME', 'smartexpense_session'),
        'driver'        => Env::get('SESSION_DRIVER', 'files'), // files | database
        'lifetime'      => Env::getInt('SESSION_LIFETIME', 1800),
        'remember_days' => Env::getInt('SESSION_REMEMBER_DAYS', 30),
        'secure'        => Env::getBool('SESSION_SECURE', false),
        'save_path'     => Env::get('SESSION_SAVE_PATH', BASE_PATH . '/storage/sessions'),
    ],

    'security' => [
        'max_login_attempts' => Env::getInt('LOGIN_MAX_ATTEMPTS', 5),
        'lockout_minutes'    => Env::getInt('LOGIN_LOCKOUT_MINUTES', 15),
        'password_reset_ttl' => Env::getInt('PASSWORD_RESET_TTL', 60),
    ],

    'uploads' => [
        'path'          => Env::get('UPLOAD_PATH', BASE_PATH . '/storage/uploads'),
        'max_size'      => Env::getInt('UPLOAD_MAX_SIZE', 5242880), // 5 MB
        'allowed_mimes' => [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ],
        'allowed_ext'   => ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'xls', 'xlsx'],
    ],

    'mail' => [
        'host'       => Env::get('MAIL_HOST', 'localhost'),
        'port'       => Env::getInt('MAIL_PORT', 1025),
        'username'   => Env::get('MAIL_USERNAME', ''),
        'password'   => Env::get('MAIL_PASSWORD', ''),
        'encryption' => Env::get('MAIL_ENCRYPTION', 'tls'),
        'from_name'  => Env::get('MAIL_FROM_NAME', 'SmartExpense'),
        'from_mail'  => Env::get('MAIL_FROM_ADDRESS', 'no-reply@smartexpense.local'),
    ],

    'currency' => [
        'default' => Env::get('DEFAULT_CURRENCY', 'AOA'),
    ],
];

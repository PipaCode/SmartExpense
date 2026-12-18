<?php

declare(strict_types=1);

/**
 * Bootstrap da aplicação SmartExpense.
 * Regista o autoloader, carrega a configuração, inicia a sessão e
 * prepara o tratamento de erros.
 */

use App\Helpers\Env;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Autoloader PSR-4: namespace App\ -> diretório app/
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// Carregar variáveis de ambiente
Env::load(BASE_PATH . '/.env');

// Configuração da aplicação (array disponível globalmente via $GLOBALS['config'])
$GLOBALS['config'] = require BASE_PATH . '/config/app.php';

date_default_timezone_set($GLOBALS['config']['timezone'] ?? 'Africa/Luanda');
setlocale(LC_TIME, ($GLOBALS['config']['locale'] ?? 'pt_PT') . '.UTF-8');

// Tratamento de erros
$debug = (bool) ($GLOBALS['config']['debug'] ?? false);
error_reporting($debug ? E_ALL : 0);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');

$logDir = BASE_PATH . '/storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0775, true);
}
if (!is_dir($logDir) || !is_writable($logDir)) {
    // Ambiente só-de-leitura (ex.: Vercel): usar o temporário do sistema.
    $logDir = sys_get_temp_dir();
}
ini_set('error_log', rtrim($logDir, '/\\') . '/smartexpense.log');

// Configurar sessão segura
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $cfg = $GLOBALS['config']['session'];

    // Driver de sessão:
    //  - "database": sessões na base de dados, para ambientes serverless
    //    (ex.: Vercel), onde o sistema de ficheiros não é partilhado entre
    //    instâncias e as sessões em ficheiro se perderiam entre pedidos;
    //  - "files" (omissão): ficheiros num directório gravável do próprio
    //    projecto, com recurso ao temporário do sistema quando só-de-leitura.
    if (($cfg['driver'] ?? 'files') === 'database') {
        $handler = new \App\Core\DatabaseSessionHandler((int) $cfg['lifetime']);
        session_set_save_handler($handler, true);
    } else {
        $savePath = (string) ($cfg['save_path'] ?? BASE_PATH . '/storage/sessions');
        if (!is_dir($savePath)) {
            @mkdir($savePath, 0775, true);
        }
        if (!is_dir($savePath) || !is_writable($savePath)) {
            $savePath = sys_get_temp_dir();
        }
        session_save_path($savePath);
    }

    session_name($cfg['name']);
    session_set_cookie_params([
        'lifetime' => $cfg['remember_days'] ? $cfg['lifetime'] : 0,
        'path'     => '/',
        'secure'   => (bool) $cfg['secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Timezone e helpers globais já disponíveis via autoloader (funções em Helpers/functions.php)
require_once BASE_PATH . '/app/Helpers/functions.php';

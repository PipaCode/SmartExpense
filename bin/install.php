<?php

declare(strict_types=1);

/**
 * SmartExpense — Instalador.
 *
 * Cria a base de dados, aplica o esquema e os dados iniciais, e cria o
 * utilizador administrador (com alteração obrigatória de palavra-passe).
 *
 * Uso (linha de comandos):
 *     php bin/install.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Helpers\Env;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('O instalador deve ser executado na linha de comandos: php bin/install.php');
}

$config = require BASE_PATH . '/config/database.php';

$host   = (string) $config['host'];
$port   = (int) $config['port'];
$dbname = (string) $config['database'];
$userDb = (string) $config['username'];
$passDb = (string) $config['password'];

out('==============================================');
out('  SmartExpense — Instalação');
out('==============================================');
out("Servidor: {$host}:{$port}");
out("Base de dados: {$dbname}");
out('');

// 1. Ligação ao servidor MySQL (sem seleccionar base de dados)
$mysqli = @new mysqli($host, $userDb, $passDb, '', $port);
if ($mysqli->connect_errno) {
    fail('Não foi possível ligar ao MySQL: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');
out('[OK] Ligação ao MySQL estabelecida.');

try {
    // 2. Esquema (README: database.sql cria a base de dados e as tabelas)
    out('A aplicar o esquema (database/database.sql)...');
    runSqlFile($mysqli, BASE_PATH . '/database/database.sql');
    if (!$mysqli->select_db($dbname)) {
        fail('Não foi possível seleccionar a base de dados "' . $dbname . '".');
    }
    out('[OK] Esquema aplicado.');

    // 3. Dados iniciais
    out('A inserir dados iniciais (database/seeds.sql)...');
    runSqlFile($mysqli, BASE_PATH . '/database/seeds.sql', $dbname);
    out('[OK] Dados iniciais inseridos.');

    // 4. Utilizador administrador
    out('A criar o utilizador administrador...');
    createAdmin($mysqli);

    out('');
    out('==============================================');
    out('  Instalação concluída com sucesso!');
    out('==============================================');
    out('');
    out('Credenciais de acesso inicial:');
    out('  Utilizador: ' . Env::get('ADMIN_USERNAME', 'admin'));
    out('  Email:      ' . Env::get('ADMIN_EMAIL', 'admin@smartexpense.local'));
    out('  Palavra-passe: ' . Env::get('ADMIN_PASSWORD', 'Admin@1234'));
    out('');
    out('Por segurança, a palavra-passe deverá ser alterada no primeiro acesso.');
    out('');
} catch (Throwable $e) {
    fail($e->getMessage());
}

$mysqli->close();

/**
 * Executa um ficheiro .sql com múltiplas instruções.
 */
function runSqlFile(mysqli $mysqli, string $path, string $dbname): void
{
    if (!is_file($path)) {
        throw new RuntimeException('Ficheiro SQL não encontrado: ' . $path);
    }
    $sql = file_get_contents($path);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('Ficheiro SQL vazio: ' . $path);
    }

    // Adequa o nome da base de dados ao ambiente actual. O esquema é escrito
    // para `smart_expense`, mas em ambientes geridos (ex.: Railway) a base de
    // dados pode ter outro nome — substituímos o literal antes de executar.
    $sql = str_replace('`smart_expense`', '`' . $dbname . '`', $sql);

    if (!$mysqli->multi_query($sql)) {
        throw new RuntimeException('Erro ao executar ' . basename($path) . ': ' . $mysqli->error);
    }
    // Consumir todos os conjuntos de resultados.
    do {
        if ($result = $mysqli->store_result()) {
            $result->free();
        }
    } while ($mysqli->more_results() && $mysqli->next_result());

    if ($mysqli->errno) {
        throw new RuntimeException('Erro em ' . basename($path) . ': ' . $mysqli->error);
    }
}

/**
 * Cria (ou actualiza) o utilizador administrador e atribui-lhe o perfil super_admin.
 */
function createAdmin(mysqli $mysqli): void
{
    $name     = (string) Env::get('ADMIN_NAME', 'Administrador SmartExpense');
    $username = (string) Env::get('ADMIN_USERNAME', 'admin');
    $email    = (string) Env::get('ADMIN_EMAIL', 'admin@smartexpense.local');
    $password = (string) Env::get('ADMIN_PASSWORD', 'Admin@1234');

    $hash = password_hash($password, PASSWORD_DEFAULT);

    // Inserir ou actualizar o utilizador (idempotente)
    $stmt = $mysqli->prepare(
        'INSERT INTO users (name, username, email, password_hash, status, must_change_password)
         VALUES (?, ?, ?, ?, "active", 1)
         ON DUPLICATE KEY UPDATE name = VALUES(name), email = VALUES(email),
             password_hash = VALUES(password_hash), must_change_password = 1, status = "active"'
    );
    $stmt->bind_param('ssss', $name, $username, $email, $hash);
    if (!$stmt->execute()) {
        throw new RuntimeException('Não foi possível criar o administrador: ' . $stmt->error);
    }
    $stmt->close();

    // Obter o ID do utilizador e o ID do perfil super_admin
    $userId = (int) $mysqli->query('SELECT id FROM users WHERE username = ' . quote($mysqli, $username))->fetch_row()[0];
    $roleRow = $mysqli->query('SELECT id FROM roles WHERE slug = "super_admin" LIMIT 1')->fetch_row();
    if ($roleRow === null) {
        throw new RuntimeException('Perfil "super_admin" não encontrado. Verifique seeds.sql.');
    }
    $roleId = (int) $roleRow[0];

    // Atribuir perfil (ignora se já existir)
    $link = $mysqli->prepare(
        'INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)'
    );
    $link->bind_param('ii', $userId, $roleId);
    if (!$link->execute()) {
        throw new RuntimeException('Não foi possível atribuir o perfil: ' . $link->error);
    }
    $link->close();

    out('[OK] Administrador criado (perfil Super Administrador).');
}

function quote(mysqli $mysqli, string $value): string
{
    return "'" . $mysqli->real_escape_string($value) . "'";
}

function out(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function fail(string $message): never
{
    fwrite(STDERR, PHP_EOL . '[ERRO] ' . $message . PHP_EOL);
    exit(1);
}

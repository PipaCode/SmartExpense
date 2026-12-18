<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Ligação PDO à base de dados (padrão singleton) com helpers de consulta
 * e suporte a transacções. Utiliza sempre prepared statements.
 */
final class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;

    private function __construct()
    {
        $config = require BASE_PATH . '/config/database.php';
        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $config['driver'],
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ];

            // TLS: obrigatório em serviços geridos (ex.: Aiven). O PDO só
            // activa a negociação SSL quando recebe um certificado CA, pelo
            // que aceitamos o seu caminho ou o próprio conteúdo (PEM).
            if (!empty($config['ssl'])) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = (bool) ($config['ssl_verify'] ?? false);

                $caPath = (string) ($config['ssl_ca'] ?? '');
                if ($caPath === '' && !empty($config['ssl_ca_pem'])) {
                    $caPath = rtrim(sys_get_temp_dir(), '/\\') . '/smartexpense-db-ca.pem';
                    @file_put_contents($caPath, $config['ssl_ca_pem']);
                }
                if ($caPath !== '' && is_file($caPath)) {
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
                }
            }

            $this->pdo = new PDO($dsn, $config['username'], $config['password'], $options);
            $this->pdo->exec("SET NAMES {$config['charset']} COLLATE {$config['collation']}");
        } catch (PDOException $e) {
            Logger::error('Falha na ligação à base de dados: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível ligar à base de dados. Verifique a configuração.', 0, $e);
        }
    }

    public static function instance(): Database
    {
        return self::$instance ??= new self();
    }

    public static function pdo(): PDO
    {
        return self::instance()->pdo;
    }

    /**
     * Executa uma consulta com parâmetros e devolve o statement.
     * @param array<string,mixed>|array<int,mixed> $params
     */
    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::instance()->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Devolve todas as linhas.
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    public static function select(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * Devolve a primeira linha ou null.
     * @param array<string,mixed> $params
     * @return array<string,mixed>|null
     */
    public static function selectOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Devolve um valor escalar da primeira coluna da primeira linha.
     * @param array<string,mixed> $params
     */
    public static function scalar(string $sql, array $params = []): mixed
    {
        $value = self::query($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /**
     * Insere um registo e devolve o ID gerado.
     * @param array<string,mixed> $data
     */
    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(static fn ($c) => ':' . $c, $columns);
        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $table,
            '`' . implode('`, `', $columns) . '`',
            implode(', ', $placeholders)
        );
        $params = [];
        foreach ($data as $key => $value) {
            $params[':' . $key] = $value;
        }
        self::query($sql, $params);
        return (int) self::instance()->pdo->lastInsertId();
    }

    /**
     * Actualiza registos que satisfaçam a condição e devolve nº de linhas.
     * @param array<string,mixed> $data
     * @param array<string,mixed> $where
     */
    public static function update(string $table, array $data, array $where): int
    {
        $set = [];
        $params = [];
        foreach ($data as $key => $value) {
            $set[] = "`{$key}` = :s_{$key}";
            $params[":s_{$key}"] = $value;
        }
        $cond = [];
        foreach ($where as $key => $value) {
            $cond[] = "`{$key}` = :w_{$key}";
            $params[":w_{$key}"] = $value;
        }
        $sql = sprintf(
            'UPDATE `%s` SET %s WHERE %s',
            $table,
            implode(', ', $set),
            implode(' AND ', $cond)
        );
        return self::query($sql, $params)->rowCount();
    }

    /**
     * @param array<string,mixed> $where
     */
    public static function delete(string $table, array $where): int
    {
        $cond = [];
        $params = [];
        foreach ($where as $key => $value) {
            $cond[] = "`{$key}` = :{$key}";
            $params[":{$key}"] = $value;
        }
        $sql = sprintf('DELETE FROM `%s` WHERE %s', $table, implode(' AND ', $cond));
        return self::query($sql, $params)->rowCount();
    }

    public static function beginTransaction(): bool
    {
        return self::instance()->pdo->beginTransaction();
    }

    public static function commit(): bool
    {
        return self::instance()->pdo->commit();
    }

    public static function rollBack(): bool
    {
        $pdo = self::instance()->pdo;
        return $pdo->inTransaction() ? $pdo->rollBack() : false;
    }

    /**
     * Executa um callback dentro de uma transacção.
     */
    public static function transaction(callable $callback): mixed
    {
        self::beginTransaction();
        try {
            $result = $callback();
            self::commit();
            return $result;
        } catch (\Throwable $e) {
            self::rollBack();
            throw $e;
        }
    }
}

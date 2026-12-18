<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Model base com operações CRUD genéricas sobre uma tabela.
 */
abstract class Model
{
    /** Nome da tabela associada. */
    protected static string $table = '';

    /** Chave primária. */
    protected static string $primaryKey = 'id';

    /**
     * Devolve todas as linhas, com paginação e ordenação opcionais.
     * @return array<int,array<string,mixed>>
     */
    public static function all(string $orderBy = 'id DESC', ?int $limit = null, int $offset = 0): array
    {
        $sql = sprintf('SELECT * FROM `%s` ORDER BY %s', static::$table, $orderBy);
        if ($limit !== null) {
            $sql .= sprintf(' LIMIT %d OFFSET %d', $limit, $offset);
        }
        return Database::select($sql);
    }

    /**
     * @param array<string,mixed> $conditions
     * @return array<int,array<string,mixed>>
     */
    public static function where(array $conditions, string $orderBy = 'id DESC', ?int $limit = null): array
    {
        [$cond, $params] = self::buildConditions($conditions);
        $sql = sprintf('SELECT * FROM `%s` WHERE %s ORDER BY %s', static::$table, $cond, $orderBy);
        if ($limit !== null) {
            $sql .= sprintf(' LIMIT %d', $limit);
        }
        return Database::select($sql, $params);
    }

    /**
     * @param array<string,mixed> $conditions
     * @return array<string,mixed>|null
     */
    public static function first(array $conditions): ?array
    {
        [$cond, $params] = self::buildConditions($conditions);
        $sql = sprintf('SELECT * FROM `%s` WHERE %s LIMIT 1', static::$table, $cond);
        return Database::selectOne($sql, $params);
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function find(int|string $id): ?array
    {
        $sql = sprintf('SELECT * FROM `%s` WHERE `%s` = ? LIMIT 1', static::$table, static::$primaryKey);
        return Database::selectOne($sql, [$id]);
    }

    /**
     * @param array<string,mixed> $data
     */
    public static function create(array $data): int
    {
        return Database::insert(static::$table, $data);
    }

    /**
     * @param array<string,mixed> $data
     */
    public static function updateById(int|string $id, array $data): int
    {
        return Database::update(static::$table, $data, [static::$primaryKey => $id]);
    }

    public static function deleteById(int|string $id): int
    {
        return Database::delete(static::$table, [static::$primaryKey => $id]);
    }

    public static function count(array $conditions = []): int
    {
        if ($conditions === []) {
            return (int) Database::scalar(sprintf('SELECT COUNT(*) FROM `%s`', static::$table));
        }
        [$cond, $params] = self::buildConditions($conditions);
        $sql = sprintf('SELECT COUNT(*) FROM `%s` WHERE %s', static::$table, $cond);
        return (int) Database::scalar($sql, $params);
    }

    /**
     * Constrói a cláusula WHERE e os parâmetros a partir de um array.
     * Suporta operadores simples no formato 'coluna >=' => valor.
     * @param array<string,mixed> $conditions
     * @return array{0:string,1:array<string,mixed>}
     */
    protected static function buildConditions(array $conditions): array
    {
        $cond = [];
        $params = [];
        $i = 0;
        foreach ($conditions as $column => $value) {
            $i++;
            $operator = '=';
            if (preg_match('/^([a-z_]+)\s*(>=|<=|>|<|!=|LIKE)$/i', $column, $m)) {
                $column   = $m[1];
                $operator = strtoupper($m[2]);
            }
            if ($value === null) {
                $cond[] = "`{$column}` IS NULL";
                continue;
            }
            $placeholder = ":c{$i}";
            $cond[] = "`{$column}` {$operator} {$placeholder}";
            $params[$placeholder] = $value;
        }
        return [implode(' AND ', $cond), $params];
    }
}

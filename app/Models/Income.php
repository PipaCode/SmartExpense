<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Income extends Model
{
    protected static string $table = 'incomes';

    public static function generateCode(): string
    {
        $year = date('Y');
        $count = (int) Database::scalar('SELECT COUNT(*) FROM incomes WHERE YEAR(created_at) = ?', [$year]);
        do {
            $count++;
            $code = sprintf('REC-%s-%06d', $year, $count);
        } while ((int) Database::scalar('SELECT COUNT(*) FROM incomes WHERE code = ?', [$code]) > 0);
        return $code;
    }

    public static function query(array $filters = [], ?int $limit = null, int $offset = 0): array
    {
        $sql = 'SELECT i.*, c.name AS category_name, d.name AS department_name, u.name AS user_name
                FROM incomes i
                LEFT JOIN categories c ON c.id = i.category_id
                LEFT JOIN departments d ON d.id = i.department_id
                LEFT JOIN users u ON u.id = i.user_id
                WHERE i.status = "registada"';
        $params = [];
        if (!empty($filters['search'])) {
            $sql .= ' AND (i.code LIKE ? OR i.description LIKE ? OR i.source LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        if (!empty($filters['date_from'])) {
            $sql .= ' AND i.income_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= ' AND i.income_date <= ?';
            $params[] = $filters['date_to'];
        }
        if (!empty($filters['department_id'])) {
            $sql .= ' AND i.department_id = ?';
            $params[] = (int) $filters['department_id'];
        }
        $sql .= ' ORDER BY i.income_date DESC, i.id DESC';
        if ($limit !== null) {
            $sql .= sprintf(' LIMIT %d OFFSET %d', $limit, $offset);
        }
        return Database::select($sql, $params);
    }

    public static function total(array $filters = []): float
    {
        $sql = 'SELECT COALESCE(SUM(amount_aoa), 0) FROM incomes WHERE status = "registada"';
        $params = [];
        if (!empty($filters['date_from'])) {
            $sql .= ' AND income_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= ' AND income_date <= ?';
            $params[] = $filters['date_to'];
        }
        return (float) Database::scalar($sql, $params);
    }
}

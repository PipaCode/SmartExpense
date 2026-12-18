<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Supplier extends Model
{
    protected static string $table = 'suppliers';

    public static function allWithSpending(string $search = '', ?string $status = null): array
    {
        $sql = 'SELECT s.*,
                    (SELECT COALESCE(SUM(e.amount_aoa), 0) FROM expenses e
                     WHERE e.supplier_id = s.id AND e.status IN ("aprovada","paga")) AS total_spent,
                    (SELECT COUNT(*) FROM expenses e WHERE e.supplier_id = s.id) AS expenses_count
                FROM suppliers s WHERE 1 = 1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (s.name LIKE ? OR s.nif LIKE ? OR s.email LIKE ?)';
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($status) {
            $sql .= ' AND s.status = ?';
            $params[] = $status;
        }
        return Database::select($sql . ' ORDER BY s.name ASC', $params);
    }

    public static function activeOptions(): array
    {
        return Database::select('SELECT id, name FROM suppliers WHERE status = ? ORDER BY name', ['active']);
    }

    public static function nifExists(string $nif, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM suppliers WHERE nif = ?';
        $params = [$nif];
        if ($exceptId) {
            $sql .= ' AND id != ?';
            $params[] = $exceptId;
        }
        return (int) Database::scalar($sql, $params) > 0;
    }

    /** Despesas associadas a um fornecedor (histórico). */
    public static function expensesOf(int $supplierId, int $limit = 50): array
    {
        return Database::select(
            'SELECT e.id, e.code, e.description, e.expense_date, e.amount_aoa, e.status, c.name AS category_name
             FROM expenses e
             LEFT JOIN categories c ON c.id = e.category_id
             WHERE e.supplier_id = ?
             ORDER BY e.expense_date DESC, e.id DESC
             LIMIT ' . (int) $limit,
            [$supplierId]
        );
    }

    /** Totais agregados de um fornecedor. */
    public static function totals(int $supplierId): array
    {
        $row = Database::selectOne(
            'SELECT
                COALESCE(SUM(CASE WHEN status IN ("aprovada","paga") THEN amount_aoa END), 0) AS total_spent,
                COALESCE(SUM(CASE WHEN status = "paga" THEN amount_aoa END), 0) AS total_paid,
                COUNT(*) AS expenses_count
             FROM expenses WHERE supplier_id = ?',
            [$supplierId]
        );
        return $row ?? ['total_spent' => 0, 'total_paid' => 0, 'expenses_count' => 0];
    }
}

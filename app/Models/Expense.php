<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Expense extends Model
{
    protected static string $table = 'expenses';

    public const STATUSES = [
        'rascunho'  => 'Rascunho',
        'submetida' => 'Submetida',
        'pendente'  => 'Pendente de Aprovação',
        'aprovada'  => 'Aprovada',
        'rejeitada' => 'Rejeitada',
        'paga'      => 'Paga',
        'cancelada' => 'Cancelada',
    ];

    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? ucfirst($status);
    }

    /** Gera um código único sequencial, ex.: DESP-2026-000123 */
    public static function generateCode(): string
    {
        $year = date('Y');
        $count = (int) Database::scalar(
            'SELECT COUNT(*) FROM expenses WHERE YEAR(created_at) = ?',
            [$year]
        );
        do {
            $count++;
            $code = sprintf('DESP-%s-%06d', $year, $count);
            $exists = (int) Database::scalar('SELECT COUNT(*) FROM expenses WHERE code = ?', [$code]) > 0;
        } while ($exists);
        return $code;
    }

    /**
     * Consulta avançada de despesas com filtros.
     * @param array<string,mixed> $filters
     * @return array<int,array<string,mixed>>
     */
    public static function query(array $filters = [], string $orderBy = 'e.expense_date DESC, e.id DESC', ?int $limit = null, int $offset = 0): array
    {
        [$where, $params] = self::buildFilters($filters);
        $sql = 'SELECT e.*,
                    c.name AS category_name, c.color AS category_color,
                    sc.name AS subcategory_name,
                    d.name AS department_name,
                    cc.name AS cost_center_name,
                    u.name AS user_name,
                    pm.name AS payment_method_name,
                    s.name AS supplier_name
                FROM expenses e
                LEFT JOIN categories c ON c.id = e.category_id
                LEFT JOIN subcategories sc ON sc.id = e.subcategory_id
                LEFT JOIN departments d ON d.id = e.department_id
                LEFT JOIN cost_centers cc ON cc.id = e.cost_center_id
                LEFT JOIN users u ON u.id = e.user_id
                LEFT JOIN payment_methods pm ON pm.id = e.payment_method_id
                LEFT JOIN suppliers s ON s.id = e.supplier_id
                WHERE ' . $where . '
                ORDER BY ' . $orderBy;
        if ($limit !== null) {
            $sql .= sprintf(' LIMIT %d OFFSET %d', $limit, $offset);
        }
        return Database::select($sql, $params);
    }

    /**
     * @param array<string,mixed> $filters
     */
    public static function countQuery(array $filters = []): int
    {
        [$where, $params] = self::buildFilters($filters);
        return (int) Database::scalar(
            'SELECT COUNT(*) FROM expenses e WHERE ' . $where,
            $params
        );
    }

    /**
     * @param array<string,mixed> $filters
     * @return array{0:string,1:array<string,mixed>}
     */
    private static function buildFilters(array $filters): array
    {
        $conditions = ['1 = 1'];
        $params = [];

        if (!empty($filters['search'])) {
            $conditions[] = '(e.code LIKE :search OR e.description LIKE :search OR e.invoice_number LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['status'])) {
            $statuses = is_array($filters['status']) ? $filters['status'] : [$filters['status']];
            $statuses = array_values(array_filter($statuses));
            if ($statuses !== []) {
                $placeholders = [];
                foreach ($statuses as $i => $status) {
                    $key = ":st{$i}";
                    $placeholders[] = $key;
                    $params[$key] = $status;
                }
                $conditions[] = 'e.status IN (' . implode(', ', $placeholders) . ')';
            }
        }
        if (!empty($filters['category_id'])) {
            $conditions[] = 'e.category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['department_id'])) {
            $conditions[] = 'e.department_id = :department_id';
            $params[':department_id'] = (int) $filters['department_id'];
        }
        if (!empty($filters['cost_center_id'])) {
            $conditions[] = 'e.cost_center_id = :cost_center_id';
            $params[':cost_center_id'] = (int) $filters['cost_center_id'];
        }
        if (!empty($filters['supplier_id'])) {
            $conditions[] = 'e.supplier_id = :supplier_id';
            $params[':supplier_id'] = (int) $filters['supplier_id'];
        }
        if (!empty($filters['user_id'])) {
            $conditions[] = 'e.user_id = :user_id';
            $params[':user_id'] = (int) $filters['user_id'];
        }
        if (!empty($filters['date_from'])) {
            $conditions[] = 'e.expense_date >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'e.expense_date <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }
        if (isset($filters['min_amount']) && $filters['min_amount'] !== '') {
            $conditions[] = 'e.amount_aoa >= :min_amount';
            $params[':min_amount'] = (float) $filters['min_amount'];
        }
        if (isset($filters['max_amount']) && $filters['max_amount'] !== '') {
            $conditions[] = 'e.amount_aoa <= :max_amount';
            $params[':max_amount'] = (float) $filters['max_amount'];
        }

        return [implode(' AND ', $conditions), $params];
    }

    /** @return array<string,mixed>|null */
    public static function findDetailed(int $id): ?array
    {
        return Database::selectOne(
            'SELECT e.*,
                    c.name AS category_name, c.color AS category_color,
                    sc.name AS subcategory_name,
                    d.name AS department_name,
                    cc.name AS cost_center_name,
                    u.name AS user_name, u.email AS user_email,
                    pm.name AS payment_method_name,
                    s.name AS supplier_name, s.nif AS supplier_nif
             FROM expenses e
             LEFT JOIN categories c ON c.id = e.category_id
             LEFT JOIN subcategories sc ON sc.id = e.subcategory_id
             LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN cost_centers cc ON cc.id = e.cost_center_id
             LEFT JOIN users u ON u.id = e.user_id
             LEFT JOIN payment_methods pm ON pm.id = e.payment_method_id
             LEFT JOIN suppliers s ON s.id = e.supplier_id
             WHERE e.id = ? LIMIT 1',
            [$id]
        );
    }

    /** Soma total (amount_aoa) segundo filtros. */
    public static function sumQuery(array $filters = [], string $column = 'amount_aoa'): float
    {
        [$where, $params] = self::buildFilters($filters);
        return (float) Database::scalar(
            "SELECT COALESCE(SUM(e.{$column}), 0) FROM expenses e WHERE " . $where,
            $params
        );
    }
}

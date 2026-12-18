<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Budget extends Model
{
    protected static string $table = 'budgets';

    public static function allWithRelations(): array
    {
        return Database::select(
            'SELECT b.*, d.name AS department_name, cc.name AS cost_center_name, u.name AS creator_name
             FROM budgets b
             LEFT JOIN departments d ON d.id = b.department_id
             LEFT JOIN cost_centers cc ON cc.id = b.cost_center_id
             LEFT JOIN users u ON u.id = b.created_by
             ORDER BY b.year DESC, b.month DESC, b.id DESC'
        );
    }

    public static function categories(int $budgetId): array
    {
        return Database::select(
            'SELECT bc.*, c.name AS category_name, c.color AS category_color
             FROM budget_categories bc
             INNER JOIN categories c ON c.id = bc.category_id
             WHERE bc.budget_id = ? ORDER BY c.name',
            [$budgetId]
        );
    }

    /** Devolve o orçamento activo aplicável a um departamento/categoria e período. */
    public static function findApplicable(?int $departmentId, ?int $costCenterId, string $date): ?array
    {
        $year = (int) date('Y', strtotime($date));
        $month = (int) date('n', strtotime($date));

        $sql = 'SELECT * FROM budgets
                WHERE status = ?
                  AND year = ?
                  AND (period_type = "anual" OR (period_type = "mensal" AND month = ?))
                  AND (department_id = ? OR department_id IS NULL)
                  AND (cost_center_id = ? OR cost_center_id IS NULL)
                ORDER BY department_id IS NULL ASC, cost_center_id IS NULL ASC
                LIMIT 1';
        return Database::selectOne($sql, ['active', $year, $month, $departmentId, $costCenterId]);
    }
}

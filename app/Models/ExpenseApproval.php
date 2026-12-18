<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class ExpenseApproval extends Model
{
    protected static string $table = 'expense_approvals';

    public static function forExpense(int $expenseId): array
    {
        return Database::select(
            'SELECT ea.*, u.name AS approver_name
             FROM expense_approvals ea
             LEFT JOIN users u ON u.id = ea.approver_id
             WHERE ea.expense_id = ?
             ORDER BY ea.level ASC, ea.id ASC',
            [$expenseId]
        );
    }

    public static function pendingFor(int $approverId): array
    {
        return Database::select(
            'SELECT ea.*, e.code, e.description, e.amount_aoa, e.expense_date
             FROM expense_approvals ea
             INNER JOIN expenses e ON e.id = ea.expense_id
             WHERE ea.approver_id = ? AND ea.decision = ?
             ORDER BY e.expense_date DESC',
            [$approverId, 'pendente']
        );
    }

    /** Devolve o nível pendente actualmente em decisão de uma despesa. */
    public static function currentPending(int $expenseId): ?array
    {
        return Database::selectOne(
            'SELECT * FROM expense_approvals
             WHERE expense_id = ? AND decision = "pendente"
             ORDER BY level ASC LIMIT 1',
            [$expenseId]
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class ExpenseAttachment extends Model
{
    protected static string $table = 'expense_attachments';

    public static function forExpense(int $expenseId): array
    {
        return self::where(['expense_id' => $expenseId], 'id ASC');
    }
}

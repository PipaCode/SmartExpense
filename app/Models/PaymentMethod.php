<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class PaymentMethod extends Model
{
    protected static string $table = 'payment_methods';

    public static function activeOptions(): array
    {
        return self::where(['status' => 'active'], 'name ASC');
    }
}

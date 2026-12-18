<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Currency extends Model
{
    protected static string $table = 'currencies';
    protected static string $primaryKey = 'code';

    public static function allOrdered(): array
    {
        return self::all('is_default DESC, code ASC');
    }
}

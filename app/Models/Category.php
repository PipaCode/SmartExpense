<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class Category extends Model
{
    protected static string $table = 'categories';

    public static function allWithUsage(): array
    {
        return Database::select(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM subcategories s WHERE s.category_id = c.id) AS subcategories_count,
                    (SELECT COUNT(*) FROM expenses e WHERE e.category_id = c.id) AS expenses_count
             FROM categories c ORDER BY c.name ASC'
        );
    }

    public static function activeOptions(): array
    {
        return Database::select(
            'SELECT id, name, color, icon FROM categories WHERE status = ? ORDER BY name',
            ['active']
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function activeSubcategories(?int $categoryId = null): array
    {
        $sql = 'SELECT id, category_id, name FROM subcategories WHERE status = ?';
        $params = ['active'];
        if ($categoryId) {
            $sql .= ' AND category_id = ?';
            $params[] = $categoryId;
        }
        return Database::select($sql . ' ORDER BY name', $params);
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        return self::existsIn('categories', 'name', $name, $exceptId);
    }

    /** Subcategorias de uma categoria (com estado), para gestão. */
    public static function subcategoriesOf(int $categoryId): array
    {
        return Database::select(
            'SELECT s.*, (SELECT COUNT(*) FROM expenses e WHERE e.subcategory_id = s.id) AS expenses_count
             FROM subcategories s WHERE s.category_id = ? ORDER BY s.name ASC',
            [$categoryId]
        );
    }

    public static function subcategoryNameExists(int $categoryId, string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM subcategories WHERE category_id = ? AND name = ?';
        $params = [$categoryId, $name];
        if ($exceptId) {
            $sql .= ' AND id != ?';
            $params[] = $exceptId;
        }
        return (int) Database::scalar($sql, $params) > 0;
    }

    private static function existsIn(string $table, string $column, string $value, ?int $exceptId): bool
    {
        $sql = "SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?";
        $params = [$value];
        if ($exceptId) {
            $sql .= ' AND id != ?';
            $params[] = $exceptId;
        }
        return (int) Database::scalar($sql, $params) > 0;
    }
}

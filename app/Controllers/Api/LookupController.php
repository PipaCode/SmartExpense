<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Models\Category;

/**
 * Consultas auxiliares (lookups) para formulários dinâmicos.
 */
final class LookupController extends Controller
{
    public function subcategories(): void
    {
        $categoryId = (int) $this->request->input('category_id', 0);
        if ($categoryId <= 0) {
            $this->json(['data' => []]);
        }

        $rows = Category::activeSubcategories($categoryId);
        $this->json([
            'data' => array_map(
                static fn (array $row): array => ['id' => (int) $row['id'], 'name' => (string) $row['name']],
                $rows
            ),
        ]);
    }
}

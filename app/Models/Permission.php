<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

/**
 * Modelo de permissões.
 */
final class Permission extends Model
{
    protected static string $table = 'permissions';

    /** Permissões agrupadas por módulo. */
    public static function groupedByModule(): array
    {
        $rows = Database::select('SELECT * FROM permissions ORDER BY module ASC, name ASC');
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['module']][] = $row;
        }
        return $grouped;
    }

    public static function labels(): array
    {
        $map = [
            'dashboard'     => 'Dashboard',
            'users'         => 'Utilizadores',
            'roles'         => 'Perfis e Permissões',
            'expenses'      => 'Despesas',
            'categories'    => 'Categorias',
            'suppliers'     => 'Fornecedores',
            'income'        => 'Receitas',
            'budgets'       => 'Orçamentos',
            'departments'   => 'Departamentos',
            'approvals'     => 'Aprovações',
            'reports'       => 'Relatórios',
            'notifications' => 'Notificações',
            'audit'         => 'Auditoria',
            'settings'      => 'Configurações',
        ];
        return $map;
    }
}

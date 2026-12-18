<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Gera etiquetas (badges) HTML para estados e valores.
 */
final class StatusBadge
{
    private const EXPENSE_MAP = [
        'rascunho'  => ['Rascunho', 'gray', 'fa-pen'],
        'submetida' => ['Submetida', 'blue', 'fa-paper-plane'],
        'pendente'  => ['Pendente', 'amber', 'fa-hourglass-half'],
        'aprovada'  => ['Aprovada', 'green', 'fa-circle-check'],
        'rejeitada' => ['Rejeitada', 'red', 'fa-circle-xmark'],
        'paga'      => ['Paga', 'purple', 'fa-money-bill-wave'],
        'cancelada' => ['Cancelada', 'gray', 'fa-ban'],
    ];

    public static function expense(string $status): string
    {
        [$label, $tone, $icon] = self::EXPENSE_MAP[$status] ?? [ucfirst($status), 'gray', 'fa-circle'];
        return sprintf('<span class="badge badge--%s"><i class="fa-solid %s"></i> %s</span>', $tone, $icon, e($label));
    }

    public static function active(string $status): string
    {
        return $status === 'active'
            ? '<span class="badge badge--green"><i class="fa-solid fa-circle-check"></i> Activo</span>'
            : '<span class="badge badge--gray"><i class="fa-solid fa-circle-minus"></i> Inactivo</span>';
    }

    public static function boolean(bool $value, string $trueLabel = 'Sim', string $falseLabel = 'Não'): string
    {
        return $value
            ? sprintf('<span class="badge badge--green">%s</span>', e($trueLabel))
            : sprintf('<span class="badge badge--gray">%s</span>', e($falseLabel));
    }
}

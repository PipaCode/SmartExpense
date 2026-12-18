<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\AuditLog;
use App\Models\User;

/**
 * Auditoria: histórico de operações relevantes.
 */
final class AuditController extends Controller
{
    public function index(): void
    {
        $filters = [
            'user_id'   => $this->request->input('user_id'),
            'entity'    => (string) $this->request->input('entity', ''),
            'action'    => (string) $this->request->input('action', ''),
            'date_from' => $this->request->input('date_from'),
            'date_to'   => $this->request->input('date_to'),
        ];

        $page = max(1, (int) $this->request->input('page', 1));
        $perPage = 40;
        $total = AuditLog::countQuery($filters);
        $pages = max(1, (int) ceil($total / $perPage));

        $logs = AuditLog::query($filters, $perPage, ($page - 1) * $perPage);

        $entities = array_map(
            static fn (array $r): string => (string) $r['entity'],
            Database::select('SELECT DISTINCT entity FROM audit_logs ORDER BY entity')
        );
        $actions = array_map(
            static fn (array $r): string => (string) $r['action'],
            Database::select('SELECT DISTINCT action FROM audit_logs ORDER BY action')
        );

        $this->view('audit/index', [
            'title'      => 'Auditoria',
            'pageTitle'  => 'Auditoria',
            'pageSubtitle' => $total . ' registo(s)',
            'logs'       => $logs,
            'filters'    => $filters,
            'users'      => User::allWithDetails(),
            'entities'   => $entities,
            'actions'    => $actions,
            'page'       => $page,
            'pages'      => $pages,
            'total'      => $total,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Expense;
use App\Services\BudgetService;
use App\Services\DashboardService;

/**
 * Dashboard executivo com indicadores e gráficos.
 */
final class DashboardController extends Controller
{
    public function index(): void
    {
        $period = (string) ($this->request->input('period') ?? 'year');
        $range = DashboardService::resolvePeriod(
            $period,
            $this->request->input('date_from'),
            $this->request->input('date_to')
        );

        $metrics = DashboardService::metrics($range);
        $charts = [
            'evolution'   => DashboardService::monthlyEvolution(12),
            'category'    => DashboardService::byCategory($range),
            'department'  => DashboardService::byDepartment($range),
            'costCenter'  => DashboardService::byCostCenter($range),
            'budget'      => DashboardService::budgetVsActual(),
            'status'      => DashboardService::byStatus(),
        ];

        $recent = Expense::query([], 'e.created_at DESC', 6);
        $budgets = Budget::allWithRelations();
        foreach (array_slice($budgets, 0, 4) as $i => $budget) {
            $budgets[$i]['execution'] = BudgetService::execution($budget);
        }

        $recentAudit = AuditLog::query([], 5);

        $this->view('dashboard/index', [
            'title'       => 'Dashboard',
            'pageTitle'   => 'Dashboard',
            'pageSubtitle' => 'Visão geral financeira · ' . $range['label'],
            'period'      => $period,
            'range'       => $range,
            'metrics'     => $metrics,
            'charts'      => $charts,
            'recent'      => $recent,
            'budgets'     => array_slice($budgets, 0, 4),
            'recentAudit' => $recentAudit,
        ]);
    }
}

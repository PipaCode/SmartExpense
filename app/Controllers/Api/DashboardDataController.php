<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Services\DashboardService;

/**
 * Dados do dashboard em JSON (actualização dinâmica).
 */
final class DashboardDataController extends Controller
{
    public function index(): void
    {
        $range = $this->range();
        $this->json([
            'range'   => $range,
            'metrics' => DashboardService::metrics($range),
        ]);
    }

    public function charts(): void
    {
        $range = $this->range();
        $this->json([
            'range'  => $range,
            'charts' => [
                'evolution'  => DashboardService::monthlyEvolution(12),
                'category'   => DashboardService::byCategory($range),
                'department' => DashboardService::byDepartment($range),
                'costCenter' => DashboardService::byCostCenter($range),
                'budget'     => DashboardService::budgetVsActual(),
                'status'     => DashboardService::byStatus(),
            ],
        ]);
    }

    /** @return array{date_from:string,date_to:string,label:string} */
    private function range(): array
    {
        return DashboardService::resolvePeriod(
            (string) $this->request->input('period', 'year'),
            $this->request->input('date_from'),
            $this->request->input('date_to')
        );
    }
}

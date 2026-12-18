<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Cálculo dos indicadores e séries para o dashboard e relatórios.
 */
final class DashboardService
{
    /**
     * Indicadores principais para o período indicado.
     * @param array{date_from?:string,date_to?:string} $filters
     * @return array<string,mixed>
     */
    public static function metrics(array $filters): array
    {
        $from = $filters['date_from'] ?? date('Y-m-01');
        $to   = $filters['date_to'] ?? date('Y-m-t');

        $base = 'FROM expenses WHERE status != "cancelada"';

        $total        = (float) Database::scalar("SELECT COALESCE(SUM(amount_aoa),0) {$base}");
        $periodTotal  = (float) Database::scalar("SELECT COALESCE(SUM(amount_aoa),0) {$base} AND expense_date BETWEEN ? AND ?", [$from, $to]);

        $pending      = (float) Database::scalar("SELECT COALESCE(SUM(amount_aoa),0) {$base} AND status IN ('submetida','pendente')");
        $pendingCount = (int) Database::scalar("SELECT COUNT(*) {$base} AND status IN ('submetida','pendente')");
        $approved     = (float) Database::scalar("SELECT COALESCE(SUM(amount_aoa),0) {$base} AND status = 'aprovada'");
        $rejected     = (float) Database::scalar("SELECT COALESCE(SUM(amount_aoa),0) {$base} AND status = 'rejeitada'");
        $rejectedCount = (int) Database::scalar("SELECT COUNT(*) {$base} AND status = 'rejeitada'");
        $paid         = (float) Database::scalar("SELECT COALESCE(SUM(amount_aoa),0) {$base} AND status = 'paga'");

        // Mês actual e anterior (variação)
        $monthStart = date('Y-m-01');
        $monthEnd   = date('Y-m-t');
        $prevStart  = date('Y-m-01', strtotime('-1 month'));
        $prevEnd    = date('Y-m-t', strtotime('-1 month'));

        $currentMonth = (float) Database::scalar("SELECT COALESCE(SUM(amount_aoa),0) {$base} AND expense_date BETWEEN ? AND ?", [$monthStart, $monthEnd]);
        $previousMonth = (float) Database::scalar("SELECT COALESCE(SUM(amount_aoa),0) {$base} AND expense_date BETWEEN ? AND ?", [$prevStart, $prevEnd]);

        $variation = $previousMonth > 0
            ? round((($currentMonth - $previousMonth) / $previousMonth) * 100, 1)
            : ($currentMonth > 0 ? 100.0 : 0.0);

        // Média mensal (últimos 12 meses)
        $avgRow = Database::selectOne(
            "SELECT COALESCE(AVG(m.total),0) AS avg FROM (
                SELECT DATE_FORMAT(expense_date, '%Y-%m') AS ym, SUM(amount_aoa) AS total
                {$base} AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                GROUP BY ym
             ) m"
        );
        $monthlyAverage = (float) ($avgRow['avg'] ?? 0);

        // Receitas do período
        $incomes = (float) Database::scalar(
            "SELECT COALESCE(SUM(amount_aoa),0) FROM incomes WHERE status = 'registada' AND income_date BETWEEN ? AND ?",
            [$from, $to]
        );

        // Orçamento disponível e execução (orçamentos activos do ano)
        $budgetTotal = (float) Database::scalar("SELECT COALESCE(SUM(total_amount),0) FROM budgets WHERE status = 'active' AND year = ?", [(int) date('Y')]);
        $budgetSpent = (float) Database::scalar(
            "SELECT COALESCE(SUM(amount_aoa),0) {$base} AND YEAR(expense_date) = ? AND status IN ('aprovada','paga')",
            [(int) date('Y')]
        );
        $budgetAvailable = max(0, $budgetTotal - $budgetSpent);
        $budgetExec = $budgetTotal > 0 ? round(($budgetSpent / $budgetTotal) * 100, 1) : 0.0;

        return [
            'total'            => $total,
            'period_total'     => $periodTotal,
            'incomes'          => $incomes,
            'pending'          => $pending,
            'pending_count'    => $pendingCount,
            'approved'         => $approved,
            'rejected'         => $rejected,
            'rejected_count'   => $rejectedCount,
            'paid'             => $paid,
            'current_month'    => $currentMonth,
            'previous_month'   => $previousMonth,
            'variation'        => $variation,
            'monthly_average'  => $monthlyAverage,
            'budget_total'     => $budgetTotal,
            'budget_spent'     => $budgetSpent,
            'budget_available' => $budgetAvailable,
            'budget_execution' => $budgetExec,
        ];
    }

    /** Evolução mensal das despesas (últimos N meses). */
    public static function monthlyEvolution(int $months = 12): array
    {
        $rows = Database::select(
            "SELECT DATE_FORMAT(expense_date, '%Y-%m') AS ym, SUM(amount_aoa) AS total
             FROM expenses
             WHERE status != 'cancelada' AND expense_date >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
             GROUP BY ym ORDER BY ym ASC",
            [$months]
        );
        $map = [];
        foreach ($rows as $row) {
            $map[$row['ym']] = (float) $row['total'];
        }

        $labels = [];
        $data = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $key = date('Y-m', strtotime("-{$i} months"));
            $labels[] = self::monthLabel($key);
            $data[] = $map[$key] ?? 0.0;
        }
        return ['labels' => $labels, 'data' => $data];
    }

    /** Distribuição por categoria. */
    public static function byCategory(array $filters = []): array
    {
        [$where, $params] = self::dateFilter($filters);
        $rows = Database::select(
            "SELECT COALESCE(c.name, 'Sem categoria') AS label, COALESCE(c.color, '#94A3B8') AS color,
                    SUM(e.amount_aoa) AS total
             FROM expenses e
             LEFT JOIN categories c ON c.id = e.category_id
             WHERE e.status != 'cancelada' {$where}
             GROUP BY e.category_id, c.name, c.color
             ORDER BY total DESC",
            $params
        );
        return [
            'labels' => array_column($rows, 'label'),
            'colors' => array_column($rows, 'color'),
            'data'   => array_map('floatval', array_column($rows, 'total')),
        ];
    }

    /** Distribuição por departamento. */
    public static function byDepartment(array $filters = []): array
    {
        [$where, $params] = self::dateFilter($filters);
        $rows = Database::select(
            "SELECT COALESCE(d.name, 'Sem departamento') AS label, SUM(e.amount_aoa) AS total
             FROM expenses e
             LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.status != 'cancelada' {$where}
             GROUP BY e.department_id, d.name
             ORDER BY total DESC",
            $params
        );
        return [
            'labels' => array_column($rows, 'label'),
            'data'   => array_map('floatval', array_column($rows, 'total')),
        ];
    }

    /** Distribuição por centro de custo. */
    public static function byCostCenter(array $filters = []): array
    {
        [$where, $params] = self::dateFilter($filters);
        $rows = Database::select(
            "SELECT COALESCE(cc.name, 'Sem centro de custo') AS label, SUM(e.amount_aoa) AS total
             FROM expenses e
             LEFT JOIN cost_centers cc ON cc.id = e.cost_center_id
             WHERE e.status != 'cancelada' {$where}
             GROUP BY e.cost_center_id, cc.name
             ORDER BY total DESC",
            $params
        );
        return [
            'labels' => array_column($rows, 'label'),
            'data'   => array_map('floatval', array_column($rows, 'total')),
        ];
    }

    /** Orçamento vs realizado (por categoria dos orçamentos activos do ano). */
    public static function budgetVsActual(): array
    {
        $rows = Database::select(
            "SELECT c.name AS label, SUM(bc.amount) AS budget,
                    (SELECT COALESCE(SUM(e.amount_aoa),0) FROM expenses e
                     WHERE e.category_id = bc.category_id AND e.status IN ('aprovada','paga')
                       AND YEAR(e.expense_date) = b.year) AS actual
             FROM budget_categories bc
             INNER JOIN budgets b ON b.id = bc.budget_id AND b.status = 'active' AND b.year = ?
             INNER JOIN categories c ON c.id = bc.category_id
             GROUP BY bc.category_id, c.name, b.year
             ORDER BY budget DESC",
            [(int) date('Y')]
        );
        return [
            'labels' => array_column($rows, 'label'),
            'budget' => array_map('floatval', array_column($rows, 'budget')),
            'actual' => array_map('floatval', array_column($rows, 'actual')),
        ];
    }

    /** Despesas por estado (contagem). */
    public static function byStatus(): array
    {
        $rows = Database::select(
            "SELECT status, COUNT(*) AS total FROM expenses GROUP BY status"
        );
        $labels = [];
        $data = [];
        foreach ($rows as $row) {
            $labels[] = \App\Models\Expense::statusLabel($row['status']);
            $data[] = (int) $row['total'];
        }
        return ['labels' => $labels, 'data' => $data];
    }

    /** Top categorias, departamentos e fornecedores para a área de análise. */
    public static function topEntities(array $filters = []): array
    {
        [$where, $params] = self::dateFilter($filters);

        $topCategories = Database::select(
            "SELECT c.name AS label, SUM(e.amount_aoa) AS total, COUNT(*) AS cnt
             FROM expenses e LEFT JOIN categories c ON c.id = e.category_id
             WHERE e.status != 'cancelada' {$where}
             GROUP BY e.category_id, c.name ORDER BY total DESC LIMIT 5",
            $params
        );
        $topDepartments = Database::select(
            "SELECT d.name AS label, SUM(e.amount_aoa) AS total, COUNT(*) AS cnt
             FROM expenses e LEFT JOIN departments d ON d.id = e.department_id
             WHERE e.status != 'cancelada' {$where}
             GROUP BY e.department_id, d.name ORDER BY total DESC LIMIT 5",
            $params
        );
        $topSuppliers = Database::select(
            "SELECT COALESCE(s.name, 'Sem fornecedor') AS label, SUM(e.amount_aoa) AS total, COUNT(*) AS cnt
             FROM expenses e LEFT JOIN suppliers s ON s.id = e.supplier_id
             WHERE e.status != 'cancelada' {$where}
             GROUP BY e.supplier_id, s.name ORDER BY total DESC LIMIT 5",
            $params
        );

        return [
            'categories'  => $topCategories,
            'departments' => $topDepartments,
            'suppliers'   => $topSuppliers,
        ];
    }

    /** @param array{date_from?:string,date_to?:string} $filters @return array{0:string,1:array<int,mixed>} */
    private static function dateFilter(array $filters): array
    {
        $sql = '';
        $params = [];
        if (!empty($filters['date_from'])) {
            $sql .= ' AND e.expense_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= ' AND e.expense_date <= ?';
            $params[] = $filters['date_to'];
        }
        return [$sql, $params];
    }

    private static function monthLabel(string $ym): string
    {
        $months = ['01'=>'Jan','02'=>'Fev','03'=>'Mar','04'=>'Abr','05'=>'Mai','06'=>'Jun',
                   '07'=>'Jul','08'=>'Ago','09'=>'Set','10'=>'Out','11'=>'Nov','12'=>'Dez'];
        [$y, $m] = explode('-', $ym);
        return ($months[$m] ?? $m) . '/' . substr($y, 2);
    }

    /**
     * Resolve intervalos de período pré-definidos para datas.
     * @return array{date_from:string,date_to:string,label:string}
     */
    public static function resolvePeriod(?string $period, ?string $from = null, ?string $to = null): array
    {
        $today = date('Y-m-d');
        switch ($period) {
            case 'today':
                return ['date_from' => $today, 'date_to' => $today, 'label' => 'Hoje'];
            case 'week':
                return ['date_from' => date('Y-m-d', strtotime('monday this week')), 'date_to' => date('Y-m-d', strtotime('sunday this week')), 'label' => 'Esta semana'];
            case 'month':
                return ['date_from' => date('Y-m-01'), 'date_to' => date('Y-m-t'), 'label' => 'Este mês'];
            case 'quarter':
                return ['date_from' => date('Y-m-01', strtotime('-2 months')), 'date_to' => date('Y-m-t'), 'label' => 'Últimos 3 meses'];
            case 'semester':
                return ['date_from' => date('Y-m-01', strtotime('-5 months')), 'date_to' => date('Y-m-t'), 'label' => 'Últimos 6 meses'];
            case 'year':
                return ['date_from' => date('Y-01-01'), 'date_to' => date('Y-12-31'), 'label' => 'Este ano'];
            case 'custom':
                return [
                    'date_from' => $from ?: date('Y-m-01'),
                    'date_to'   => $to ?: $today,
                    'label'     => 'Intervalo personalizado',
                ];
            default:
                return ['date_from' => date('Y-m-01', strtotime('-11 months')), 'date_to' => date('Y-m-t'), 'label' => 'Últimos 12 meses'];
        }
    }
}

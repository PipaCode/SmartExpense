<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Budget;
use App\Models\Setting;

/**
 * Cálculo da execução orçamental e geração de alertas.
 */
final class BudgetService
{
    /**
     * Calcula a execução de um orçamento.
     * @param array<string,mixed> $budget
     * @return array{total:float,spent:float,remaining:float,percentage:float}
     */
    public static function execution(array $budget): array
    {
        $total = (float) $budget['total_amount'];
        $spent = self::spent($budget);
        $remaining = $total - $spent;
        $percentage = $total > 0 ? round(($spent / $total) * 100, 2) : 0.0;

        return [
            'total'      => round($total, 2),
            'spent'      => round($spent, 2),
            'remaining'  => round($remaining, 2),
            'percentage' => $percentage,
        ];
    }

    /** @param array<string,mixed> $budget */
    public static function spent(array $budget): float
    {
        [$from, $to] = self::periodRange($budget);

        $sql = 'SELECT COALESCE(SUM(amount_aoa), 0) FROM expenses
                WHERE status IN ("aprovada","paga")
                  AND expense_date BETWEEN ? AND ?';
        $params = [$from, $to];

        if (!empty($budget['department_id'])) {
            $sql .= ' AND department_id = ?';
            $params[] = (int) $budget['department_id'];
        }
        if (!empty($budget['cost_center_id'])) {
            $sql .= ' AND cost_center_id = ?';
            $params[] = (int) $budget['cost_center_id'];
        }
        return (float) Database::scalar($sql, $params);
    }

    /** @param array<string,mixed> $budget @return array{0:string,1:string} */
    public static function periodRange(array $budget): array
    {
        $year = (int) $budget['year'];
        if ($budget['period_type'] === 'anual' || empty($budget['month'])) {
            return [sprintf('%d-01-01', $year), sprintf('%d-12-31', $year)];
        }
        $month = (int) $budget['month'];
        $from = sprintf('%d-%02d-01', $year, $month);
        $to = date('Y-m-t', strtotime($from));
        return [$from, $to];
    }

    /**
     * Execução por categoria de um orçamento.
     * @param array<string,mixed> $budget
     * @return array<int,array<string,mixed>>
     */
    public static function categoryExecution(array $budget): array
    {
        $categories = Budget::categories((int) $budget['id']);
        [$from, $to] = self::periodRange($budget);

        foreach ($categories as &$category) {
            $sql = 'SELECT COALESCE(SUM(amount_aoa), 0) FROM expenses
                    WHERE status IN ("aprovada","paga")
                      AND expense_date BETWEEN ? AND ?
                      AND category_id = ?';
            $params = [$from, $to, (int) $category['category_id']];
            if (!empty($budget['department_id'])) {
                $sql .= ' AND department_id = ?';
                $params[] = (int) $budget['department_id'];
            }
            $spent = (float) Database::scalar($sql, $params);
            $amount = (float) $category['amount'];
            $category['spent'] = round($spent, 2);
            $category['remaining'] = round($amount - $spent, 2);
            $category['percentage'] = $amount > 0 ? round(($spent / $amount) * 100, 2) : 0.0;
        }
        unset($category);

        return $categories;
    }

    /**
     * Avalia os alertas orçamentais após a aprovação de uma despesa.
     * @param array<string,mixed> $expense
     */
    public static function evaluateAlerts(array $expense): void
    {
        $budget = Budget::findApplicable(
            !empty($expense['department_id']) ? (int) $expense['department_id'] : null,
            !empty($expense['cost_center_id']) ? (int) $expense['cost_center_id'] : null,
            (string) $expense['expense_date']
        );
        if (!$budget) {
            return;
        }

        $execution = self::execution($budget);
        $percentage = $execution['percentage'];

        $thresholds = [
            1 => (int) ($budget['alert_threshold_1'] ?? Setting::get('budget_alert_1', '70')),
            2 => (int) ($budget['alert_threshold_2'] ?? Setting::get('budget_alert_2', '85')),
            3 => (int) ($budget['alert_threshold_3'] ?? Setting::get('budget_alert_3', '100')),
        ];

        $recipients = self::alertRecipients($budget);

        foreach ($thresholds as $level => $threshold) {
            $reached = $level === 3 ? $percentage >= 100 : ($percentage >= $threshold && $percentage < ($thresholds[$level + 1] ?? 200));
            if (!$reached || $recipients === []) {
                continue;
            }

            $marker = sprintf('budget-alert-%d-%d-%d-%s', (int) $budget['id'], $level, $percentage >= 100 ? 1 : 0, date('Y-m'));
            $type = $percentage >= 100 ? 'budget_exceeded' : 'budget_warning';
            $title = $percentage >= 100 ? 'Orçamento ultrapassado' : 'Orçamento próximo do limite';

            foreach ($recipients as $userId) {
                $already = (int) Database::scalar(
                    'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND link = ?',
                    [$userId, $marker]
                );
                if ($already > 0) {
                    continue;
                }
                NotificationService::notify(
                    $userId,
                    $type,
                    $title,
                    sprintf(
                        'O orçamento "%s" atingiu %s%% de execução (%s de %s).',
                        $budget['name'],
                        number_format($percentage, 1, ',', '.'),
                        money($execution['spent'], 'AOA'),
                        money($execution['total'], 'AOA')
                    ),
                    $marker
                );
            }
        }
    }

    /** @param array<string,mixed> $budget @return array<int,int> */
    private static function alertRecipients(array $budget): array
    {
        $rows = Database::select(
            'SELECT DISTINCT u.id FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE r.slug IN ("gestor_financeiro","admin","super_admin") AND u.status = "active"'
        );
        $recipients = array_map('intval', array_column($rows, 'id'));
        if (!empty($budget['created_by'])) {
            $recipients[] = (int) $budget['created_by'];
        }
        if (!empty($budget['department_id'])) {
            $manager = Database::scalar('SELECT manager_id FROM departments WHERE id = ?', [(int) $budget['department_id']]);
            if ($manager) {
                $recipients[] = (int) $manager;
            }
        }
        return array_values(array_unique($recipients));
    }
}

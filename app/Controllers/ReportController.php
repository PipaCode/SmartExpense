<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Category;
use App\Models\CostCenter;
use App\Models\Department;
use App\Models\Expense;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AuditService;
use App\Services\DashboardService;

/**
 * Relatórios e análise financeira (Business Intelligence).
 */
final class ReportController extends Controller
{
    /** Dimensões de agrupamento disponíveis. */
    public const DIMENSIONS = [
        'general'     => 'Relatório Geral',
        'category'    => 'Despesas por Categoria',
        'department'  => 'Despesas por Departamento',
        'cost_center' => 'Despesas por Centro de Custo',
        'supplier'    => 'Despesas por Fornecedor',
        'user'        => 'Despesas por Colaborador',
        'status'      => 'Despesas por Estado',
        'month'       => 'Comparativo Mensal',
    ];

    private const PERIODS = [
        'today'    => 'Hoje',
        'week'     => 'Esta semana',
        'month'    => 'Este mês',
        'quarter'  => 'Últimos 3 meses',
        'semester' => 'Últimos 6 meses',
        'year'     => 'Este ano',
    ];

    public function index(): void
    {
        $ctx = $this->context();

        $charts = [
            'evolution'  => DashboardService::monthlyEvolution(12),
            'category'   => DashboardService::byCategory($ctx['range']),
            'department' => DashboardService::byDepartment($ctx['range']),
            'budget'     => DashboardService::budgetVsActual(),
        ];

        $this->view('reports/index', [
            'title'      => 'Relatórios',
            'pageTitle'  => 'Relatórios e Análise Financeira',
            'pageSubtitle' => 'Business Intelligence · ' . $ctx['range']['label'],
            'dimension'  => $ctx['dimension'],
            'dimensions' => self::DIMENSIONS,
            'periods'    => self::PERIODS,
            'period'     => $ctx['period'],
            'range'      => $ctx['range'],
            'filters'    => $ctx['filters'],
            'metrics'    => $ctx['metrics'],
            'breakdown'  => $ctx['breakdown'],
            'top'        => $ctx['top'],
            'expenses'   => $ctx['expenses'],
            'lookups'    => $ctx['lookups'],
            'charts'     => $charts,
        ]);
    }

    public function export(): void
    {
        $ctx   = $this->context();
        $format = strtolower((string) ($this->request->input('format') ?? 'csv'));

        $headers = ['Código', 'Descrição', 'Categoria', 'Departamento', 'Centro de Custo', 'Responsável', 'Fornecedor', 'Data', 'Estado', 'Valor (AOA)'];
        $rows    = array_map(static fn (array $e): array => [
            $e['code'],
            $e['description'],
            $e['category_name'] ?? '—',
            $e['department_name'] ?? '—',
            $e['cost_center_name'] ?? '—',
            $e['user_name'] ?? '—',
            $e['supplier_name'] ?? '—',
            $e['expense_date'],
            Expense::statusLabel($e['status']),
            number_format((float) $e['amount_aoa'], 2, ',', ''),
        ], $ctx['expenses']);

        AuditService::log('export', 'reports', null, null, [
            'format'    => $format,
            'dimension' => $ctx['dimension'],
            'period'    => $ctx['range']['label'],
            'records'   => count($rows),
        ]);

        if ($format === 'pdf' || $format === 'print') {
            $this->view('reports/print', [
                'title'      => 'Relatório de Despesas',
                'range'      => $ctx['range'],
                'dimension'  => $ctx['dimension'],
                'dimLabel'   => self::DIMENSIONS[$ctx['dimension']] ?? '',
                'metrics'    => $ctx['metrics'],
                'breakdown'  => $ctx['breakdown'],
                'expenses'   => $ctx['expenses'],
                'generatedAt' => date('d/m/Y H:i'),
            ], '');
            return;
        }

        $filename = 'relatorio_despesas_' . date('Ymd_His');

        if ($format === 'xls' || $format === 'excel') {
            $this->exportExcel($headers, $rows, $filename);
        }

        $this->exportCsv($headers, $rows, $filename);
    }

    /**
     * Reúne os filtros, métricas e dados do relatório.
     * @return array<string,mixed>
     */
    private function context(): array
    {
        $period    = (string) ($this->request->input('period') ?? 'year');
        $range     = DashboardService::resolvePeriod(
            $period,
            $this->request->input('date_from'),
            $this->request->input('date_to')
        );
        $dimension = (string) ($this->request->input('dimension') ?? 'general');
        if (!isset(self::DIMENSIONS[$dimension])) {
            $dimension = 'general';
        }

        $filters = array_filter([
            'date_from'      => $range['date_from'],
            'date_to'        => $range['date_to'],
            'category_id'    => $this->request->input('category_id'),
            'department_id'  => $this->request->input('department_id'),
            'cost_center_id' => $this->request->input('cost_center_id'),
            'supplier_id'    => $this->request->input('supplier_id'),
            'user_id'        => $this->request->input('user_id'),
            'status'         => $this->request->input('status'),
        ], static fn ($v): bool => $v !== null && $v !== '');

        return [
            'period'    => $period,
            'range'     => $range,
            'dimension' => $dimension,
            'filters'   => $filters,
            'metrics'   => DashboardService::metrics($range),
            'breakdown' => $this->breakdown($dimension, $filters),
            'top'       => DashboardService::topEntities($range),
            'expenses'  => Expense::query($filters, 'e.expense_date DESC, e.id DESC'),
            'lookups'   => [
                'categories'   => Category::activeOptions(),
                'departments'  => Department::all('name ASC'),
                'cost_centers' => CostCenter::all('name ASC'),
                'suppliers'    => Supplier::all('name ASC'),
                'users'        => User::allWithDetails(),
                'statuses'     => Expense::STATUSES,
            ],
        ];
    }

    /**
     * Agrega as despesas segundo a dimensão escolhida.
     * @param array<string,mixed> $filters
     * @return array<int,array{label:string,total:float,count:int,color:?string}>
     */
    private function breakdown(string $dimension, array $filters): array
    {
        [$where, $params] = $this->whereClause($filters);

        switch ($dimension) {
            case 'category':
                $sql = "SELECT COALESCE(c.name, 'Sem categoria') AS label, COALESCE(c.color, '#94A3B8') AS color,
                               SUM(e.amount_aoa) AS total, COUNT(*) AS cnt
                        FROM expenses e LEFT JOIN categories c ON c.id = e.category_id
                        WHERE {$where} GROUP BY e.category_id, c.name, c.color ORDER BY total DESC";
                break;
            case 'department':
                $sql = "SELECT COALESCE(d.name, 'Sem departamento') AS label, NULL AS color,
                               SUM(e.amount_aoa) AS total, COUNT(*) AS cnt
                        FROM expenses e LEFT JOIN departments d ON d.id = e.department_id
                        WHERE {$where} GROUP BY e.department_id, d.name ORDER BY total DESC";
                break;
            case 'cost_center':
                $sql = "SELECT COALESCE(cc.name, 'Sem centro de custo') AS label, NULL AS color,
                               SUM(e.amount_aoa) AS total, COUNT(*) AS cnt
                        FROM expenses e LEFT JOIN cost_centers cc ON cc.id = e.cost_center_id
                        WHERE {$where} GROUP BY e.cost_center_id, cc.name ORDER BY total DESC";
                break;
            case 'supplier':
                $sql = "SELECT COALESCE(s.name, 'Sem fornecedor') AS label, NULL AS color,
                               SUM(e.amount_aoa) AS total, COUNT(*) AS cnt
                        FROM expenses e LEFT JOIN suppliers s ON s.id = e.supplier_id
                        WHERE {$where} GROUP BY e.supplier_id, s.name ORDER BY total DESC";
                break;
            case 'user':
                $sql = "SELECT COALESCE(u.name, 'Sem responsável') AS label, NULL AS color,
                               SUM(e.amount_aoa) AS total, COUNT(*) AS cnt
                        FROM expenses e LEFT JOIN users u ON u.id = e.user_id
                        WHERE {$where} GROUP BY e.user_id, u.name ORDER BY total DESC";
                break;
            case 'status':
                $sql = "SELECT e.status AS label, NULL AS color, SUM(e.amount_aoa) AS total, COUNT(*) AS cnt
                        FROM expenses e WHERE {$where} GROUP BY e.status ORDER BY total DESC";
                break;
            case 'month':
                $sql = "SELECT DATE_FORMAT(e.expense_date, '%Y-%m') AS label, NULL AS color,
                               SUM(e.amount_aoa) AS total, COUNT(*) AS cnt
                        FROM expenses e WHERE {$where} GROUP BY label ORDER BY label ASC";
                break;
            default:
                return [];
        }

        $rows = Database::select($sql, $params);

        return array_map(function (array $row) use ($dimension): array {
            $label = (string) $row['label'];
            if ($dimension === 'status') {
                $label = Expense::statusLabel($label);
            } elseif ($dimension === 'month') {
                $label = $this->monthLabel($label);
            }
            return [
                'label' => $label,
                'total' => (float) $row['total'],
                'count' => (int) $row['cnt'],
                'color' => $row['color'] !== null ? (string) $row['color'] : null,
            ];
        }, $rows);
    }

    /**
     * Constrói a cláusula WHERE e parâmetros para as consultas de relatório.
     * @param array<string,mixed> $filters
     * @return array{0:string,1:array<int,mixed>}
     */
    private function whereClause(array $filters): array
    {
        $conditions = [];
        $params = [];

        if (empty($filters['status'])) {
            $conditions[] = "e.status != 'cancelada'";
        } else {
            $conditions[] = 'e.status = ?';
            $params[] = $filters['status'];
        }

        $columns = [
            'category_id'    => 'e.category_id',
            'department_id'  => 'e.department_id',
            'cost_center_id' => 'e.cost_center_id',
            'supplier_id'    => 'e.supplier_id',
            'user_id'        => 'e.user_id',
        ];
        foreach ($columns as $key => $column) {
            if (!empty($filters[$key])) {
                $conditions[] = "{$column} = ?";
                $params[] = (int) $filters[$key];
            }
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = 'e.expense_date >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'e.expense_date <= ?';
            $params[] = $filters['date_to'];
        }

        return [implode(' AND ', $conditions), $params];
    }

    private function monthLabel(string $ym): string
    {
        $months = ['01'=>'Jan','02'=>'Fev','03'=>'Mar','04'=>'Abr','05'=>'Mai','06'=>'Jun',
                   '07'=>'Jul','08'=>'Ago','09'=>'Set','10'=>'Out','11'=>'Nov','12'=>'Dez'];
        if (!str_contains($ym, '-')) {
            return $ym;
        }
        [$y, $m] = explode('-', $ym);
        return ($months[$m] ?? $m) . '/' . $y;
    }

    /**
     * @param array<int,string> $headers
     * @param array<int,array<int,string>> $rows
     */
    private function exportCsv(array $headers, array $rows, string $filename): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        header('Cache-Control: max-age=0');

        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 para o Excel
            fputcsv($out, $headers, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }
        exit;
    }

    /**
     * @param array<int,string> $headers
     * @param array<int,array<int,string>> $rows
     */
    private function exportExcel(array $headers, array $rows, string $filename): never
    {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
        header('Cache-Control: max-age=0');

        echo "\xEF\xBB\xBF";
        echo '<html><head><meta charset="utf-8"></head><body>';
        echo '<table border="1" cellspacing="0" cellpadding="4"><thead><tr>';
        foreach ($headers as $header) {
            echo '<th style="background:#14213D;color:#fff;">' . e($header) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($row as $cell) {
                echo '<td>' . e((string) $cell) . '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table></body></html>';
        exit;
    }
}

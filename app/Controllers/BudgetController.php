<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Models\Budget;
use App\Models\Category;
use App\Models\CostCenter;
use App\Models\Department;
use App\Services\AuditService;
use App\Services\BudgetService;

/**
 * Planeamento e controlo orçamental.
 */
final class BudgetController extends Controller
{
    public function index(): void
    {
        $budgets = Budget::allWithRelations();
        $totalBudget = 0.0;
        $totalSpent = 0.0;
        $overBudget = 0;

        foreach ($budgets as &$budget) {
            $execution = BudgetService::execution($budget);
            $budget['execution'] = $execution;
            $totalBudget += $execution['total'];
            $totalSpent += $execution['spent'];
            if ($execution['percentage'] > 100) {
                $overBudget++;
            }
        }
        unset($budget);

        $this->view('budgets/index', [
            'title'        => 'Orçamentos',
            'pageTitle'    => 'Orçamentos',
            'pageSubtitle' => count($budgets) . ' orçamento(s) definidos',
            'pageActions'  => can('budgets.manage')
                ? '<a href="' . e(url('budgets/create')) . '" class="btn btn--primary"><i class="fa-solid fa-plus"></i> Novo Orçamento</a>'
                : '',
            'budgets'      => $budgets,
            'totalBudget'  => $totalBudget,
            'totalSpent'   => $totalSpent,
            'totalLeft'    => $totalBudget - $totalSpent,
            'execution'    => $totalBudget > 0 ? round(($totalSpent / $totalBudget) * 100, 2) : 0.0,
            'overBudget'   => $overBudget,
        ]);
    }

    public function create(): void
    {
        $this->view('budgets/form', [
            'title'      => 'Novo Orçamento',
            'pageTitle'  => 'Novo Orçamento',
            'budget'     => null,
            'categories' => Category::activeOptions(),
            'amounts'    => [],
            'departments' => Department::activeOptions(),
            'costCenters' => CostCenter::activeOptions(),
        ]);
    }

    public function store(): void
    {
        $data = $this->validateInput();
        $amounts = $this->categoryAmounts();

        $id = Database::transaction(function () use ($data, $amounts) {
            $data['created_by'] = auth()->id();
            $budgetId = Budget::create($data);
            $this->syncCategories($budgetId, $amounts);
            AuditService::log('create', 'budgets', $budgetId, null, $data);
            return $budgetId;
        });

        flash('success', 'Orçamento criado com sucesso.');
        $this->redirect('budgets/' . $id);
    }

    public function show(string $id): void
    {
        $budget = Budget::find((int) $id);
        if (!$budget) {
            abort(404, 'Orçamento não encontrado.');
        }

        $budget['department_name'] = $this->relationName('departments', $budget['department_id']);
        $budget['cost_center_name'] = $this->relationName('cost_centers', $budget['cost_center_id']);

        $this->view('budgets/show', [
            'title'        => 'Orçamento',
            'pageTitle'    => 'Detalhe do Orçamento',
            'pageSubtitle' => $budget['name'],
            'budget'       => $budget,
            'execution'    => BudgetService::execution($budget),
            'categoryExecution' => BudgetService::categoryExecution($budget),
            'pageActions'  => can('budgets.manage')
                ? '<a href="' . e(url('budgets/' . $budget['id'] . '/edit')) . '" class="btn btn--ghost"><i class="fa-solid fa-pen"></i> Editar</a>'
                : '',
        ]);
    }

    public function edit(string $id): void
    {
        $budget = Budget::find((int) $id);
        if (!$budget) {
            abort(404, 'Orçamento não encontrado.');
        }

        $amounts = [];
        foreach (Budget::categories((int) $id) as $row) {
            $amounts[(int) $row['category_id']] = (float) $row['amount'];
        }

        $this->view('budgets/form', [
            'title'      => 'Editar Orçamento',
            'pageTitle'  => 'Editar Orçamento',
            'budget'     => $budget,
            'categories' => Category::activeOptions(),
            'amounts'    => $amounts,
            'departments' => Department::activeOptions(),
            'costCenters' => CostCenter::activeOptions(),
        ]);
    }

    public function update(string $id): void
    {
        $budget = Budget::find((int) $id);
        if (!$budget) {
            abort(404, 'Orçamento não encontrado.');
        }

        $data = $this->validateInput();
        $amounts = $this->categoryAmounts();

        Database::transaction(function () use ($budget, $id, $data, $amounts) {
            Budget::updateById((int) $id, $data);
            $this->syncCategories((int) $id, $amounts);
            AuditService::log('update', 'budgets', (int) $id, $budget, $data);
        });

        flash('success', 'Orçamento actualizado com sucesso.');
        $this->redirect('budgets/' . $id);
    }

    public function destroy(string $id): void
    {
        $budget = Budget::find((int) $id);
        if (!$budget) {
            abort(404, 'Orçamento não encontrado.');
        }

        AuditService::log('delete', 'budgets', (int) $id, $budget, null);
        Budget::deleteById((int) $id);
        flash('success', 'Orçamento eliminado.');
        $this->redirect('budgets');
    }

    /**
     * Sincroniza os limites por categoria de um orçamento.
     * @param array<int,float> $amounts
     */
    private function syncCategories(int $budgetId, array $amounts): void
    {
        Database::delete('budget_categories', ['budget_id' => $budgetId]);
        foreach ($amounts as $categoryId => $amount) {
            if ($amount <= 0) {
                continue;
            }
            Database::insert('budget_categories', [
                'budget_id'   => $budgetId,
                'category_id' => (int) $categoryId,
                'amount'      => $amount,
            ]);
        }
    }

    /** @return array<int,float> */
    private function categoryAmounts(): array
    {
        $raw = $this->request->input('categories', []);
        $amounts = [];
        if (is_array($raw)) {
            foreach ($raw as $categoryId => $amount) {
                $value = (float) str_replace(',', '.', (string) $amount);
                if ($value > 0) {
                    $amounts[(int) $categoryId] = round($value, 2);
                }
            }
        }
        return $amounts;
    }

    /** @return array<string,mixed> */
    private function validateInput(): array
    {
        $periodType = (string) $this->request->input('period_type', 'mensal');
        $data = [
            'name'              => (string) $this->request->input('name', ''),
            'period_type'       => $periodType,
            'year'              => (string) $this->request->input('year', date('Y')),
            'month'             => $periodType === 'mensal' ? (string) $this->request->input('month', date('n')) : null,
            'department_id'     => $this->request->input('department_id') ?: null,
            'cost_center_id'    => $this->request->input('cost_center_id') ?: null,
            'total_amount'      => str_replace(',', '.', (string) $this->request->input('total_amount', '0')),
            'alert_threshold_1' => (int) $this->request->input('alert_threshold_1', 70),
            'alert_threshold_2' => (int) $this->request->input('alert_threshold_2', 85),
            'alert_threshold_3' => (int) $this->request->input('alert_threshold_3', 100),
            'status'            => (string) $this->request->input('status', 'active'),
        ];

        $rules = [
            'name'         => 'required|min:3',
            'period_type'  => 'required|in:mensal,anual',
            'year'         => 'required|numeric',
            'total_amount' => 'required|numeric|min:0',
            'status'       => 'required|in:active,closed',
        ];
        if ($periodType === 'mensal') {
            $rules['month'] = 'required|numeric';
        }
        $labels = [
            'name'         => 'nome',
            'period_type'  => 'período',
            'year'         => 'ano',
            'month'        => 'mês',
            'total_amount' => 'valor total',
            'status'       => 'estado',
        ];

        $validator = Validator::make($data, $rules, $labels);
        if ($validator->fails()) {
            throw new ValidationException($validator->errors(), $data);
        }

        $data['year'] = (int) $data['year'];
        $data['month'] = $periodType === 'mensal' ? (int) $data['month'] : null;
        $data['total_amount'] = (float) $data['total_amount'];
        $data['department_id'] = $data['department_id'] !== null ? (int) $data['department_id'] : null;
        $data['cost_center_id'] = $data['cost_center_id'] !== null ? (int) $data['cost_center_id'] : null;

        return $data;
    }

    private function relationName(string $table, mixed $id): ?string
    {
        if (empty($id)) {
            return null;
        }
        $value = Database::scalar("SELECT name FROM {$table} WHERE id = ?", [(int) $id]);
        return $value !== null ? (string) $value : null;
    }
}

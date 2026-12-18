<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Department;
use App\Models\Income;
use App\Services\AuditService;

/**
 * Gestão de receitas.
 */
final class IncomeController extends Controller
{
    public function index(): void
    {
        $filters = [
            'search'        => (string) $this->request->input('search', ''),
            'department_id' => $this->request->input('department_id'),
            'date_from'     => $this->request->input('date_from'),
            'date_to'       => $this->request->input('date_to'),
        ];

        $incomes = Income::query($filters);
        $now = date('Y-m');
        $monthTotal = 0.0;
        foreach ($incomes as $income) {
            if (str_starts_with((string) $income['income_date'], $now)) {
                $monthTotal += (float) $income['amount_aoa'];
            }
        }

        $this->view('incomes/index', [
            'title'        => 'Receitas',
            'pageTitle'    => 'Receitas',
            'pageSubtitle' => count($incomes) . ' registo(s)',
            'pageActions'  => can('income.manage')
                ? '<button class="btn btn--primary" data-modal-open="newIncomeModal"><i class="fa-solid fa-plus"></i> Nova Receita</button>'
                : '',
            'incomes'      => $incomes,
            'filters'      => $filters,
            'total'        => Income::total($filters),
            'monthTotal'   => $monthTotal,
            'categories'   => Category::activeOptions(),
            'departments'  => Department::activeOptions(),
            'currencies'   => Currency::allOrdered(),
        ]);
    }

    public function store(): void
    {
        $data = $this->validateInput();
        $data['code'] = Income::generateCode();
        $data['user_id'] = auth()->id();

        $id = Income::create($data);
        AuditService::log('create', 'incomes', $id, null, ['description' => $data['description'], 'amount' => $data['amount_aoa']]);
        flash('success', 'Receita registada com sucesso.');
        $this->redirect('incomes');
    }

    public function update(string $id): void
    {
        $incomeId = (int) $id;
        $income = Income::find($incomeId);
        if (!$income) {
            abort(404, 'Receita não encontrada.');
        }

        $data = $this->validateInput();
        Income::updateById($incomeId, $data);
        AuditService::log('update', 'incomes', $incomeId, ['amount' => $income['amount_aoa']], ['amount' => $data['amount_aoa']]);
        flash('success', 'Receita actualizada com sucesso.');
        $this->redirect('incomes');
    }

    public function destroy(string $id): void
    {
        $incomeId = (int) $id;
        $income = Income::find($incomeId);
        if (!$income) {
            abort(404, 'Receita não encontrada.');
        }

        AuditService::log('delete', 'incomes', $incomeId, ['description' => $income['description'], 'amount' => $income['amount_aoa']], null);
        Income::deleteById($incomeId);
        flash('success', 'Receita eliminada.');
        $this->redirect('incomes');
    }

    /** @return array<string,mixed> */
    private function validateInput(): array
    {
        $raw = [
            'description'   => (string) $this->request->input('description', ''),
            'category_id'   => (string) $this->request->input('category_id', ''),
            'department_id' => (string) $this->request->input('department_id', ''),
            'amount'        => str_replace(',', '.', (string) $this->request->input('amount', '0')),
            'currency'      => strtoupper((string) $this->request->input('currency', config('currency.default', 'AOA'))),
            'income_date'   => (string) $this->request->input('income_date', date('Y-m-d')),
            'source'        => (string) $this->request->input('source', ''),
            'notes'         => (string) $this->request->input('notes', ''),
        ];

        $this->validate($raw, [
            'description' => 'required|min:3',
            'amount'      => 'required|numeric|min:0.01',
            'income_date' => 'required|date',
        ], [
            'description' => 'descrição',
            'amount'      => 'valor',
            'income_date' => 'data',
        ]);

        $currency = $raw['currency'];
        $rate = 1.0;
        if ($currency !== 'AOA') {
            $row = Currency::find($currency);
            $rate = $row ? (float) $row['exchange_to_aoa'] : 1.0;
        }
        $amount = (float) $raw['amount'];

        return [
            'description'   => $raw['description'],
            'category_id'   => $raw['category_id'] !== '' ? (int) $raw['category_id'] : null,
            'department_id' => $raw['department_id'] !== '' ? (int) $raw['department_id'] : null,
            'amount'        => $amount,
            'currency'      => $currency,
            'amount_aoa'    => round($amount * $rate, 2),
            'income_date'   => $raw['income_date'],
            'source'        => $raw['source'] ?: null,
            'notes'         => $raw['notes'] ?: null,
            'status'        => 'registada',
        ];
    }
}

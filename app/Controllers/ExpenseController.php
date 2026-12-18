<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;
use App\Models\CostCenter;
use App\Models\Currency;
use App\Models\Department;
use App\Models\Expense;
use App\Models\ExpenseAttachment;
use App\Models\PaymentMethod;
use App\Models\Supplier;
use App\Services\AuditService;
use App\Services\ExpenseService;
use App\Services\UploadService;

/**
 * Gestão de despesas.
 */
final class ExpenseController extends Controller
{
    private function canSeeAll(): bool
    {
        return auth()->can('expenses.view_all');
    }

    public function index(): void
    {
        $filters = [
            'search'         => (string) $this->request->input('search', ''),
            'status'         => (string) $this->request->input('status', ''),
            'category_id'    => $this->request->input('category_id'),
            'department_id'  => $this->request->input('department_id'),
            'supplier_id'    => $this->request->input('supplier_id'),
            'date_from'      => $this->request->input('date_from'),
            'date_to'        => $this->request->input('date_to'),
        ];

        if (!$this->canSeeAll()) {
            $filters['user_id'] = auth()->id();
        }

        $page = max(1, (int) $this->request->input('page', 1));
        $perPage = 15;
        $total = Expense::countQuery($filters);
        $pages = max(1, (int) ceil($total / $perPage));

        $expenses = Expense::query($filters, 'e.expense_date DESC, e.id DESC', $perPage, ($page - 1) * $perPage);
        $totalsByStatus = $this->statusTotals($filters);

        $this->view('expenses/index', [
            'title'       => 'Despesas',
            'pageTitle'   => 'Despesas',
            'pageSubtitle' => $total . ' registo(s) encontrados',
            'pageActions' => can('expenses.create')
                ? '<a href="' . e(url('expenses/create')) . '" class="btn btn--primary"><i class="fa-solid fa-plus"></i> Nova Despesa</a>'
                : '',
            'expenses'    => $expenses,
            'filters'     => $filters,
            'totals'      => $totalsByStatus,
            'categories'  => Category::activeOptions(),
            'departments' => Department::activeOptions(),
            'suppliers'   => Supplier::activeOptions(),
            'page'        => $page,
            'pages'       => $pages,
            'total'       => $total,
            'canSeeAll'   => $this->canSeeAll(),
        ]);
    }

    private function statusTotals(array $filters): array
    {
        unset($filters['status']);
        $result = [];
        foreach (['pendente' => ['submetida', 'pendente'], 'aprovada' => ['aprovada'], 'rejeitada' => ['rejeitada'], 'paga' => ['paga']] as $key => $statuses) {
            $f = $filters;
            $f['status'] = $statuses;
            $result[$key] = Expense::sumQuery($f);
        }
        return $result;
    }

    private function formOptions(): array
    {
        return [
            'categories'    => Category::activeOptions(),
            'subcategories' => Category::activeSubcategories(),
            'departments'   => Department::activeOptions(),
            'costCenters'   => CostCenter::activeOptions(),
            'paymentMethods' => PaymentMethod::activeOptions(),
            'suppliers'     => Supplier::activeOptions(),
            'currencies'    => Currency::allOrdered(),
        ];
    }

    public function create(): void
    {
        $this->view('expenses/form', array_merge($this->formOptions(), [
            'title'       => 'Nova Despesa',
            'pageTitle'   => 'Nova Despesa',
            'pageSubtitle' => 'Registe uma nova despesa',
            'expense'     => null,
            'attachments' => [],
            'defaultCurrency' => (string) config('currency.default', 'AOA'),
        ]));
    }

    public function store(): void
    {
        $input = $this->validateInput();
        $id = ExpenseService::create((int) auth()->id(), $input, $_FILES);

        flash('success', 'Despesa registada com sucesso em rascunho.');
        $this->redirect('expenses/' . $id);
    }

    public function show(string $id): void
    {
        $expense = Expense::findDetailed((int) $id);
        if (!$expense || !$this->canAccess($expense)) {
            abort(404, 'Despesa não encontrada.');
        }

        $attachments = ExpenseAttachment::forExpense((int) $id);
        $approvals = \App\Models\ExpenseApproval::forExpense((int) $id);
        $canDecide = ExpenseService::canDecide($expense, (int) auth()->id(), auth()->can('expenses.approve'));

        $this->view('expenses/show', [
            'title'       => 'Despesa ' . $expense['code'],
            'pageTitle'   => 'Detalhe da Despesa',
            'pageSubtitle' => $expense['code'],
            'expense'     => $expense,
            'attachments' => $attachments,
            'approvals'   => $approvals,
            'canDecide'   => $canDecide,
        ]);
    }

    public function edit(string $id): void
    {
        $expense = Expense::find((int) $id);
        if (!$expense || !$this->canAccess($expense, true)) {
            abort(404, 'Despesa não encontrada.');
        }
        if (!in_array($expense['status'], ['rascunho', 'rejeitada'], true)) {
            flash('error', 'Apenas despesas em rascunho ou rejeitadas podem ser editadas.');
            $this->redirect('expenses/' . $id);
        }

        $this->view('expenses/form', array_merge($this->formOptions(), [
            'title'       => 'Editar Despesa',
            'pageTitle'   => 'Editar Despesa',
            'pageSubtitle' => $expense['code'],
            'expense'     => $expense,
            'attachments' => ExpenseAttachment::forExpense((int) $id),
            'defaultCurrency' => $expense['currency'],
        ]));
    }

    public function update(string $id): void
    {
        $expense = Expense::find((int) $id);
        if (!$expense || !$this->canAccess($expense, true)) {
            abort(404, 'Despesa não encontrada.');
        }

        $input = $this->validateInput();
        ExpenseService::update((int) $id, $input, $_FILES);

        flash('success', 'Despesa actualizada com sucesso.');
        $this->redirect('expenses/' . $id);
    }

    public function submit(string $id): void
    {
        $expense = Expense::find((int) $id);
        if (!$expense || !$this->canAccess($expense, true)) {
            abort(404, 'Despesa não encontrada.');
        }
        try {
            ExpenseService::submit((int) $id);
            flash('success', 'Despesa submetida para aprovação.');
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('expenses/' . $id);
    }

    public function destroy(string $id): void
    {
        $expense = Expense::find((int) $id);
        if (!$expense) {
            abort(404, 'Despesa não encontrada.');
        }
        // Regra de auditoria: despesas pagas não podem ser eliminadas
        if ($expense['status'] === 'paga') {
            flash('error', 'Despesas pagas não podem ser eliminadas. Cancele o registo.');
            $this->redirect('expenses/' . $id);
        }
        AuditService::log('delete', 'expenses', (int) $id, $expense, null);
        Expense::deleteById((int) $id);
        flash('success', 'Despesa eliminada.');
        $this->redirect('expenses');
    }

    public function duplicate(string $id): void
    {
        $expense = Expense::find((int) $id);
        if (!$expense) {
            abort(404, 'Despesa não encontrada.');
        }
        $data = $expense;
        unset($data['id'], $data['code'], $data['created_at'], $data['updated_at'], $data['submitted_at'], $data['approved_at'], $data['paid_at']);
        $data['status'] = 'rascunho';
        $data['user_id'] = auth()->id();

        $newId = ExpenseService::create((int) auth()->id(), $data, []);
        flash('success', 'Despesa duplicada com sucesso.');
        $this->redirect('expenses/' . $newId);
    }

    public function markPaid(string $id): void
    {
        try {
            ExpenseService::markPaid((int) $id);
            flash('success', 'Despesa marcada como paga.');
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('expenses/' . $id);
    }

    public function downloadAttachment(string $id, string $attachment): void
    {
        $row = ExpenseAttachment::first(['id' => (int) $attachment, 'expense_id' => (int) $id]);
        if (!$row || !UploadService::exists($row['stored_name'])) {
            abort(404, 'Anexo não encontrado.');
        }
        $path = UploadService::absolutePath($row['stored_name']);
        header('Content-Type: ' . $row['mime_type']);
        header('Content-Disposition: inline; filename="' . basename($row['original_name']) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public function deleteAttachment(string $id, string $attachment): void
    {
        $row = ExpenseAttachment::first(['id' => (int) $attachment, 'expense_id' => (int) $id]);
        if ($row) {
            $path = UploadService::absolutePath($row['stored_name']);
            if (is_file($path)) {
                @unlink($path);
            }
            ExpenseAttachment::deleteById((int) $attachment);
            AuditService::log('delete_attachment', 'expenses', (int) $id, $row, null);
            flash('success', 'Anexo removido.');
        }
        $this->redirect('expenses/' . $id . '/edit');
    }

    /** @return array<string,mixed> */
    private function validateInput(): array
    {
        $data = [
            'description'       => (string) $this->request->input('description', ''),
            'category_id'       => $this->request->input('category_id'),
            'subcategory_id'    => $this->request->input('subcategory_id'),
            'amount'            => $this->request->input('amount', '0'),
            'currency'          => (string) $this->request->input('currency', config('currency.default', 'AOA')),
            'expense_date'      => (string) $this->request->input('expense_date', date('Y-m-d')),
            'department_id'     => $this->request->input('department_id'),
            'cost_center_id'    => $this->request->input('cost_center_id'),
            'payment_method_id' => $this->request->input('payment_method_id'),
            'supplier_id'       => $this->request->input('supplier_id'),
            'invoice_number'    => (string) $this->request->input('invoice_number', ''),
            'notes'             => (string) $this->request->input('notes', ''),
        ];

        $rules = [
            'description'  => 'required|min:3',
            'amount'       => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'category_id'  => 'required',
            'currency'     => 'required',
        ];
        $labels = [
            'description'  => 'descrição',
            'amount'       => 'valor',
            'expense_date' => 'data da despesa',
            'category_id'  => 'categoria',
            'currency'     => 'moeda',
        ];

        $validator = Validator::make($data, $rules, $labels);
        if ($validator->fails()) {
            Session::set('_old', $data);
            throw new \App\Core\ValidationException($validator->errors(), $data);
        }
        return $data;
    }

    private function canAccess(array $expense, bool $forEdit = false): bool
    {
        if ($this->canSeeAll()) {
            return true;
        }
        if ((int) $expense['user_id'] === (int) auth()->id()) {
            return true;
        }
        if ($forEdit) {
            return false;
        }
        return false;
    }
}

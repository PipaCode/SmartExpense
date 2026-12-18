<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Expense;
use App\Models\ExpenseApproval;
use App\Services\ExpenseService;

/**
 * Fluxo de aprovação de despesas (multinível).
 */
final class ApprovalController extends Controller
{
    public function index(): void
    {
        $onlyMine = $this->request->input('scope', 'mine') !== 'all' || !auth()->can('expenses.view_all');

        $expenses = Expense::query(['status' => 'pendente'], 'e.expense_date ASC, e.id ASC');

        $items = [];
        $myTotal = 0.0;
        $allTotal = 0.0;
        foreach ($expenses as $expense) {
            $pending = ExpenseApproval::currentPending((int) $expense['id']);
            $level = $pending ? (int) $pending['level'] : 0;
            $canDecide = ExpenseService::canDecide($expense, (int) auth()->id(), auth()->can('approvals.decide'));

            $allTotal += (float) $expense['amount_aoa'];
            if ($canDecide) {
                $myTotal += (float) $expense['amount_aoa'];
            }

            if ($onlyMine && !$canDecide) {
                continue;
            }

            $items[] = [
                'expense'    => $expense,
                'level'      => $level,
                'can_decide' => $canDecide,
            ];
        }

        $this->view('approvals/index', [
            'title'        => 'Aprovações',
            'pageTitle'    => 'Aprovações',
            'pageSubtitle' => count($items) . ' despesa(s) aguardando decisão',
            'items'        => $items,
            'onlyMine'     => $onlyMine,
            'myTotal'      => $myTotal,
            'allTotal'     => $allTotal,
            'pendingCount' => count($expenses),
        ]);
    }

    public function approve(string $id): void
    {
        $expense = Expense::find((int) $id);
        if (!$expense) {
            abort(404, 'Despesa não encontrada.');
        }

        try {
            ExpenseService::approve((int) $id, (int) auth()->id());
            flash('success', 'Despesa aprovada com sucesso.');
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }

        $this->redirect($this->returnTo((int) $id));
    }

    public function reject(string $id): void
    {
        $expense = Expense::find((int) $id);
        if (!$expense) {
            abort(404, 'Despesa não encontrada.');
        }

        $reason = trim((string) $this->request->input('reason', ''));
        if ($reason === '') {
            flash('error', 'É obrigatório indicar o motivo da rejeição.');
            $this->redirect($this->returnTo((int) $id));
        }

        try {
            ExpenseService::reject((int) $id, (int) auth()->id(), $reason);
            flash('success', 'Despesa rejeitada.');
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }

        $this->redirect($this->returnTo((int) $id));
    }

    /** Determina o destino após decisão: detalhe da despesa ou lista de aprovações. */
    private function returnTo(int $expenseId): string
    {
        return $this->request->input('return_to') === 'expense'
            ? 'expenses/' . $expenseId
            : 'approvals';
    }
}

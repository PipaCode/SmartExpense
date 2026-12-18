<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\CostCenter;
use App\Models\Department;
use App\Models\User;
use App\Services\AuditService;

/**
 * Gestão de centros de custo.
 */
final class CostCenterController extends Controller
{
    public function index(): void
    {
        $costCenters = CostCenter::allWithRelations();

        $this->view('cost-centers/index', [
            'title'        => 'Centros de Custo',
            'pageTitle'    => 'Centros de Custo',
            'pageSubtitle' => count($costCenters) . ' centro(s) de custo',
            'costCenters'  => $costCenters,
            'departments'  => Department::activeOptions(),
            'managers'     => User::activeOptions(),
            'spending'     => $this->spending(),
        ]);
    }

    /** @return array<int,float> total gasto (aprovado/pago) por centro de custo */
    private function spending(): array
    {
        $rows = Database::select(
            'SELECT cost_center_id, COALESCE(SUM(amount_aoa), 0) AS total
             FROM expenses
             WHERE status IN ("aprovada","paga") AND cost_center_id IS NOT NULL
             GROUP BY cost_center_id'
        );
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['cost_center_id']] = (float) $row['total'];
        }
        return $map;
    }

    public function store(): void
    {
        $data = $this->validateInput();
        if (CostCenter::codeExists($data['code'])) {
            throw new \App\Core\ValidationException(['code' => 'Já existe um centro de custo com este código.'], $data);
        }

        $id = CostCenter::create([
            'name'          => $data['name'],
            'code'          => $data['code'],
            'department_id' => $data['department_id'] ?: null,
            'manager_id'    => $data['manager_id'] ?: null,
            'budget_limit'  => $data['budget_limit'] ?: 0,
            'status'        => $data['status'],
        ]);

        AuditService::log('create', 'cost_centers', $id, null, ['name' => $data['name'], 'code' => $data['code']]);
        flash('success', 'Centro de custo criado com sucesso.');
        $this->redirect('cost-centers');
    }

    public function update(string $id): void
    {
        $centerId = (int) $id;
        $center = CostCenter::find($centerId);
        if (!$center) {
            abort(404, 'Centro de custo não encontrado.');
        }

        $data = $this->validateInput();
        if (CostCenter::codeExists($data['code'], $centerId)) {
            throw new \App\Core\ValidationException(['code' => 'Já existe um centro de custo com este código.'], $data);
        }

        CostCenter::updateById($centerId, [
            'name'          => $data['name'],
            'code'          => $data['code'],
            'department_id' => $data['department_id'] ?: null,
            'manager_id'    => $data['manager_id'] ?: null,
            'budget_limit'  => $data['budget_limit'] ?: 0,
            'status'        => $data['status'],
        ]);

        AuditService::log('update', 'cost_centers', $centerId, ['name' => $center['name']], ['name' => $data['name']]);
        flash('success', 'Centro de custo actualizado com sucesso.');
        $this->redirect('cost-centers');
    }

    public function destroy(string $id): void
    {
        $centerId = (int) $id;
        $center = CostCenter::find($centerId);
        if (!$center) {
            abort(404, 'Centro de custo não encontrado.');
        }

        $expenses = (int) Database::scalar('SELECT COUNT(*) FROM expenses WHERE cost_center_id = ?', [$centerId]);
        if ($expenses > 0) {
            flash('error', 'Este centro de custo possui despesas associadas. Desactive-o em vez de eliminar.');
            $this->redirect('cost-centers');
        }

        AuditService::log('delete', 'cost_centers', $centerId, ['name' => $center['name']], null);
        CostCenter::deleteById($centerId);
        flash('success', 'Centro de custo eliminado.');
        $this->redirect('cost-centers');
    }

    /** @return array<string,string> */
    private function validateInput(): array
    {
        $data = [
            'name'          => (string) $this->request->input('name', ''),
            'code'          => strtoupper((string) $this->request->input('code', '')),
            'department_id' => (string) $this->request->input('department_id', ''),
            'manager_id'    => (string) $this->request->input('manager_id', ''),
            'budget_limit'  => (string) $this->request->input('budget_limit', '0'),
            'status'        => (string) $this->request->input('status', 'active'),
        ];

        return $this->validate($data, [
            'name'         => 'required|min:2|max:120',
            'code'         => 'required|min:2|max:30',
            'budget_limit' => 'numeric|min:0',
            'status'       => 'required|in:active,inactive',
        ], [
            'name'         => 'nome',
            'code'         => 'código',
            'budget_limit' => 'limite orçamental',
            'status'       => 'estado',
        ]);
    }
}

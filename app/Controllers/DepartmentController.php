<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Department;
use App\Models\User;
use App\Services\AuditService;

/**
 * Gestão de departamentos.
 */
final class DepartmentController extends Controller
{
    public function index(): void
    {
        $departments = Department::allWithManager();

        $this->view('departments/index', [
            'title'        => 'Departamentos',
            'pageTitle'    => 'Departamentos',
            'pageSubtitle' => count($departments) . ' departamento(s)',
            'departments'  => $departments,
            'managers'     => User::activeOptions(),
            'parents'      => Department::parentOptions(),
        ]);
    }

    public function store(): void
    {
        $data = $this->validateInput();
        if (Department::codeExists($data['code'])) {
            throw new \App\Core\ValidationException(['code' => 'Já existe um departamento com este código.'], $data);
        }

        $id = Department::create([
            'name'        => $data['name'],
            'code'        => $data['code'],
            'parent_id'   => $data['parent_id'] ?: null,
            'manager_id'  => $data['manager_id'] ?: null,
            'description' => $data['description'] ?: null,
            'status'      => $data['status'],
        ]);

        AuditService::log('create', 'departments', $id, null, ['name' => $data['name'], 'code' => $data['code']]);
        flash('success', 'Departamento criado com sucesso.');
        $this->redirect('departments');
    }

    public function update(string $id): void
    {
        $departmentId = (int) $id;
        $department = Department::find($departmentId);
        if (!$department) {
            abort(404, 'Departamento não encontrado.');
        }

        $data = $this->validateInput();
        if (Department::codeExists($data['code'], $departmentId)) {
            throw new \App\Core\ValidationException(['code' => 'Já existe um departamento com este código.'], $data);
        }
        if ((int) $data['parent_id'] === $departmentId) {
            throw new \App\Core\ValidationException(['parent_id' => 'Um departamento não pode ser o próprio ascendente.'], $data);
        }

        Department::updateById($departmentId, [
            'name'        => $data['name'],
            'code'        => $data['code'],
            'parent_id'   => $data['parent_id'] ?: null,
            'manager_id'  => $data['manager_id'] ?: null,
            'description' => $data['description'] ?: null,
            'status'      => $data['status'],
        ]);

        AuditService::log('update', 'departments', $departmentId, ['name' => $department['name']], ['name' => $data['name']]);
        flash('success', 'Departamento actualizado com sucesso.');
        $this->redirect('departments');
    }

    public function destroy(string $id): void
    {
        $departmentId = (int) $id;
        $department = Department::find($departmentId);
        if (!$department) {
            abort(404, 'Departamento não encontrado.');
        }

        $expenses = (int) Database::scalar('SELECT COUNT(*) FROM expenses WHERE department_id = ?', [$departmentId]);
        $users = (int) Database::scalar('SELECT COUNT(*) FROM users WHERE department_id = ?', [$departmentId]);
        if ($expenses > 0 || $users > 0) {
            flash('error', 'Este departamento possui utilizadores ou despesas associadas. Desactive-o em vez de eliminar.');
            $this->redirect('departments');
        }

        AuditService::log('delete', 'departments', $departmentId, ['name' => $department['name']], null);
        Department::deleteById($departmentId);
        flash('success', 'Departamento eliminado.');
        $this->redirect('departments');
    }

    /** @return array<string,string> */
    private function validateInput(): array
    {
        $data = [
            'name'        => (string) $this->request->input('name', ''),
            'code'        => strtoupper((string) $this->request->input('code', '')),
            'parent_id'   => (string) $this->request->input('parent_id', ''),
            'manager_id'  => (string) $this->request->input('manager_id', ''),
            'description' => (string) $this->request->input('description', ''),
            'status'      => (string) $this->request->input('status', 'active'),
        ];

        return $this->validate($data, [
            'name'   => 'required|min:2|max:120',
            'code'   => 'required|min:2|max:30',
            'status' => 'required|in:active,inactive',
        ], [
            'name'   => 'nome',
            'code'   => 'código',
            'status' => 'estado',
        ]);
    }
}

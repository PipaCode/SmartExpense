<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Supplier;
use App\Services\AuditService;

/**
 * Gestão de fornecedores.
 */
final class SupplierController extends Controller
{
    public function index(): void
    {
        $filters = [
            'search' => (string) $this->request->input('search', ''),
            'status' => (string) $this->request->input('status', ''),
        ];

        $suppliers = Supplier::allWithSpending($filters['search'], $filters['status'] !== '' ? $filters['status'] : null);

        $this->view('suppliers/index', [
            'title'        => 'Fornecedores',
            'pageTitle'    => 'Fornecedores',
            'pageSubtitle' => count($suppliers) . ' fornecedor(es)',
            'pageActions'  => can('suppliers.manage')
                ? '<a href="' . e(url('suppliers/create')) . '" class="btn btn--primary"><i class="fa-solid fa-plus"></i> Novo Fornecedor</a>'
                : '',
            'suppliers'    => $suppliers,
            'filters'      => $filters,
        ]);
    }

    public function create(): void
    {
        $this->view('suppliers/form', [
            'title'        => 'Novo Fornecedor',
            'pageTitle'    => 'Novo Fornecedor',
            'pageSubtitle' => 'Registe um novo fornecedor',
            'supplier'     => null,
        ]);
    }

    public function store(): void
    {
        $data = $this->validateInput();
        if ($data['nif'] !== '' && Supplier::nifExists($data['nif'])) {
            throw new \App\Core\ValidationException(['nif' => 'Já existe um fornecedor com este NIF.'], $data);
        }

        $id = Supplier::create($this->persistable($data));
        AuditService::log('create', 'suppliers', $id, null, ['name' => $data['name']]);
        flash('success', 'Fornecedor criado com sucesso.');
        $this->redirect('suppliers/' . $id);
    }

    public function show(string $id): void
    {
        $supplier = Supplier::find((int) $id);
        if (!$supplier) {
            abort(404, 'Fornecedor não encontrado.');
        }

        $this->view('suppliers/show', [
            'title'        => $supplier['name'],
            'pageTitle'    => $supplier['name'],
            'pageSubtitle' => 'Detalhe do fornecedor',
            'pageActions'  => can('suppliers.manage')
                ? '<a href="' . e(url('suppliers/' . $id . '/edit')) . '" class="btn btn--ghost"><i class="fa-solid fa-pen"></i> Editar</a>'
                : '',
            'supplier'     => $supplier,
            'totals'       => Supplier::totals((int) $id),
            'expenses'     => Supplier::expensesOf((int) $id),
        ]);
    }

    public function edit(string $id): void
    {
        $supplier = Supplier::find((int) $id);
        if (!$supplier) {
            abort(404, 'Fornecedor não encontrado.');
        }

        $this->view('suppliers/form', [
            'title'        => 'Editar Fornecedor',
            'pageTitle'    => 'Editar Fornecedor',
            'pageSubtitle' => $supplier['name'],
            'supplier'     => $supplier,
        ]);
    }

    public function update(string $id): void
    {
        $supplierId = (int) $id;
        $supplier = Supplier::find($supplierId);
        if (!$supplier) {
            abort(404, 'Fornecedor não encontrado.');
        }

        $data = $this->validateInput();
        if ($data['nif'] !== '' && Supplier::nifExists($data['nif'], $supplierId)) {
            throw new \App\Core\ValidationException(['nif' => 'Já existe um fornecedor com este NIF.'], $data);
        }

        Supplier::updateById($supplierId, $this->persistable($data));
        AuditService::log('update', 'suppliers', $supplierId, ['name' => $supplier['name']], ['name' => $data['name']]);
        flash('success', 'Fornecedor actualizado com sucesso.');
        $this->redirect('suppliers/' . $supplierId);
    }

    public function destroy(string $id): void
    {
        $supplierId = (int) $id;
        $supplier = Supplier::find($supplierId);
        if (!$supplier) {
            abort(404, 'Fornecedor não encontrado.');
        }

        $expenses = (int) Database::scalar('SELECT COUNT(*) FROM expenses WHERE supplier_id = ?', [$supplierId]);
        if ($expenses > 0) {
            flash('error', 'Este fornecedor possui despesas associadas. Desactive-o em vez de eliminar.');
            $this->redirect('suppliers/' . $supplierId);
        }

        AuditService::log('delete', 'suppliers', $supplierId, ['name' => $supplier['name']], null);
        Supplier::deleteById($supplierId);
        flash('success', 'Fornecedor eliminado.');
        $this->redirect('suppliers');
    }

    /** @return array<string,string> */
    private function validateInput(): array
    {
        $data = [
            'name'         => (string) $this->request->input('name', ''),
            'nif'          => (string) $this->request->input('nif', ''),
            'contact_name' => (string) $this->request->input('contact_name', ''),
            'phone'        => (string) $this->request->input('phone', ''),
            'email'        => (string) $this->request->input('email', ''),
            'address'      => (string) $this->request->input('address', ''),
            'service_type' => (string) $this->request->input('service_type', ''),
            'status'       => (string) $this->request->input('status', 'active'),
        ];

        return $this->validate($data, [
            'name'   => 'required|min:2|max:160',
            'email'  => 'email',
            'status' => 'required|in:active,inactive',
        ], [
            'name'   => 'nome',
            'email'  => 'email',
            'status' => 'estado',
        ]);
    }

    /** @param array<string,string> $data @return array<string,mixed> */
    private function persistable(array $data): array
    {
        return [
            'name'         => $data['name'],
            'nif'          => $data['nif'] ?: null,
            'contact_name' => $data['contact_name'] ?: null,
            'phone'        => $data['phone'] ?: null,
            'email'        => $data['email'] ?: null,
            'address'      => $data['address'] ?: null,
            'service_type' => $data['service_type'] ?: null,
            'status'       => $data['status'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditService;

/**
 * Perfis (roles) e matriz de permissões (RBAC).
 */
final class RoleController extends Controller
{
    public function index(): void
    {
        $roles = Role::allWithCounts();

        $this->view('roles/index', [
            'title'        => 'Perfis e Permissões',
            'pageTitle'    => 'Perfis e Permissões',
            'pageSubtitle' => count($roles) . ' perfil(is) configurado(s)',
            'roles'        => $roles,
        ]);
    }

    public function edit(string $id): void
    {
        $role = Role::find((int) $id);
        if (!$role) {
            abort(404, 'Perfil não encontrado.');
        }

        $this->view('roles/edit', [
            'title'        => 'Editar perfil',
            'pageTitle'    => 'Perfil: ' . $role['name'],
            'pageSubtitle' => 'Selecione as permissões associadas a este perfil',
            'role'         => $role,
            'permissionGroups' => Permission::groupedByModule(),
            'moduleLabels' => Permission::labels(),
            'selected'     => Role::permissionIds((int) $id),
            'isSuperAdmin' => $role['slug'] === 'super_admin',
        ]);
    }

    public function update(string $id): void
    {
        $roleId = (int) $id;
        $role = Role::find($roleId);
        if (!$role) {
            abort(404, 'Perfil não encontrado.');
        }

        if ($role['slug'] === 'super_admin') {
            flash('error', 'O perfil Super Administrador possui sempre acesso total e não pode ser alterado.');
            $this->redirect('roles/' . $roleId . '/edit');
        }

        $permissions = $this->request->input('permissions', []);
        $permissionIds = is_array($permissions) ? array_map('intval', $permissions) : [];

        $old = Role::permissionIds($roleId);
        Role::syncPermissions($roleId, $permissionIds);

        AuditService::log('update_permissions', 'roles', $roleId, ['permissions' => $old], ['permissions' => $permissionIds]);
        flash('success', 'Permissões do perfil actualizadas com sucesso.');
        $this->redirect('roles');
    }
}

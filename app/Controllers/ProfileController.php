<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Models\Department;
use App\Models\User;
use App\Services\AuditService;

/**
 * Perfil do utilizador autenticado.
 */
final class ProfileController extends Controller
{
    public function index(): void
    {
        $user = auth()->user();
        if (!$user) {
            $this->redirect('login');
        }

        $userId = (int) $user['id'];
        $department = $user['department_id'] ? Department::find((int) $user['department_id']) : null;
        $roles = User::rolesOf($userId);
        $permissions = array_column(Database::select(
            'SELECT DISTINCT p.name FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = ? ORDER BY p.name',
            [$userId]
        ), 'name');
        $activity = Database::select(
            'SELECT * FROM audit_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 10',
            [$userId]
        );

        $this->view('profile/index', [
            'title'        => 'O meu perfil',
            'pageTitle'    => 'O meu perfil',
            'pageSubtitle' => 'Dados pessoais e segurança da conta',
            'user'         => $user,
            'department'   => $department,
            'roles'        => $roles,
            'permissions'  => $permissions,
            'activity'     => $activity,
        ]);
    }

    public function update(): void
    {
        $user = auth()->user();
        if (!$user) {
            $this->redirect('login');
        }
        $userId = (int) $user['id'];

        $data = [
            'name'  => (string) $this->request->input('name', ''),
            'email' => (string) $this->request->input('email', ''),
            'phone' => (string) $this->request->input('phone', ''),
        ];

        $validator = \App\Core\Validator::make(
            ['name' => $data['name'], 'email' => $data['email']],
            ['name' => 'required|min:3', 'email' => 'required|email'],
            ['name' => 'nome', 'email' => 'email']
        );

        if (User::emailExists($data['email'], $userId)) {
            Session::set('_errors', ['email' => 'Este email já está associado a outra conta.']);
            back('profile');
        }

        if ($validator->fails()) {
            Session::set('_errors', $validator->errors());
            back('profile');
        }

        User::updateById($userId, [
            'name'  => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?: null,
        ]);

        AuditService::log('update_profile', 'users', $userId, ['name' => $user['name'], 'email' => $user['email']], $data);
        flash('success', 'Perfil actualizado com sucesso.');
        $this->redirect('profile');
    }
}

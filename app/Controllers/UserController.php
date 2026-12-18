<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;

/**
 * Gestão de utilizadores, atribuição de perfis e estado de conta.
 */
final class UserController extends Controller
{
    public function index(): void
    {
        $filters = [
            'search'        => (string) $this->request->input('search', ''),
            'department_id' => $this->request->input('department_id'),
            'status'        => (string) $this->request->input('status', ''),
        ];

        $users = User::allWithDetails(
            $filters['search'],
            $filters['department_id'] ? (int) $filters['department_id'] : null,
            $filters['status'] !== '' ? $filters['status'] : null
        );

        $this->view('users/index', [
            'title'        => 'Utilizadores',
            'pageTitle'    => 'Utilizadores',
            'pageSubtitle' => count($users) . ' utilizador(es)',
            'pageActions'  => can('users.create')
                ? '<a href="' . e(url('users/create')) . '" class="btn btn--primary"><i class="fa-solid fa-user-plus"></i> Novo Utilizador</a>'
                : '',
            'users'        => $users,
            'filters'      => $filters,
            'departments'  => Department::activeOptions(),
            'stats'        => $this->stats(),
        ]);
    }

    /** @return array<string,int> */
    private function stats(): array
    {
        return [
            'total'      => User::count(),
            'active'     => User::count(['status' => 'active']),
            'inactive'   => User::count(['status' => 'inactive']),
            'suspended'  => User::count(['status' => 'suspended']),
        ];
    }

    public function create(): void
    {
        $this->view('users/form', [
            'title'       => 'Novo Utilizador',
            'pageTitle'   => 'Novo Utilizador',
            'pageSubtitle' => 'Registe um novo utilizador e atribua perfis',
            'user'        => null,
            'roles'       => Role::all('level DESC'),
            'selectedRoles' => [],
            'departments' => Department::activeOptions(),
        ]);
    }

    public function store(): void
    {
        $data = $this->normalizeInput();
        $this->validateUnique($data);
        $this->validate($data, $this->rules(true), $this->labels());

        $roleIds = $this->roleIds();

        $userId = Database::transaction(function () use ($data, $roleIds) {
            $id = User::create([
                'name'                 => $data['name'],
                'username'             => $data['username'],
                'email'                => $data['email'],
                'password_hash'        => password_hash($data['password'], PASSWORD_DEFAULT),
                'phone'                => $data['phone'] ?: null,
                'department_id'        => $data['department_id'] ?: null,
                'status'               => $data['status'],
                'must_change_password' => 1,
            ]);
            User::syncRoles($id, $roleIds);
            return $id;
        });

        AuditService::log('create', 'users', $userId, null, ['name' => $data['name'], 'email' => $data['email']]);
        flash('success', 'Utilizador criado com sucesso. Deverá alterar a palavra-passe no primeiro acesso.');
        $this->redirect('users/' . $userId);
    }

    public function show(string $id): void
    {
        $user = User::find((int) $id);
        if (!$user) {
            abort(404, 'Utilizador não encontrado.');
        }

        $roles = User::rolesOf((int) $id);
        $department = $user['department_id'] ? Department::find((int) $user['department_id']) : null;
        $activity = Database::select(
            'SELECT * FROM audit_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 12',
            [(int) $id]
        );
        $permissions = array_column(Database::select(
            'SELECT DISTINCT p.name, p.module FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = ? ORDER BY p.module, p.name',
            [(int) $id]
        ), 'name');

        $this->view('users/show', [
            'title'        => 'Utilizador',
            'pageTitle'    => $user['name'],
            'pageSubtitle' => '@' . $user['username'],
            'pageActions'  => can('users.edit')
                ? '<a href="' . e(url('users/' . $id . '/edit')) . '" class="btn btn--ghost"><i class="fa-solid fa-pen"></i> Editar</a>'
                : '',
            'user'         => $user,
            'roles'        => $roles,
            'department'   => $department,
            'activity'     => $activity,
            'permissions'  => $permissions,
        ]);
    }

    public function edit(string $id): void
    {
        $user = User::find((int) $id);
        if (!$user) {
            abort(404, 'Utilizador não encontrado.');
        }

        $this->view('users/form', [
            'title'        => 'Editar Utilizador',
            'pageTitle'    => 'Editar Utilizador',
            'pageSubtitle' => $user['name'],
            'user'         => $user,
            'roles'        => Role::all('level DESC'),
            'selectedRoles' => User::roleIdsOf((int) $id),
            'departments'  => Department::activeOptions(),
        ]);
    }

    public function update(string $id): void
    {
        $userId = (int) $id;
        $user = User::find($userId);
        if (!$user) {
            abort(404, 'Utilizador não encontrado.');
        }

        $data = $this->normalizeInput();
        $this->validateUnique($data, $userId);
        $this->validate($data, $this->rules(false), $this->labels());

        $roleIds = $this->roleIds();
        $isSelf = $userId === (int) auth()->id();

        Database::transaction(function () use ($userId, $user, $data, $roleIds, $isSelf) {
            $update = [
                'name'          => $data['name'],
                'username'      => $data['username'],
                'email'         => $data['email'],
                'phone'         => $data['phone'] ?: null,
                'department_id' => $data['department_id'] ?: null,
                'status'        => $isSelf ? $user['status'] : $data['status'],
            ];
            if ($data['password'] !== '') {
                $update['password_hash']        = password_hash($data['password'], PASSWORD_DEFAULT);
                $update['must_change_password'] = 1;
                $update['failed_attempts']      = 0;
                $update['locked_until']         = null;
            }
            User::updateById($userId, $update);

            // O super administrador não pode remover os próprios perfis
            if (!$isSelf) {
                User::syncRoles($userId, $roleIds);
            }
        });

        AuditService::log('update', 'users', $userId, ['name' => $user['name'], 'email' => $user['email']], [
            'name' => $data['name'], 'email' => $data['email'], 'status' => $data['status'],
        ]);
        flash('success', 'Utilizador actualizado com sucesso.');
        $this->redirect('users/' . $userId);
    }

    public function toggleStatus(string $id): void
    {
        $userId = (int) $id;
        $user = User::find($userId);
        if (!$user) {
            abort(404, 'Utilizador não encontrado.');
        }
        if ($userId === (int) auth()->id()) {
            flash('error', 'Não é possível alterar o estado da sua própria conta.');
            $this->redirect('users/' . $userId);
        }

        $newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
        User::updateById($userId, ['status' => $newStatus]);
        AuditService::log('toggle_status', 'users', $userId, ['status' => $user['status']], ['status' => $newStatus]);

        flash('success', $newStatus === 'active' ? 'Utilizador activado.' : 'Utilizador desactivado.');
        $this->redirect('users/' . $userId);
    }

    public function destroy(string $id): void
    {
        $userId = (int) $id;
        $user = User::find($userId);
        if (!$user) {
            abort(404, 'Utilizador não encontrado.');
        }
        if ($userId === (int) auth()->id()) {
            flash('error', 'Não é possível eliminar a sua própria conta.');
            $this->redirect('users/' . $userId);
        }
        if ($this->isLastSuperAdmin($userId)) {
            flash('error', 'Não é possível eliminar o último Super Administrador do sistema.');
            $this->redirect('users/' . $userId);
        }

        // Despesas registadas impedem a eliminação (integridade referencial / auditoria)
        $expenses = (int) Database::scalar('SELECT COUNT(*) FROM expenses WHERE user_id = ?', [$userId]);
        if ($expenses > 0) {
            flash('error', 'Este utilizador possui despesas registadas. Desactive a conta em vez de eliminar.');
            $this->redirect('users/' . $userId);
        }

        AuditService::log('delete', 'users', $userId, ['name' => $user['name'], 'email' => $user['email']], null);
        User::deleteById($userId);
        flash('success', 'Utilizador eliminado.');
        $this->redirect('users');
    }

    private function isLastSuperAdmin(int $userId): bool
    {
        $isSuper = (int) Database::scalar(
            'SELECT COUNT(*) FROM user_roles ur
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE ur.user_id = ? AND r.slug = ?',
            [$userId, 'super_admin']
        ) > 0;
        if (!$isSuper) {
            return false;
        }
        $remaining = (int) Database::scalar(
            'SELECT COUNT(DISTINCT ur.user_id) FROM user_roles ur
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE r.slug = ? AND ur.user_id != ?',
            ['super_admin', $userId]
        );
        return $remaining === 0;
    }

    /** @return array<string,mixed> */
    private function normalizeInput(): array
    {
        return [
            'name'          => (string) $this->request->input('name', ''),
            'username'      => (string) $this->request->input('username', ''),
            'email'         => (string) $this->request->input('email', ''),
            'password'      => (string) $this->request->input('password', ''),
            'password_confirmation' => (string) $this->request->input('password_confirmation', ''),
            'phone'         => (string) $this->request->input('phone', ''),
            'department_id' => (string) $this->request->input('department_id', ''),
            'status'        => (string) $this->request->input('status', 'active'),
        ];
    }

    /** @param array<string,mixed> $data */
    private function validateUnique(array $data, ?int $exceptId = null): void
    {
        $errors = [];
        if (User::emailExists($data['email'], $exceptId)) {
            $errors['email'] = 'Este email já está registado.';
        }
        if (User::usernameExists($data['username'], $exceptId)) {
            $errors['username'] = 'Este nome de utilizador já está em uso.';
        }
        if ($errors !== []) {
            throw new \App\Core\ValidationException($errors, $data);
        }
    }

    /** @return array<int,int> */
    private function roleIds(): array
    {
        $roles = $this->request->input('roles', []);
        return is_array($roles) ? array_map('intval', $roles) : [];
    }

    /** @return array<string,string> */
    private function rules(bool $creating): array
    {
        $rules = [
            'name'     => 'required|min:3',
            'username' => 'required|min:3|max:60',
            'email'    => 'required|email',
            'status'   => 'required|in:active,inactive,suspended',
        ];
        if ($creating) {
            $rules['password'] = 'required|password|confirmed';
        } else {
            // validado apenas quando preenchida (opcional)
            $rules['password'] = 'password|confirmed';
        }
        return $rules;
    }

    /** @return array<string,string> */
    private function labels(): array
    {
        return [
            'name'     => 'nome',
            'username' => 'nome de utilizador',
            'email'    => 'email',
            'password' => 'palavra-passe',
            'status'   => 'estado',
        ];
    }
}

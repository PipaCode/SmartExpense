<?php

declare(strict_types=1);

/**
 * Definição das rotas web do SmartExpense.
 * @var App\Core\Router $router
 */

use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\UserController;
use App\Controllers\RoleController;
use App\Controllers\DepartmentController;
use App\Controllers\CostCenterController;
use App\Controllers\CategoryController;
use App\Controllers\SupplierController;
use App\Controllers\ExpenseController;
use App\Controllers\ApprovalController;
use App\Controllers\BudgetController;
use App\Controllers\IncomeController;
use App\Controllers\ReportController;
use App\Controllers\NotificationController;
use App\Controllers\AuditController;
use App\Controllers\SettingController;
use App\Controllers\ProfileController;

$auth = AuthMiddleware::class;
$guest = GuestMiddleware::class;
$csrf = CsrfMiddleware::class;

/** @var class-string $permission */
$permission = PermissionMiddleware::class;
$can = static fn (string $slug): array => [$permission, $slug];

// ---- Autenticação ----
$router->get('/', [AuthController::class, 'root']);
$router->get('/login', [AuthController::class, 'showLogin'], [$guest]);
$router->post('/login', [AuthController::class, 'login'], [$guest, $csrf]);
$router->post('/logout', [AuthController::class, 'logout'], [$auth, $csrf]);
$router->get('/forgot-password', [AuthController::class, 'showForgot'], [$guest]);
$router->post('/forgot-password', [AuthController::class, 'sendReset'], [$guest, $csrf]);
$router->get('/reset-password/{token}', [AuthController::class, 'showReset'], [$guest]);
$router->post('/reset-password', [AuthController::class, 'resetPassword'], [$guest, $csrf]);

// ---- Alteração de palavra-passe / perfil ----
$router->get('/change-password', [AuthController::class, 'showChange'], [$auth]);
$router->post('/change-password', [AuthController::class, 'changePassword'], [$auth, $csrf]);
$router->get('/profile', [ProfileController::class, 'index'], [$auth]);
$router->post('/profile', [ProfileController::class, 'update'], [$auth, $csrf]);

// ---- Dashboard ----
$router->get('/dashboard', [DashboardController::class, 'index'], [$auth, $can('dashboard.view')]);

// ---- Utilizadores ----
$router->get('/users', [UserController::class, 'index'], [$auth, $can('users.view')]);
$router->get('/users/create', [UserController::class, 'create'], [$auth, $can('users.create')]);
$router->post('/users', [UserController::class, 'store'], [$auth, $csrf, $can('users.create')]);
$router->get('/users/{id}', [UserController::class, 'show'], [$auth, $can('users.view')]);
$router->get('/users/{id}/edit', [UserController::class, 'edit'], [$auth, $can('users.edit')]);
$router->post('/users/{id}', [UserController::class, 'update'], [$auth, $csrf, $can('users.edit')]);
$router->post('/users/{id}/delete', [UserController::class, 'destroy'], [$auth, $csrf, $can('users.delete')]);
$router->post('/users/{id}/toggle', [UserController::class, 'toggleStatus'], [$auth, $csrf, $can('users.edit')]);

// ---- Perfis e permissões ----
$router->get('/roles', [RoleController::class, 'index'], [$auth, $can('roles.view')]);
$router->get('/roles/{id}/edit', [RoleController::class, 'edit'], [$auth, $can('roles.manage')]);
$router->post('/roles/{id}', [RoleController::class, 'update'], [$auth, $csrf, $can('roles.manage')]);

// ---- Departamentos ----
$router->get('/departments', [DepartmentController::class, 'index'], [$auth, $can('departments.view')]);
$router->post('/departments', [DepartmentController::class, 'store'], [$auth, $csrf, $can('departments.manage')]);
$router->post('/departments/{id}', [DepartmentController::class, 'update'], [$auth, $csrf, $can('departments.manage')]);
$router->post('/departments/{id}/delete', [DepartmentController::class, 'destroy'], [$auth, $csrf, $can('departments.manage')]);

// ---- Centros de custo ----
$router->get('/cost-centers', [CostCenterController::class, 'index'], [$auth, $can('departments.view')]);
$router->post('/cost-centers', [CostCenterController::class, 'store'], [$auth, $csrf, $can('cost_centers.manage')]);
$router->post('/cost-centers/{id}', [CostCenterController::class, 'update'], [$auth, $csrf, $can('cost_centers.manage')]);
$router->post('/cost-centers/{id}/delete', [CostCenterController::class, 'destroy'], [$auth, $csrf, $can('cost_centers.manage')]);

// ---- Categorias ----
$router->get('/categories', [CategoryController::class, 'index'], [$auth, $can('categories.view')]);
$router->post('/categories', [CategoryController::class, 'store'], [$auth, $csrf, $can('categories.manage')]);
$router->post('/categories/{id}', [CategoryController::class, 'update'], [$auth, $csrf, $can('categories.manage')]);
$router->post('/categories/{id}/delete', [CategoryController::class, 'destroy'], [$auth, $csrf, $can('categories.manage')]);
$router->post('/categories/{id}/subcategories', [CategoryController::class, 'storeSubcategory'], [$auth, $csrf, $can('categories.manage')]);
$router->post('/subcategories/{id}/delete', [CategoryController::class, 'destroySubcategory'], [$auth, $csrf, $can('categories.manage')]);

// ---- Fornecedores ----
$router->get('/suppliers', [SupplierController::class, 'index'], [$auth, $can('suppliers.view')]);
$router->get('/suppliers/create', [SupplierController::class, 'create'], [$auth, $can('suppliers.manage')]);
$router->post('/suppliers', [SupplierController::class, 'store'], [$auth, $csrf, $can('suppliers.manage')]);
$router->get('/suppliers/{id}', [SupplierController::class, 'show'], [$auth, $can('suppliers.view')]);
$router->get('/suppliers/{id}/edit', [SupplierController::class, 'edit'], [$auth, $can('suppliers.manage')]);
$router->post('/suppliers/{id}', [SupplierController::class, 'update'], [$auth, $csrf, $can('suppliers.manage')]);
$router->post('/suppliers/{id}/delete', [SupplierController::class, 'destroy'], [$auth, $csrf, $can('suppliers.manage')]);

// ---- Despesas ----
$router->get('/expenses', [ExpenseController::class, 'index'], [$auth, $can('expenses.view')]);
$router->get('/expenses/create', [ExpenseController::class, 'create'], [$auth, $can('expenses.create')]);
$router->post('/expenses', [ExpenseController::class, 'store'], [$auth, $csrf, $can('expenses.create')]);
$router->get('/expenses/{id}', [ExpenseController::class, 'show'], [$auth, $can('expenses.view')]);
$router->get('/expenses/{id}/edit', [ExpenseController::class, 'edit'], [$auth, $can('expenses.edit')]);
$router->post('/expenses/{id}', [ExpenseController::class, 'update'], [$auth, $csrf, $can('expenses.edit')]);
$router->post('/expenses/{id}/submit', [ExpenseController::class, 'submit'], [$auth, $csrf, $can('expenses.edit')]);
$router->post('/expenses/{id}/delete', [ExpenseController::class, 'destroy'], [$auth, $csrf, $can('expenses.delete')]);
$router->post('/expenses/{id}/duplicate', [ExpenseController::class, 'duplicate'], [$auth, $csrf, $can('expenses.create')]);
$router->post('/expenses/{id}/pay', [ExpenseController::class, 'markPaid'], [$auth, $csrf, $can('expenses.approve')]);
$router->get('/expenses/{id}/attachment/{attachment}', [ExpenseController::class, 'downloadAttachment'], [$auth, $can('expenses.view')]);
$router->post('/expenses/{id}/attachment/{attachment}/delete', [ExpenseController::class, 'deleteAttachment'], [$auth, $csrf, $can('expenses.edit')]);

// ---- Aprovações ----
$router->get('/approvals', [ApprovalController::class, 'index'], [$auth, $can('approvals.view')]);
$router->post('/approvals/{id}/approve', [ApprovalController::class, 'approve'], [$auth, $csrf, $can('approvals.decide')]);
$router->post('/approvals/{id}/reject', [ApprovalController::class, 'reject'], [$auth, $csrf, $can('approvals.decide')]);

// ---- Orçamentos ----
$router->get('/budgets', [BudgetController::class, 'index'], [$auth, $can('budgets.view')]);
$router->get('/budgets/create', [BudgetController::class, 'create'], [$auth, $can('budgets.manage')]);
$router->post('/budgets', [BudgetController::class, 'store'], [$auth, $csrf, $can('budgets.manage')]);
$router->get('/budgets/{id}', [BudgetController::class, 'show'], [$auth, $can('budgets.view')]);
$router->get('/budgets/{id}/edit', [BudgetController::class, 'edit'], [$auth, $can('budgets.manage')]);
$router->post('/budgets/{id}', [BudgetController::class, 'update'], [$auth, $csrf, $can('budgets.manage')]);
$router->post('/budgets/{id}/delete', [BudgetController::class, 'destroy'], [$auth, $csrf, $can('budgets.manage')]);

// ---- Receitas ----
$router->get('/incomes', [IncomeController::class, 'index'], [$auth, $can('income.view')]);
$router->post('/incomes', [IncomeController::class, 'store'], [$auth, $csrf, $can('income.manage')]);
$router->post('/incomes/{id}', [IncomeController::class, 'update'], [$auth, $csrf, $can('income.manage')]);
$router->post('/incomes/{id}/delete', [IncomeController::class, 'destroy'], [$auth, $csrf, $can('income.manage')]);

// ---- Relatórios ----
$router->get('/reports', [ReportController::class, 'index'], [$auth, $can('reports.view')]);
$router->get('/reports/export', [ReportController::class, 'export'], [$auth, $can('reports.export')]);

// ---- Notificações ----
$router->get('/notifications', [NotificationController::class, 'index'], [$auth, $can('notifications.view')]);
$router->post('/notifications/{id}/read', [NotificationController::class, 'markRead'], [$auth, $csrf, $can('notifications.view')]);
$router->post('/notifications/read-all', [NotificationController::class, 'markAllRead'], [$auth, $csrf, $can('notifications.view')]);

// ---- Auditoria ----
$router->get('/audit', [AuditController::class, 'index'], [$auth, $can('audit.view')]);

// ---- Configurações ----
$router->get('/settings', [SettingController::class, 'index'], [$auth, $can('settings.manage')]);
$router->post('/settings', [SettingController::class, 'update'], [$auth, $csrf, $can('settings.manage')]);

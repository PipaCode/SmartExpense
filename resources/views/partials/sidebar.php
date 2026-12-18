<?php
/**
 * Menu lateral (sidebar).
 */
$nav = [
    'Principal' => [
        ['path' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'fa-gauge-high', 'perm' => 'dashboard.view'],
    ],
    'Despesas' => [
        ['path' => 'expenses', 'label' => 'Despesas', 'icon' => 'fa-receipt', 'perm' => 'expenses.view'],
        ['path' => 'approvals', 'label' => 'Aprovações', 'icon' => 'fa-stamp', 'perm' => 'approvals.view'],
        ['path' => 'categories', 'label' => 'Categorias', 'icon' => 'fa-tags', 'perm' => 'categories.view'],
        ['path' => 'suppliers', 'label' => 'Fornecedores', 'icon' => 'fa-truck-field', 'perm' => 'suppliers.view'],
    ],
    'Controlo' => [
        ['path' => 'budgets', 'label' => 'Orçamentos', 'icon' => 'fa-chart-pie', 'perm' => 'budgets.view'],
        ['path' => 'incomes', 'label' => 'Receitas', 'icon' => 'fa-sack-dollar', 'perm' => 'income.view'],
        ['path' => 'reports', 'label' => 'Relatórios', 'icon' => 'fa-chart-line', 'perm' => 'reports.view'],
    ],
    'Organização' => [
        ['path' => 'users', 'label' => 'Utilizadores', 'icon' => 'fa-users-gear', 'perm' => 'users.view'],
        ['path' => 'roles', 'label' => 'Perfis e Permissões', 'icon' => 'fa-user-shield', 'perm' => 'roles.view'],
        ['path' => 'departments', 'label' => 'Departamentos', 'icon' => 'fa-sitemap', 'perm' => 'departments.view'],
        ['path' => 'cost-centers', 'label' => 'Centros de Custo', 'icon' => 'fa-diagram-project', 'perm' => 'departments.view'],
    ],
    'Sistema' => [
        ['path' => 'notifications', 'label' => 'Notificações', 'icon' => 'fa-bell', 'perm' => 'notifications.view'],
        ['path' => 'audit', 'label' => 'Auditoria', 'icon' => 'fa-clipboard-list', 'perm' => 'audit.view'],
        ['path' => 'settings', 'label' => 'Configurações', 'icon' => 'fa-gear', 'perm' => 'settings.manage'],
    ],
];
?>
<aside class="sidebar">
    <div class="sidebar__brand">
        <div class="logo"><i class="fa-solid fa-wallet"></i></div>
        <div>
            <h1>SmartExpense</h1>
            <span>Gestão Inteligente de Despesas</span>
        </div>
    </div>
    <nav class="sidebar__nav">
        <?php foreach ($nav as $group => $items): ?>
            <?php
            $visible = array_filter($items, static fn ($item) => can($item['perm']));
            if ($visible === []) continue;
            ?>
            <div class="sidebar__group-label"><?= e($group) ?></div>
            <?php foreach ($visible as $item): ?>
                <a class="nav-item <?= e(active_if($item['path'])) ?>" href="<?= e(url($item['path'])) ?>">
                    <i class="fa-solid <?= e($item['icon']) ?>"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar__footer text-sm" style="color:#64748B;">
        <i class="fa-solid fa-circle-info"></i>
        SmartExpense &copy; <?= date('Y') ?>
    </div>
</aside>

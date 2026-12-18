<?php
/**
 * Lista de utilizadores.
 * @var array<int,array<string,mixed>> $users
 * @var array<string,mixed> $filters
 * @var array<int,array<string,mixed>> $departments
 * @var array<string,int> $stats
 */
?>
<div class="grid grid--4 mb-4">
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Total</div><div class="kpi__value"><?= (int) $stats['total'] ?></div></div><div class="kpi__icon blue"><i class="fa-solid fa-users"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Activos</div><div class="kpi__value"><?= (int) $stats['active'] ?></div></div><div class="kpi__icon green"><i class="fa-solid fa-circle-check"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Inactivos</div><div class="kpi__value"><?= (int) $stats['inactive'] ?></div></div><div class="kpi__icon amber"><i class="fa-solid fa-circle-minus"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Suspensos</div><div class="kpi__value"><?= (int) $stats['suspended'] ?></div></div><div class="kpi__icon red"><i class="fa-solid fa-user-lock"></i></div></div>
    </div>
</div>

<div class="card mb-4">
    <div class="card__body">
        <form method="get" action="<?= e(url('users')) ?>" class="filters">
            <div class="field" style="flex:1;min-width:220px;">
                <label>Pesquisar</label>
                <input type="search" name="search" placeholder="Nome, email ou utilizador..." value="<?= e($filters['search']) ?>">
            </div>
            <div class="field">
                <label>Departamento</label>
                <select name="department_id">
                    <option value="">Todos</option>
                    <?php foreach ($departments as $dep): ?>
                        <option value="<?= (int) $dep['id'] ?>" <?= (string) $filters['department_id'] === (string) $dep['id'] ? 'selected' : '' ?>><?= e($dep['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Estado</label>
                <select name="status">
                    <option value="">Todos</option>
                    <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Activo</option>
                    <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
                    <option value="suspended" <?= $filters['status'] === 'suspended' ? 'selected' : '' ?>>Suspenso</option>
                </select>
            </div>
            <button class="btn btn--primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
            <a href="<?= e(url('users')) ?>" class="btn btn--ghost"><i class="fa-solid fa-rotate-left"></i> Limpar</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card__header">
        <div><h3>Utilizadores</h3><p><?= count($users) ?> resultado(s)</p></div>
    </div>
    <div class="table-wrap">
        <table class="data-table js-table">
            <thead>
                <tr>
                    <th>Utilizador</th>
                    <th>Email</th>
                    <th>Departamento</th>
                    <th>Perfis</th>
                    <th>Estado</th>
                    <th>Último acesso</th>
                    <th class="text-right">Acções</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($users === []): ?>
                <tr class="no-filter"><td colspan="7"><div class="table-empty"><i class="fa-regular fa-user"></i> Nenhum utilizador encontrado.</div></td></tr>
            <?php else: foreach ($users as $u): ?>
                <tr>
                    <td>
                        <div class="flex items-center gap-2">
                            <div class="avatar" style="width:32px;height:32px;font-size:12px;"><?= e(strtoupper(substr($u['name'], 0, 1))) ?></div>
                            <div>
                                <a href="<?= e(url('users/' . $u['id'])) ?>" class="font-bold"><?= e($u['name']) ?></a>
                                <div class="text-sm text-muted">@<?= e($u['username']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($u['department_name'] ?? '—') ?></td>
                    <td>
                        <?php if (empty($u['roles'])): ?>
                            <span class="text-muted text-sm">Sem perfis</span>
                        <?php else: foreach ($u['roles'] as $r): ?>
                            <span class="badge badge--blue"><?= e($r['name']) ?></span>
                        <?php endforeach; endif; ?>
                    </td>
                    <td><?= \App\Helpers\StatusBadge::active($u['status']) ?></td>
                    <td class="text-sm text-muted"><?= $u['last_login_at'] ? e(format_date($u['last_login_at'], 'd/m/Y H:i')) : 'Nunca' ?></td>
                    <td class="text-right">
                        <div class="flex gap-1 justify-end">
                            <a href="<?= e(url('users/' . $u['id'])) ?>" class="btn btn--ghost btn--icon" title="Ver"><i class="fa-solid fa-eye"></i></a>
                            <?php if (can('users.edit')): ?>
                                <a href="<?= e(url('users/' . $u['id'] . '/edit')) ?>" class="btn btn--ghost btn--icon" title="Editar"><i class="fa-solid fa-pen"></i></a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

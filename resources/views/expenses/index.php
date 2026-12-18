<?php
/**
 * Lista de despesas.
 * @var array<int,array<string,mixed>> $expenses
 * @var array<string,mixed> $filters
 * @var array<string,float> $totals
 * @var array<int,array<string,mixed>> $categories
 * @var array<int,array<string,mixed>> $departments
 * @var array<int,array<string,mixed>> $suppliers
 * @var int $page @var int $pages @var int $total
 * @var bool $canSeeAll
 */
?>
<div class="grid grid--4 mb-4">
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Pendentes</div><div class="kpi__value" style="font-size:20px;"><?= e(money($totals['pendente'])) ?></div></div><div class="kpi__icon amber"><i class="fa-solid fa-hourglass-half"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Aprovadas</div><div class="kpi__value" style="font-size:20px;"><?= e(money($totals['aprovada'])) ?></div></div><div class="kpi__icon green"><i class="fa-solid fa-circle-check"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Rejeitadas</div><div class="kpi__value" style="font-size:20px;"><?= e(money($totals['rejeitada'])) ?></div></div><div class="kpi__icon red"><i class="fa-solid fa-circle-xmark"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Pagas</div><div class="kpi__value" style="font-size:20px;"><?= e(money($totals['paga'])) ?></div></div><div class="kpi__icon blue"><i class="fa-solid fa-money-bill-wave"></i></div></div>
    </div>
</div>

<div class="card mb-4">
    <div class="card__body">
        <form method="get" action="<?= e(url('expenses')) ?>" class="filters">
            <div class="field" style="flex:1;min-width:220px;">
                <label>Pesquisar</label>
                <input type="search" name="search" placeholder="Código, descrição, factura..." value="<?= e($filters['search']) ?>">
            </div>
            <div class="field">
                <label>Estado</label>
                <select name="status">
                    <option value="">Todos</option>
                    <?php foreach (\App\Models\Expense::STATUSES as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Categoria</label>
                <select name="category_id">
                    <option value="">Todas</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (string) $filters['category_id'] === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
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
            <div class="field"><label>De</label><input type="date" name="date_from" value="<?= e((string) $filters['date_from']) ?>"></div>
            <div class="field"><label>Até</label><input type="date" name="date_to" value="<?= e((string) $filters['date_to']) ?>"></div>
            <button class="btn btn--primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
            <a href="<?= e(url('expenses')) ?>" class="btn btn--ghost"><i class="fa-solid fa-rotate-left"></i> Limpar</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card__header">
        <div><h3>Registos de Despesas</h3><p><?= (int) $total ?> resultado(s)</p></div>
    </div>
    <div class="table-wrap">
        <table class="data-table js-table">
            <thead>
                <tr>
                    <th data-sort="0">Código</th>
                    <th>Descrição</th>
                    <th>Categoria</th>
                    <?php if ($canSeeAll): ?><th>Responsável</th><?php endif; ?>
                    <th data-sort="4">Data</th>
                    <th>Estado</th>
                    <th data-sort="6" class="text-right">Valor (AOA)</th>
                    <th class="text-right">Acções</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($expenses === []): ?>
                <tr class="no-filter"><td colspan="<?= $canSeeAll ? 8 : 7 ?>"><div class="table-empty"><i class="fa-regular fa-folder-open"></i> Nenhuma despesa encontrada com os filtros aplicados.</div></td></tr>
            <?php else: foreach ($expenses as $expense): ?>
                <tr>
                    <td><a href="<?= e(url('expenses/' . $expense['id'])) ?>" class="font-bold"><?= e($expense['code']) ?></a></td>
                    <td><?= e(mb_strimwidth($expense['description'], 0, 46, '…')) ?></td>
                    <td><span class="tag-dot" style="background: <?= e($expense['category_color'] ?? '#94A3B8') ?>"></span> <?= e($expense['category_name'] ?? '—') ?></td>
                    <?php if ($canSeeAll): ?><td><?= e($expense['user_name'] ?? '—') ?></td><?php endif; ?>
                    <td><?= e(format_date($expense['expense_date'])) ?></td>
                    <td><?= \App\Helpers\StatusBadge::expense($expense['status']) ?></td>
                    <td class="text-right font-bold"><?= e(money((float) $expense['amount_aoa'])) ?></td>
                    <td class="text-right">
                        <div class="flex gap-1 justify-end">
                            <a href="<?= e(url('expenses/' . $expense['id'])) ?>" class="btn btn--ghost btn--icon" title="Ver"><i class="fa-solid fa-eye"></i></a>
                            <?php if (can('expenses.edit') && in_array($expense['status'], ['rascunho', 'rejeitada'], true)): ?>
                                <a href="<?= e(url('expenses/' . $expense['id'] . '/edit')) ?>" class="btn btn--ghost btn--icon" title="Editar"><i class="fa-solid fa-pen"></i></a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <div class="card__footer flex justify-between items-center">
            <span class="text-sm text-muted">Página <?= (int) $page ?> de <?= (int) $pages ?></span>
            <div class="flex gap-1">
                <?php
                $qs = $_GET; unset($qs['page']);
                $baseQuery = http_build_query($qs);
                for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++):
                ?>
                    <a class="btn btn--sm <?= $p === $page ? 'btn--primary' : 'btn--ghost' ?>" href="<?= e(url('expenses?' . ($baseQuery ? $baseQuery . '&' : '') . 'page=' . $p)) ?>"><?= $p ?></a>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

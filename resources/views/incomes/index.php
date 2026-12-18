<?php
/**
 * Lista de receitas.
 * @var array<int,array<string,mixed>> $incomes
 * @var array<string,mixed> $filters
 * @var float $total @var float $monthTotal
 * @var array<int,array<string,mixed>> $categories
 * @var array<int,array<string,mixed>> $departments
 * @var array<int,array<string,mixed>> $currencies
 */
$canManage = can('income.manage');
?>
<div class="grid grid--4 mb-4">
    <div class="kpi"><div class="kpi__top"><div><div class="kpi__label">Receitas do Período</div><div class="kpi__value" style="font-size:20px;"><?= e(money($total)) ?></div></div><div class="kpi__icon green"><i class="fa-solid fa-sack-dollar"></i></div></div></div>
    <div class="kpi"><div class="kpi__top"><div><div class="kpi__label">Receitas do Mês</div><div class="kpi__value" style="font-size:20px;"><?= e(money($monthTotal)) ?></div></div><div class="kpi__icon blue"><i class="fa-solid fa-calendar-day"></i></div></div></div>
    <div class="kpi"><div class="kpi__top"><div><div class="kpi__label">Nº de Registos</div><div class="kpi__value" style="font-size:20px;"><?= count($incomes) ?></div></div><div class="kpi__icon amber"><i class="fa-solid fa-list-ol"></i></div></div></div>
    <div class="kpi"><div class="kpi__top"><div><div class="kpi__label">Média por Registo</div><div class="kpi__value" style="font-size:20px;"><?= e(money(count($incomes) > 0 ? $total / count($incomes) : 0)) ?></div></div><div class="kpi__icon blue"><i class="fa-solid fa-divide"></i></div></div></div>
</div>

<div class="card mb-4">
    <div class="card__body">
        <form method="get" action="<?= e(url('incomes')) ?>" class="filters">
            <div class="field" style="flex:1;min-width:220px;">
                <label>Pesquisar</label>
                <input type="search" name="search" placeholder="Código, descrição, origem..." value="<?= e((string) $filters['search']) ?>">
            </div>
            <div class="field">
                <label>Departamento</label>
                <select name="department_id">
                    <option value="">Todos</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int) $d['id'] ?>" <?= (string) $filters['department_id'] === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label>De</label><input type="date" name="date_from" value="<?= e((string) $filters['date_from']) ?>"></div>
            <div class="field"><label>Até</label><input type="date" name="date_to" value="<?= e((string) $filters['date_to']) ?>"></div>
            <button class="btn btn--primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
            <a href="<?= e(url('incomes')) ?>" class="btn btn--ghost"><i class="fa-solid fa-rotate-left"></i> Limpar</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card__header"><div><h3>Receitas Registadas</h3><p><?= count($incomes) ?> resultado(s)</p></div></div>
    <div class="table-wrap">
        <table class="data-table js-table">
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Descrição</th>
                    <th>Categoria</th>
                    <th>Departamento</th>
                    <th data-sort="4">Data</th>
                    <th class="text-right">Valor (AOA)</th>
                    <?php if ($canManage): ?><th class="text-right">Acções</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php if ($incomes === []): ?>
                <tr class="no-filter"><td colspan="<?= $canManage ? 7 : 6 ?>"><div class="table-empty"><i class="fa-solid fa-sack-dollar"></i> Nenhuma receita registada.</div></td></tr>
            <?php else: foreach ($incomes as $income): ?>
                <tr>
                    <td><span class="font-bold"><?= e($income['code']) ?></span></td>
                    <td><?= e(mb_strimwidth($income['description'], 0, 44, '…')) ?><?php if ($income['source']): ?><div class="text-sm text-muted"><?= e($income['source']) ?></div><?php endif; ?></td>
                    <td><?= e($income['category_name'] ?? '—') ?></td>
                    <td><?= e($income['department_name'] ?? '—') ?></td>
                    <td><?= e(format_date($income['income_date'])) ?></td>
                    <td class="text-right font-bold" style="color:var(--green);"><?= e(money((float) $income['amount_aoa'])) ?></td>
                    <?php if ($canManage): ?>
                        <td class="text-right">
                            <div class="flex gap-1 justify-end">
                                <button class="btn btn--ghost btn--icon" data-modal-open="editIncome<?= (int) $income['id'] ?>" title="Editar"><i class="fa-solid fa-pen"></i></button>
                                <form method="post" action="<?= e(url('incomes/' . $income['id'] . '/delete')) ?>" data-confirm="Eliminar a receita <?= e($income['code']) ?>?">
                                    <?= csrf_field() ?>
                                    <button class="btn btn--danger btn--icon" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($canManage): ?>
    <div class="modal-overlay" id="newIncomeModal">
        <div class="modal">
            <form method="post" action="<?= e(url('incomes')) ?>">
                <?= csrf_field() ?>
                <div class="modal__header"><h3>Nova Receita</h3><button type="button" class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
                <div class="modal__body"><?php $income = null; require BASE_PATH . '/resources/views/incomes/_fields.php'; ?></div>
                <div class="modal__footer"><button type="button" class="btn btn--ghost" data-modal-close>Cancelar</button><button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Registar</button></div>
            </form>
        </div>
    </div>

    <?php foreach ($incomes as $income): ?>
        <div class="modal-overlay" id="editIncome<?= (int) $income['id'] ?>">
            <div class="modal">
                <form method="post" action="<?= e(url('incomes/' . $income['id'])) ?>">
                    <?= csrf_field() ?>
                    <div class="modal__header"><h3>Editar Receita</h3><button type="button" class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
                    <div class="modal__body"><?php $income = $income; require BASE_PATH . '/resources/views/incomes/_fields.php'; ?></div>
                    <div class="modal__footer"><button type="button" class="btn btn--ghost" data-modal-close>Cancelar</button><button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Guardar</button></div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

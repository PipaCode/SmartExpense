<?php
/**
 * Lista de orçamentos.
 * @var array<int,array<string,mixed>> $budgets
 * @var float $totalBudget @var float $totalSpent @var float $totalLeft @var float $execution
 * @var int $overBudget
 */
$months = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
$canManage = can('budgets.manage');
$periodLabel = static function (array $b) use ($months): string {
    if ($b['period_type'] === 'anual' || empty($b['month'])) {
        return 'Anual ' . $b['year'];
    }
    return ($months[(int) $b['month']] ?? '') . ' ' . $b['year'];
};
?>
<div class="grid grid--4 mb-4">
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Total Orçamentado</div><div class="kpi__value" style="font-size:20px;"><?= e(money($totalBudget)) ?></div></div><div class="kpi__icon blue"><i class="fa-solid fa-chart-pie"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Total Realizado</div><div class="kpi__value" style="font-size:20px;"><?= e(money($totalSpent)) ?></div></div><div class="kpi__icon amber"><i class="fa-solid fa-money-bill-trend-up"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Disponível</div><div class="kpi__value" style="font-size:20px;"><?= e(money($totalLeft)) ?></div></div><div class="kpi__icon <?= $totalLeft < 0 ? 'red' : 'green' ?>"><i class="fa-solid fa-piggy-bank"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Execução Global</div><div class="kpi__value" style="font-size:20px;"><?= number_format($execution, 1, ',', '.') ?>%</div><?php if ($overBudget > 0): ?><div class="text-sm" style="color:var(--red);"><?= (int) $overBudget ?> ultrapassado(s)</div><?php endif; ?></div><div class="kpi__icon <?= $execution >= 100 ? 'red' : ($execution >= 85 ? 'amber' : 'green') ?>"><i class="fa-solid fa-gauge-high"></i></div></div>
    </div>
</div>

<div class="card">
    <div class="card__header"><div><h3>Orçamentos</h3><p><?= count($budgets) ?> registo(s)</p></div></div>
    <div class="table-wrap">
        <table class="data-table js-table">
            <thead>
                <tr>
                    <th>Orçamento</th>
                    <th>Período</th>
                    <th>Âmbito</th>
                    <th class="text-right">Orçamentado</th>
                    <th class="text-right">Realizado</th>
                    <th style="min-width:140px;">Execução</th>
                    <th>Estado</th>
                    <th class="text-right">Acções</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($budgets === []): ?>
                <tr class="no-filter"><td colspan="8"><div class="table-empty"><i class="fa-solid fa-chart-pie"></i> Nenhum orçamento definido. Crie o primeiro orçamento.</div></td></tr>
            <?php else: foreach ($budgets as $b): $ex = $b['execution']; $pct = min(100, $ex['percentage']); $tone = $ex['percentage'] >= 100 ? 'red' : ($ex['percentage'] >= 85 ? 'amber' : 'green'); ?>
                <tr>
                    <td><a href="<?= e(url('budgets/' . $b['id'])) ?>" class="font-bold"><?= e($b['name']) ?></a></td>
                    <td><span class="badge badge--gray"><?= e($periodLabel($b)) ?></span></td>
                    <td>
                        <?php if ($b['department_name']): ?><i class="fa-solid fa-sitemap text-muted"></i> <?= e($b['department_name']) ?><?php endif; ?>
                        <?php if ($b['cost_center_name']): ?><div class="text-sm text-muted"><i class="fa-solid fa-diagram-project"></i> <?= e($b['cost_center_name']) ?></div><?php endif; ?>
                        <?php if (!$b['department_name'] && !$b['cost_center_name']): ?><span class="text-muted">Global</span><?php endif; ?>
                    </td>
                    <td class="text-right"><?= e(money($ex['total'])) ?></td>
                    <td class="text-right font-bold"><?= e(money($ex['spent'])) ?></td>
                    <td>
                        <div class="flex items-center gap-1">
                            <div class="progress" style="flex:1;"><div class="progress__bar <?= e($tone) ?>" style="width:<?= number_format($pct, 1, '.', '') ?>%"></div></div>
                            <span class="text-sm text-muted" style="min-width:44px;"><?= number_format($ex['percentage'], 0) ?>%</span>
                        </div>
                    </td>
                    <td><?= $b['status'] === 'active' ? '<span class="badge badge--green">Activo</span>' : '<span class="badge badge--gray">Fechado</span>' ?></td>
                    <td class="text-right">
                        <div class="flex gap-1 justify-end">
                            <a href="<?= e(url('budgets/' . $b['id'])) ?>" class="btn btn--ghost btn--icon" title="Ver"><i class="fa-solid fa-eye"></i></a>
                            <?php if ($canManage): ?>
                                <a href="<?= e(url('budgets/' . $b['id'] . '/edit')) ?>" class="btn btn--ghost btn--icon" title="Editar"><i class="fa-solid fa-pen"></i></a>
                                <form method="post" action="<?= e(url('budgets/' . $b['id'] . '/delete')) ?>" data-confirm="Eliminar o orçamento <?= e($b['name']) ?>?">
                                    <?= csrf_field() ?>
                                    <button class="btn btn--danger btn--icon" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

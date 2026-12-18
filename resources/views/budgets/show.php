<?php
/**
 * Detalhe de um orçamento com execução.
 * @var array<string,mixed> $budget
 * @var array{total:float,spent:float,remaining:float,percentage:float} $execution
 * @var array<int,array<string,mixed>> $categoryExecution
 */
$months = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
$period = ($budget['period_type'] === 'anual' || empty($budget['month']))
    ? 'Anual ' . $budget['year']
    : ($months[(int) $budget['month']] ?? '') . ' ' . $budget['year'];
$pct = $execution['percentage'];
$tone = $pct >= 100 ? 'red' : ($pct >= 85 ? 'amber' : 'green');
?>
<div class="grid grid--4 mb-4">
    <div class="kpi"><div class="kpi__top"><div><div class="kpi__label">Orçamentado</div><div class="kpi__value" style="font-size:20px;"><?= e(money($execution['total'])) ?></div></div><div class="kpi__icon blue"><i class="fa-solid fa-chart-pie"></i></div></div></div>
    <div class="kpi"><div class="kpi__top"><div><div class="kpi__label">Realizado</div><div class="kpi__value" style="font-size:20px;"><?= e(money($execution['spent'])) ?></div></div><div class="kpi__icon amber"><i class="fa-solid fa-money-bill-trend-up"></i></div></div></div>
    <div class="kpi"><div class="kpi__top"><div><div class="kpi__label">Disponível</div><div class="kpi__value" style="font-size:20px;"><?= e(money($execution['remaining'])) ?></div></div><div class="kpi__icon <?= $execution['remaining'] < 0 ? 'red' : 'green' ?>"><i class="fa-solid fa-piggy-bank"></i></div></div></div>
    <div class="kpi"><div class="kpi__top"><div><div class="kpi__label">Execução</div><div class="kpi__value" style="font-size:20px;"><?= number_format($pct, 1, ',', '.') ?>%</div></div><div class="kpi__icon <?= e($tone) ?>"><i class="fa-solid fa-gauge-high"></i></div></div>
        <div class="progress mt-2"><div class="progress__bar <?= e($tone) ?>" style="width:<?= number_format(min(100, $pct), 1, '.', '') ?>%"></div></div>
    </div>
</div>

<div class="grid grid--3">
    <div style="grid-column: span 2;">
        <div class="card">
            <div class="card__header"><div><h3>Execução por Categoria</h3><p>Comparação entre orçamentado e realizado</p></div></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Categoria</th><th class="text-right">Orçamentado</th><th class="text-right">Realizado</th><th class="text-right">Disponível</th><th style="min-width:130px;">Execução</th></tr></thead>
                    <tbody>
                    <?php if ($categoryExecution === []): ?>
                        <tr class="no-filter"><td colspan="5"><div class="table-empty"><i class="fa-solid fa-tags"></i> Sem limites por categoria definidos.</div></td></tr>
                    <?php else: foreach ($categoryExecution as $row): $rPct = min(100, (float) $row['percentage']); $rTone = $row['percentage'] >= 100 ? 'red' : ($row['percentage'] >= 85 ? 'amber' : 'green'); ?>
                        <tr>
                            <td><span class="tag-dot" style="background: <?= e($row['category_color'] ?? '#94A3B8') ?>"></span> <?= e($row['category_name']) ?></td>
                            <td class="text-right"><?= e(money((float) $row['amount'])) ?></td>
                            <td class="text-right font-bold"><?= e(money((float) $row['spent'])) ?></td>
                            <td class="text-right" style="color:<?= $row['remaining'] < 0 ? 'var(--red)' : 'inherit' ?>;"><?= e(money((float) $row['remaining'])) ?></td>
                            <td>
                                <div class="flex items-center gap-1">
                                    <div class="progress" style="flex:1;"><div class="progress__bar <?= e($rTone) ?>" style="width:<?= number_format($rPct, 1, '.', '') ?>%"></div></div>
                                    <span class="text-sm text-muted" style="min-width:44px;"><?= number_format((float) $row['percentage'], 0) ?>%</span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card__header"><div><h3>Informação</h3></div></div>
            <div class="card__body">
                <div class="mb-2"><span class="text-sm text-muted">Nome</span><div class="font-bold"><?= e($budget['name']) ?></div></div>
                <div class="mb-2"><span class="text-sm text-muted">Período</span><div><?= e($period) ?></div></div>
                <div class="mb-2"><span class="text-sm text-muted">Departamento</span><div><?= e($budget['department_name'] ?? 'Global') ?></div></div>
                <div class="mb-2"><span class="text-sm text-muted">Centro de custo</span><div><?= e($budget['cost_center_name'] ?? 'Global') ?></div></div>
                <div class="mb-2"><span class="text-sm text-muted">Estado</span><div><?= $budget['status'] === 'active' ? '<span class="badge badge--green">Activo</span>' : '<span class="badge badge--gray">Fechado</span>' ?></div></div>
                <hr style="border:none;border-top:1px solid var(--border);margin:14px 0;">
                <div class="mb-2"><span class="text-sm text-muted">Alertas</span>
                    <div class="flex gap-1 mt-1">
                        <span class="badge badge--gray"><?= (int) $budget['alert_threshold_1'] ?>%</span>
                        <span class="badge badge--gray"><?= (int) $budget['alert_threshold_2'] ?>%</span>
                        <span class="badge badge--gray"><?= (int) $budget['alert_threshold_3'] ?>%</span>
                    </div>
                </div>
                <hr style="border:none;border-top:1px solid var(--border);margin:14px 0;">
                <a href="<?= e(url('reports?period=year')) ?>" class="btn btn--ghost btn--block"><i class="fa-solid fa-chart-line"></i> Ver relatórios</a>
            </div>
        </div>
    </div>
</div>

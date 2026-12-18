<?php
/**
 * Dashboard principal.
 * @var array<string,mixed> $metrics
 * @var array<string,mixed> $charts
 * @var array<int,array<string,mixed>> $recent
 * @var array<int,array<string,mixed>> $budgets
 * @var array<int,array<string,mixed>> $recentAudit
 * @var array{date_from:string,date_to:string,label:string} $range
 * @var string $period
 */

$periods = [
    'today'    => 'Hoje',
    'week'     => 'Esta semana',
    'month'    => 'Este mês',
    'quarter'  => 'Últimos 3 meses',
    'semester' => 'Últimos 6 meses',
    'year'     => 'Este ano',
];

$kpis = [
    ['label' => 'Total de Despesas', 'value' => money($metrics['total']), 'icon' => 'fa-receipt', 'tone' => 'blue'],
    ['label' => 'Despesas do Período', 'value' => money($metrics['period_total']), 'icon' => 'fa-calendar-day', 'tone' => 'blue'],
    ['label' => 'Receitas do Período', 'value' => money($metrics['incomes']), 'icon' => 'fa-sack-dollar', 'tone' => 'green'],
    ['label' => 'Pendentes de Aprovação', 'value' => money($metrics['pending']), 'sub' => $metrics['pending_count'] . ' registo(s)', 'icon' => 'fa-hourglass-half', 'tone' => 'amber'],
    ['label' => 'Despesas Aprovadas', 'value' => money($metrics['approved']), 'icon' => 'fa-circle-check', 'tone' => 'green'],
    ['label' => 'Despesas Rejeitadas', 'value' => money($metrics['rejected']), 'sub' => $metrics['rejected_count'] . ' registo(s)', 'icon' => 'fa-circle-xmark', 'tone' => 'red'],
    ['label' => 'Orçamento Disponível', 'value' => money($metrics['budget_available']), 'icon' => 'fa-piggy-bank', 'tone' => 'green'],
    ['label' => 'Execução Orçamental', 'value' => number_format($metrics['budget_execution'], 1, ',', '.') . '%', 'icon' => 'fa-gauge', 'tone' => 'amber'],
];
?>
<div class="mb-3">
    <div class="flex justify-between items-center wrap gap-2">
        <div class="filter-pills">
            <?php foreach ($periods as $key => $label): ?>
                <a class="pill <?= $period === $key ? 'active' : '' ?>" href="<?= e(url('dashboard?period=' . $key)) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <button class="pill <?= $period === 'custom' ? 'active' : '' ?>" data-modal-open="customPeriodModal">
                <i class="fa-solid fa-calendar"></i> Personalizado
            </button>
        </div>
        <span class="badge badge--blue"><i class="fa-regular fa-calendar"></i> <?= e(format_date($range['date_from'])) ?> — <?= e(format_date($range['date_to'])) ?></span>
    </div>
</div>

<div class="grid grid--kpi mb-4">
    <?php foreach ($kpis as $kpi): ?>
        <div class="kpi">
            <div class="kpi__top">
                <div>
                    <div class="kpi__label"><?= e($kpi['label']) ?></div>
                    <div class="kpi__value"><?= e($kpi['value']) ?></div>
                    <?php if (!empty($kpi['sub'])): ?><div class="text-sm text-muted"><?= e($kpi['sub']) ?></div><?php endif; ?>
                </div>
                <div class="kpi__icon <?= e($kpi['tone']) ?>"><i class="fa-solid <?= e($kpi['icon']) ?>"></i></div>
            </div>
            <?php if ($kpi['label'] === 'Despesas do Período'): ?>
                <?php $trendClass = $metrics['variation'] > 0 ? 'up' : ($metrics['variation'] < 0 ? 'down' : 'neutral'); ?>
                <div class="kpi__trend <?= e($trendClass) ?>">
                    <i class="fa-solid fa-arrow-trend-<?= $metrics['variation'] >= 0 ? 'up' : 'down' ?>"></i>
                    <?= number_format(abs($metrics['variation']), 1, ',', '.') ?>% vs. mês anterior
                </div>
            <?php elseif ($kpi['label'] === 'Execução Orçamental'): ?>
                <div class="progress mt-2"><div class="progress__bar <?= $metrics['budget_execution'] >= 100 ? 'red' : ($metrics['budget_execution'] >= 85 ? 'amber' : 'green') ?>" style="width: <?= min(100, $metrics['budget_execution']) ?>%"></div></div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<div class="grid grid--2 mb-4">
    <div class="card">
        <div class="card__header"><div><h3>Evolução Mensal das Despesas</h3><p>Últimos 12 meses</p></div></div>
        <div class="card__body"><div class="chart-box"><canvas id="chartEvolution"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card__header"><div><h3>Distribuição por Categoria</h3><p>Período seleccionado</p></div></div>
        <div class="card__body"><div class="chart-box"><canvas id="chartCategory"></canvas></div></div>
    </div>
</div>

<div class="grid grid--3 mb-4">
    <div class="card">
        <div class="card__header"><div><h3>Despesas por Departamento</h3></div></div>
        <div class="card__body"><div class="chart-box chart-box--sm"><canvas id="chartDepartment"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card__header"><div><h3>Despesas por Centro de Custo</h3></div></div>
        <div class="card__body"><div class="chart-box chart-box--sm"><canvas id="chartCostCenter"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card__header"><div><h3>Orçamento vs. Realizado</h3></div></div>
        <div class="card__body"><div class="chart-box chart-box--sm"><canvas id="chartBudget"></canvas></div></div>
    </div>
</div>

<div class="grid grid--3 mb-4">
    <div class="card" style="grid-column: span 2;">
        <div class="card__header">
            <div><h3>Despesas Recentes</h3><p>Últimos registos submetidos</p></div>
            <a href="<?= e(url('expenses')) ?>" class="btn btn--ghost btn--sm">Ver todas <i class="fa-solid fa-arrow-right"></i></a>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Código</th><th>Descrição</th><th>Categoria</th><th>Estado</th><th class="text-right">Valor</th></tr></thead>
                <tbody>
                <?php if ($recent === []): ?>
                    <tr><td colspan="5"><div class="table-empty"><i class="fa-regular fa-folder-open"></i> Ainda não existem despesas registadas.</div></td></tr>
                <?php else: foreach ($recent as $expense): ?>
                    <tr>
                        <td><a href="<?= e(url('expenses/' . $expense['id'])) ?>"><?= e($expense['code']) ?></a></td>
                        <td><?= e(mb_strimwidth($expense['description'], 0, 42, '…')) ?></td>
                        <td><span class="tag-dot" style="background: <?= e($expense['category_color'] ?? '#94A3B8') ?>"></span> <?= e($expense['category_name'] ?? '—') ?></td>
                        <td><?= \App\Helpers\StatusBadge::expense($expense['status']) ?></td>
                        <td class="text-right font-bold"><?= e(money((float) $expense['amount_aoa'])) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card__header"><div><h3>Execução de Orçamentos</h3></div></div>
        <div class="card__body">
            <?php if ($budgets === []): ?>
                <div class="table-empty"><i class="fa-solid fa-chart-pie"></i> Sem orçamentos definidos.</div>
            <?php else: foreach ($budgets as $budget): $exec = $budget['execution']; ?>
                <div class="mb-3">
                    <div class="flex justify-between items-center mb-1">
                        <strong class="text-sm"><?= e($budget['name']) ?></strong>
                        <span class="text-sm text-muted"><?= number_format($exec['percentage'], 0) ?>%</span>
                    </div>
                    <div class="progress"><div class="progress__bar <?= $exec['percentage'] >= 100 ? 'red' : ($exec['percentage'] >= 85 ? 'amber' : 'green') ?>" style="width: <?= min(100, $exec['percentage']) ?>%"></div></div>
                    <div class="text-sm text-muted mt-1"><?= e(money($exec['spent'])) ?> de <?= e(money($exec['total'])) ?></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<!-- Modal período personalizado -->
<div class="modal-overlay" id="customPeriodModal">
    <div class="modal">
        <div class="modal__header">
            <h3>Intervalo personalizado</h3>
            <button class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="<?= e(url('dashboard')) ?>" method="get">
            <input type="hidden" name="period" value="custom">
            <div class="modal__body">
                <div class="form-grid">
                    <div class="field">
                        <label>Data inicial</label>
                        <input type="date" name="date_from" value="<?= e($range['date_from']) ?>" required>
                    </div>
                    <div class="field">
                        <label>Data final</label>
                        <input type="date" name="date_to" value="<?= e($range['date_to']) ?>" required>
                    </div>
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--ghost" data-modal-close>Cancelar</button>
                <button type="submit" class="btn btn--primary">Aplicar filtro</button>
            </div>
        </form>
    </div>
</div>

<?php
$chartData = [
    'evolution'   => $charts['evolution'],
    'category'    => $charts['category'],
    'department'  => $charts['department'],
    'costCenter'  => $charts['costCenter'],
    'budget'      => $charts['budget'],
];
$pageScripts = '<script>
document.addEventListener("DOMContentLoaded", function(){
    const theme = SmartExpense.chartTheme();
    const DATA = ' . json_encode($chartData, JSON_UNESCAPED_UNICODE) . ';
    const fmt = (v) => SmartExpense.formatMoney(v);
    if (typeof Chart === "undefined") return;
    Chart.defaults.font.family = "Inter, sans-serif";
    Chart.defaults.color = theme.text;

    const grid = { color: theme.grid, drawBorder: false };

    // Evolução mensal
    new Chart(document.getElementById("chartEvolution"), {
        type: "line",
        data: { labels: DATA.evolution.labels, datasets: [{
            label: "Despesas", data: DATA.evolution.data, borderColor: "#2563EB",
            backgroundColor: "rgba(37,99,235,.12)", fill: true, tension: .4, borderWidth: 2.5,
            pointRadius: 3, pointBackgroundColor: "#2563EB"
        }]},
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false },
            tooltip: { callbacks: { label: (c) => fmt(c.parsed.y) } } },
            scales: { x: { grid: { display: false } }, y: { grid, ticks: { callback: (v) => (v/1000)+"k" } } } }
    });

    // Categoria (doughnut)
    new Chart(document.getElementById("chartCategory"), {
        type: "doughnut",
        data: { labels: DATA.category.labels, datasets: [{ data: DATA.category.data,
            backgroundColor: DATA.category.colors.length ? DATA.category.colors : theme.palette, borderWidth: 0 }]},
        options: { responsive: true, maintainAspectRatio: false, cutout: "62%",
            plugins: { legend: { position: "right", labels: { boxWidth: 10, padding: 12 } },
                tooltip: { callbacks: { label: (c) => c.label + ": " + fmt(c.parsed) } } } }
    });

    // Departamento (bar horizontal)
    new Chart(document.getElementById("chartDepartment"), {
        type: "bar",
        data: { labels: DATA.department.labels, datasets: [{ data: DATA.department.data, backgroundColor: "#7C3AED", borderRadius: 6 }]},
        options: { indexAxis: "y", responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false },
            tooltip: { callbacks: { label: (c) => fmt(c.parsed.x) } } },
            scales: { x: { grid, ticks: { callback: (v) => (v/1000)+"k" } }, y: { grid: { display: false } } } }
    });

    // Centro de custo (bar)
    new Chart(document.getElementById("chartCostCenter"), {
        type: "bar",
        data: { labels: DATA.costCenter.labels, datasets: [{ data: DATA.costCenter.data, backgroundColor: "#0891B2", borderRadius: 6 }]},
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false },
            tooltip: { callbacks: { label: (c) => fmt(c.parsed.y) } } },
            scales: { x: { grid: { display: false } }, y: { grid, ticks: { callback: (v) => (v/1000)+"k" } } } }
    });

    // Orçamento vs realizado
    new Chart(document.getElementById("chartBudget"), {
        type: "bar",
        data: { labels: DATA.budget.labels, datasets: [
            { label: "Orçamentado", data: DATA.budget.budget, backgroundColor: "#2563EB", borderRadius: 6 },
            { label: "Realizado", data: DATA.budget.actual, backgroundColor: "#16A34A", borderRadius: 6 }
        ]},
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: "bottom", labels: { boxWidth: 10 } }, tooltip: { callbacks: { label: (c) => c.dataset.label + ": " + fmt(c.parsed.y) } } },
            scales: { x: { grid: { display: false } }, y: { grid, ticks: { callback: (v) => (v/1000)+"k" } } } }
    });
});
</script>';
?>

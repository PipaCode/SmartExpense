<?php
/**
 * Relatórios e análise financeira.
 * @var string $dimension
 * @var array<string,string> $dimensions @var array<string,string> $periods
 * @var string $period
 * @var array{date_from:string,date_to:string,label:string} $range
 * @var array<string,mixed> $filters
 * @var array<string,mixed> $metrics
 * @var array<int,array{label:string,total:float,count:int,color:?string}> $breakdown
 * @var array<string,array<int,array<string,mixed>>> $top
 * @var array<int,array<string,mixed>> $expenses
 * @var array<string,mixed> $lookups
 * @var array<string,mixed> $charts
 */
$canExport = can('reports.export');
$breakdownTotal = array_sum(array_column($breakdown, 'total'));

$exportParams = array_filter(array_merge($filters, ['period' => $period, 'dimension' => $dimension]), static fn ($v) => $v !== null && $v !== '');
$exportBase = url('reports/export') . '?' . http_build_query($exportParams);

$kpis = [
    ['label' => 'Total de Despesas', 'value' => money($metrics['total']), 'icon' => 'fa-receipt', 'tone' => 'blue'],
    ['label' => 'Despesas do Período', 'value' => money($metrics['period_total']), 'icon' => 'fa-calendar-day', 'tone' => 'blue'],
    ['label' => 'Receitas do Período', 'value' => money($metrics['incomes']), 'icon' => 'fa-sack-dollar', 'tone' => 'green'],
    ['label' => 'Pendentes', 'value' => money($metrics['pending']), 'sub' => $metrics['pending_count'] . ' registo(s)', 'icon' => 'fa-hourglass-half', 'tone' => 'amber'],
    ['label' => 'Aprovadas', 'value' => money($metrics['approved']), 'icon' => 'fa-circle-check', 'tone' => 'green'],
    ['label' => 'Rejeitadas', 'value' => money($metrics['rejected']), 'sub' => $metrics['rejected_count'] . ' registo(s)', 'icon' => 'fa-circle-xmark', 'tone' => 'red'],
    ['label' => 'Orçamento Disponível', 'value' => money($metrics['budget_available']), 'icon' => 'fa-piggy-bank', 'tone' => 'green'],
    ['label' => 'Execução Orçamental', 'value' => number_format($metrics['budget_execution'], 1, ',', '.') . '%', 'icon' => 'fa-gauge', 'tone' => 'amber'],
];
?>
<div class="card mb-4">
    <div class="card__body">
        <form method="get" action="<?= e(url('reports')) ?>" class="filters wrap">
            <div class="field" style="min-width:200px;">
                <label>Tipo de relatório</label>
                <select name="dimension">
                    <?php foreach ($dimensions as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $dimension === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Período</label>
                <select name="period">
                    <?php foreach ($periods as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $period === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label>De</label><input type="date" name="date_from" value="<?= e((string) ($filters['date_from'] ?? '')) ?>"></div>
            <div class="field"><label>Até</label><input type="date" name="date_to" value="<?= e((string) ($filters['date_to'] ?? '')) ?>"></div>
            <div class="field">
                <label>Categoria</label>
                <select name="category_id">
                    <option value="">Todas</option>
                    <?php foreach ($lookups['categories'] as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (string) ($filters['category_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Departamento</label>
                <select name="department_id">
                    <option value="">Todos</option>
                    <?php foreach ($lookups['departments'] as $d): ?>
                        <option value="<?= (int) $d['id'] ?>" <?= (string) ($filters['department_id'] ?? '') === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Centro de Custo</label>
                <select name="cost_center_id">
                    <option value="">Todos</option>
                    <?php foreach ($lookups['cost_centers'] as $cc): ?>
                        <option value="<?= (int) $cc['id'] ?>" <?= (string) ($filters['cost_center_id'] ?? '') === (string) $cc['id'] ? 'selected' : '' ?>><?= e($cc['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Responsável</label>
                <select name="user_id">
                    <option value="">Todos</option>
                    <?php foreach ($lookups['users'] as $u): ?>
                        <option value="<?= (int) $u['id'] ?>" <?= (string) ($filters['user_id'] ?? '') === (string) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Estado</label>
                <select name="status">
                    <option value="">Todos</option>
                    <?php foreach ($lookups['statuses'] as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= (string) ($filters['status'] ?? '') === (string) $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn--primary"><i class="fa-solid fa-filter"></i> Aplicar</button>
            <a href="<?= e(url('reports')) ?>" class="btn btn--ghost"><i class="fa-solid fa-rotate-left"></i> Limpar</a>
        </form>
    </div>
</div>

<div class="grid grid--kpi mb-4">
    <?php foreach ($kpis as $kpi): ?>
        <div class="kpi">
            <div class="kpi__top">
                <div>
                    <div class="kpi__label"><?= e($kpi['label']) ?></div>
                    <div class="kpi__value" style="font-size:20px;"><?= e($kpi['value']) ?></div>
                    <?php if (!empty($kpi['sub'])): ?><div class="text-sm text-muted"><?= e($kpi['sub']) ?></div><?php endif; ?>
                </div>
                <div class="kpi__icon <?= e($kpi['tone']) ?>"><i class="fa-solid <?= e($kpi['icon']) ?>"></i></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="flex justify-between items-center wrap gap-2 mb-3">
    <span class="badge badge--blue"><i class="fa-regular fa-calendar"></i> <?= e(format_date($range['date_from'])) ?> — <?= e(format_date($range['date_to'])) ?></span>
    <?php if ($canExport): ?>
        <div class="flex gap-2 wrap">
            <a href="<?= e($exportBase . '&format=csv') ?>" class="btn btn--ghost btn--sm"><i class="fa-solid fa-file-csv"></i> CSV</a>
            <a href="<?= e($exportBase . '&format=xls') ?>" class="btn btn--ghost btn--sm"><i class="fa-solid fa-file-excel"></i> Excel</a>
            <a href="<?= e($exportBase . '&format=pdf') ?>" target="_blank" class="btn btn--ghost btn--sm"><i class="fa-solid fa-file-pdf"></i> PDF</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($dimension !== 'general'): ?>
    <div class="card mb-4">
        <div class="card__header"><div><h3><?= e($dimensions[$dimension]) ?></h3><p><?= count($breakdown) ?> agrupamento(s) · <?= e(money($breakdownTotal)) ?></p></div></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Descrição</th><th class="text-right">Nº</th><th class="text-right">Total</th><th>Peso</th></tr></thead>
                <tbody>
                <?php if ($breakdown === []): ?>
                    <tr><td colspan="4"><div class="table-empty"><i class="fa-regular fa-folder-open"></i> Sem dados para os filtros seleccionados.</div></td></tr>
                <?php else: foreach ($breakdown as $row): $pct = $breakdownTotal > 0 ? ($row['total'] / $breakdownTotal) * 100 : 0; ?>
                    <tr>
                        <td>
                            <?php if ($row['color']): ?><span class="tag-dot" style="background: <?= e($row['color']) ?>"></span> <?php endif; ?>
                            <?= e($row['label']) ?>
                        </td>
                        <td class="text-right"><?= (int) $row['count'] ?></td>
                        <td class="text-right font-bold"><?= e(money($row['total'])) ?></td>
                        <td style="min-width:160px;">
                            <div class="flex items-center gap-2">
                                <div class="progress" style="flex:1;"><div class="progress__bar blue" style="width: <?= min(100, $pct) ?>%"></div></div>
                                <span class="text-sm text-muted"><?= number_format($pct, 1, ',', '.') ?>%</span>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid--2 mb-4">
    <div class="card">
        <div class="card__header"><div><h3>Evolução Mensal</h3><p>Últimos 12 meses</p></div></div>
        <div class="card__body"><div class="chart-box"><canvas id="chartEvolution"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card__header"><div><h3>Distribuição por Categoria</h3><p>Período seleccionado</p></div></div>
        <div class="card__body"><div class="chart-box"><canvas id="chartCategory"></canvas></div></div>
    </div>
</div>

<div class="grid grid--2 mb-4">
    <div class="card">
        <div class="card__header"><div><h3>Despesas por Departamento</h3></div></div>
        <div class="card__body"><div class="chart-box chart-box--sm"><canvas id="chartDepartment"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card__header"><div><h3>Orçamento vs. Realizado</h3><p>Orçamentos activos do ano</p></div></div>
        <div class="card__body"><div class="chart-box chart-box--sm"><canvas id="chartBudget"></canvas></div></div>
    </div>
</div>

<div class="grid grid--3 mb-4">
    <?php
    $analysis = [
        ['title' => 'Top Categorias', 'rows' => $top['categories'], 'icon' => 'fa-tags', 'tone' => 'blue'],
        ['title' => 'Top Departamentos', 'rows' => $top['departments'], 'icon' => 'fa-sitemap', 'tone' => 'purple'],
        ['title' => 'Top Fornecedores', 'rows' => $top['suppliers'], 'icon' => 'fa-truck-field', 'tone' => 'amber'],
    ];
    foreach ($analysis as $block): ?>
        <div class="card">
            <div class="card__header"><div><h3><i class="fa-solid <?= e($block['icon']) ?>" style="color:var(--primary);margin-right:6px;"></i><?= e($block['title']) ?></h3></div></div>
            <div class="card__body">
                <?php if ($block['rows'] === []): ?>
                    <div class="table-empty"><i class="fa-solid fa-chart-simple"></i> Sem dados.</div>
                <?php else: foreach ($block['rows'] as $row): ?>
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm"><?= e($row['label']) ?> <span class="text-muted">(<?= (int) $row['cnt'] ?>)</span></span>
                        <strong class="text-sm"><?= e(money((float) $row['total'])) ?></strong>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card__header"><div><h3>Detalhe das Despesas</h3><p><?= count($expenses) ?> registo(s)</p></div></div>
    <div class="table-wrap">
        <table class="data-table js-table">
            <thead>
                <tr>
                    <th>Código</th><th>Descrição</th><th>Categoria</th><th>Departamento</th>
                    <th data-sort="4">Data</th><th>Estado</th><th class="text-right">Valor</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($expenses === []): ?>
                <tr class="no-filter"><td colspan="7"><div class="table-empty"><i class="fa-solid fa-receipt"></i> Sem despesas para os filtros selecionados.</div></td></tr>
            <?php else: foreach ($expenses as $expense): ?>
                <tr>
                    <td><a href="<?= e(url('expenses/' . $expense['id'])) ?>"><?= e($expense['code']) ?></a></td>
                    <td><?= e(mb_strimwidth($expense['description'], 0, 40, '…')) ?></td>
                    <td><?= e($expense['category_name'] ?? '—') ?></td>
                    <td><?= e($expense['department_name'] ?? '—') ?></td>
                    <td><?= e(format_date($expense['expense_date'])) ?></td>
                    <td><?= \App\Helpers\StatusBadge::expense($expense['status']) ?></td>
                    <td class="text-right font-bold"><?= e(money((float) $expense['amount_aoa'])) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$chartData = [
    'evolution'  => $charts['evolution'],
    'category'   => $charts['category'],
    'department' => $charts['department'],
    'budget'     => $charts['budget'],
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

    new Chart(document.getElementById("chartEvolution"), {
        type: "line",
        data: { labels: DATA.evolution.labels, datasets: [{ label: "Despesas", data: DATA.evolution.data,
            borderColor: "#2563EB", backgroundColor: "rgba(37,99,235,.12)", fill: true, tension: .4, borderWidth: 2.5,
            pointRadius: 3, pointBackgroundColor: "#2563EB" }]},
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false },
            tooltip: { callbacks: { label: (c) => fmt(c.parsed.y) } } },
            scales: { x: { grid: { display: false } }, y: { grid, ticks: { callback: (v) => (v/1000)+"k" } } } }
    });

    new Chart(document.getElementById("chartCategory"), {
        type: "doughnut",
        data: { labels: DATA.category.labels, datasets: [{ data: DATA.category.data,
            backgroundColor: DATA.category.colors.length ? DATA.category.colors : theme.palette, borderWidth: 0 }]},
        options: { responsive: true, maintainAspectRatio: false, cutout: "62%",
            plugins: { legend: { position: "right", labels: { boxWidth: 10, padding: 12 } },
                tooltip: { callbacks: { label: (c) => c.label + ": " + fmt(c.parsed) } } } }
    });

    new Chart(document.getElementById("chartDepartment"), {
        type: "bar",
        data: { labels: DATA.department.labels, datasets: [{ data: DATA.department.data, backgroundColor: "#7C3AED", borderRadius: 6 }]},
        options: { indexAxis: "y", responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false },
            tooltip: { callbacks: { label: (c) => fmt(c.parsed.x) } } },
            scales: { x: { grid, ticks: { callback: (v) => (v/1000)+"k" } }, y: { grid: { display: false } } } }
    });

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

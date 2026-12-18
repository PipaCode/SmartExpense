<?php
/**
 * Versão imprimível do relatório (exportação PDF via impressão do navegador).
 * @var string $title @var string $dimLabel @var string $dimension
 * @var array{date_from:string,date_to:string,label:string} $range
 * @var array<string,mixed> $metrics
 * @var array<int,array{label:string,total:float,count:int,color:?string}> $breakdown
 * @var array<int,array<string,mixed>> $expenses
 * @var string $generatedAt
 */
$company = \App\Models\Setting::get('company_name', 'SmartExpense');
$breakdownTotal = array_sum(array_column($breakdown, 'total'));
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title><?= e($title) ?> · <?= e($company) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #1e293b; margin: 32px; font-size: 12px; }
        h1 { font-size: 20px; margin: 0 0 4px; color: #14213D; }
        h2 { font-size: 14px; margin: 24px 0 8px; color: #14213D; border-bottom: 2px solid #2563EB; padding-bottom: 4px; }
        .meta { color: #64748B; margin-bottom: 16px; }
        .brand { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 3px solid #14213D; padding-bottom: 12px; margin-bottom: 16px; }
        .brand small { color: #64748B; }
        .cards { display: flex; flex-wrap: wrap; gap: 10px; margin: 12px 0; }
        .card { flex: 1 1 160px; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 12px; }
        .card .label { color: #64748B; font-size: 10px; text-transform: uppercase; letter-spacing: .04em; }
        .card .value { font-size: 15px; font-weight: bold; margin-top: 4px; color: #14213D; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #e2e8f0; padding: 6px 8px; text-align: left; }
        th { background: #14213D; color: #fff; font-size: 11px; }
        td.right, th.right { text-align: right; }
        tbody tr:nth-child(even) { background: #f8fafc; }
        .footer { margin-top: 24px; color: #94A3B8; font-size: 10px; text-align: center; }
        @media print {
            body { margin: 12mm; }
            .no-print { display: none; }
            h2 { page-break-after: avoid; }
            tr { page-break-inside: avoid; }
        }
        .no-print { text-align: right; margin-bottom: 12px; }
        .btn { background: #2563EB; color: #fff; border: 0; border-radius: 6px; padding: 8px 16px; cursor: pointer; font-size: 12px; }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print"><button class="btn" onclick="window.print()">Imprimir / Guardar PDF</button></div>

    <div class="brand">
        <div>
            <h1><?= e($company) ?></h1>
            <small>Gestão Inteligente de Despesas</small>
        </div>
        <div style="text-align:right;">
            <strong><?= e($title) ?></strong><br>
            <small><?= e($dimLabel ?: 'Relatório Geral') ?></small>
        </div>
    </div>
    <div class="meta">
        Período: <strong><?= e(format_date($range['date_from'])) ?> — <?= e(format_date($range['date_to'])) ?></strong>
        &nbsp;·&nbsp; Gerado em <?= e($generatedAt) ?> por <?= e(auth()->user()['name'] ?? '—') ?>
    </div>

    <div class="cards">
        <div class="card"><div class="label">Total de Despesas</div><div class="value"><?= e(money($metrics['total'])) ?></div></div>
        <div class="card"><div class="label">No Período</div><div class="value"><?= e(money($metrics['period_total'])) ?></div></div>
        <div class="card"><div class="label">Receitas</div><div class="value"><?= e(money($metrics['incomes'])) ?></div></div>
        <div class="card"><div class="label">Pendentes</div><div class="value"><?= e(money($metrics['pending'])) ?></div></div>
        <div class="card"><div class="label">Aprovadas</div><div class="value"><?= e(money($metrics['approved'])) ?></div></div>
        <div class="card"><div class="label">Rejeitadas</div><div class="value"><?= e(money($metrics['rejected'])) ?></div></div>
    </div>

    <?php if ($breakdown !== []): ?>
        <h2><?= e($dimLabel) ?></h2>
        <table>
            <thead><tr><th>Descrição</th><th class="right">Nº</th><th class="right">Total</th><th class="right">Peso</th></tr></thead>
            <tbody>
            <?php foreach ($breakdown as $row): $pct = $breakdownTotal > 0 ? ($row['total'] / $breakdownTotal) * 100 : 0; ?>
                <tr>
                    <td><?= e($row['label']) ?></td>
                    <td class="right"><?= (int) $row['count'] ?></td>
                    <td class="right"><?= e(money($row['total'])) ?></td>
                    <td class="right"><?= number_format($pct, 1, ',', '.') ?>%</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2>Detalhe das Despesas (<?= count($expenses) ?>)</h2>
    <table>
        <thead>
            <tr>
                <th>Código</th><th>Descrição</th><th>Categoria</th><th>Departamento</th>
                <th>Data</th><th>Estado</th><th class="right">Valor</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($expenses === []): ?>
            <tr><td colspan="7" style="text-align:center;color:#94A3B8;">Sem registos para os filtros selecionados.</td></tr>
        <?php else: foreach ($expenses as $expense): ?>
            <tr>
                <td><?= e($expense['code']) ?></td>
                <td><?= e(mb_strimwidth($expense['description'], 0, 50, '…')) ?></td>
                <td><?= e($expense['category_name'] ?? '—') ?></td>
                <td><?= e($expense['department_name'] ?? '—') ?></td>
                <td><?= e(format_date($expense['expense_date'])) ?></td>
                <td><?= e(\App\Models\Expense::statusLabel($expense['status'])) ?></td>
                <td class="right"><?= e(money((float) $expense['amount_aoa'])) ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <div class="footer"><?= e($company) ?> · Relatório gerado automaticamente pelo SmartExpense</div>
</body>
</html>

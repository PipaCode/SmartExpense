<?php
/**
 * Detalhe do fornecedor.
 * @var array<string,mixed> $supplier
 * @var array<string,mixed> $totals
 * @var array<int,array<string,mixed>> $expenses
 */
?>
<div class="grid grid--3 mb-4">
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Total Gasto</div><div class="kpi__value" style="font-size:20px;"><?= e(money((float) $totals['total_spent'])) ?></div></div><div class="kpi__icon blue"><i class="fa-solid fa-coins"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Total Pago</div><div class="kpi__value" style="font-size:20px;"><?= e(money((float) $totals['total_paid'])) ?></div></div><div class="kpi__icon green"><i class="fa-solid fa-money-bill-wave"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Nº de Despesas</div><div class="kpi__value"><?= (int) $totals['expenses_count'] ?></div></div><div class="kpi__icon amber"><i class="fa-solid fa-receipt"></i></div></div>
    </div>
</div>

<div class="grid grid--3" style="align-items:start;">
    <div class="card">
        <div class="card__header"><h3><i class="fa-solid fa-circle-info"></i> Informação</h3><?= \App\Helpers\StatusBadge::active($supplier['status']) ?></div>
        <div class="card__body" style="display:grid;gap:12px;">
            <div><div class="kpi__label">NIF</div><div><?= e($supplier['nif'] ?: '—') ?></div></div>
            <div><div class="kpi__label">Contacto</div><div><?= e($supplier['contact_name'] ?: '—') ?></div></div>
            <div><div class="kpi__label">Telefone</div><div><?= e($supplier['phone'] ?: '—') ?></div></div>
            <div><div class="kpi__label">Email</div><div><?= e($supplier['email'] ?: '—') ?></div></div>
            <div><div class="kpi__label">Endereço</div><div><?= e($supplier['address'] ?: '—') ?></div></div>
            <div><div class="kpi__label">Tipo de serviço</div><div><?= e($supplier['service_type'] ?: '—') ?></div></div>
        </div>
    </div>

    <div class="card" style="grid-column:span 2;">
        <div class="card__header"><h3><i class="fa-solid fa-clock-rotate-left"></i> Histórico de Despesas</h3><p><?= count($expenses) ?></p></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Código</th><th>Descrição</th><th>Categoria</th><th>Data</th><th>Estado</th><th class="text-right">Valor</th></tr></thead>
                <tbody>
                <?php if ($expenses === []): ?>
                    <tr><td colspan="6"><div class="table-empty"><i class="fa-regular fa-folder-open"></i> Sem despesas registadas para este fornecedor.</div></td></tr>
                <?php else: foreach ($expenses as $e): ?>
                    <tr>
                        <td><a href="<?= e(url('expenses/' . $e['id'])) ?>" class="font-bold"><?= e($e['code']) ?></a></td>
                        <td><?= e(mb_strimwidth($e['description'], 0, 40, '…')) ?></td>
                        <td><?= e($e['category_name'] ?? '—') ?></td>
                        <td><?= e(format_date($e['expense_date'])) ?></td>
                        <td><?= \App\Helpers\StatusBadge::expense($e['status']) ?></td>
                        <td class="text-right font-bold"><?= e(money((float) $e['amount_aoa'])) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

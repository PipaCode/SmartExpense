<?php
/**
 * Lista de despesas aguardando aprovação.
 * @var array<int,array{expense:array<string,mixed>,level:int,can_decide:bool}> $items
 * @var bool $onlyMine
 * @var float $myTotal
 * @var float $allTotal
 * @var int $pendingCount
 */
$mineCount = 0;
foreach ($items as $it) { if ($it['can_decide']) { $mineCount++; } }
?>
<div class="grid grid--4 mb-4">
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Despesas Pendentes</div><div class="kpi__value" style="font-size:22px;"><?= (int) $pendingCount ?></div></div><div class="kpi__icon amber"><i class="fa-solid fa-hourglass-half"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Aguardando a minha decisão</div><div class="kpi__value" style="font-size:22px;"><?= (int) $mineCount ?></div></div><div class="kpi__icon blue"><i class="fa-solid fa-user-check"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Valor por decidir (meu)</div><div class="kpi__value" style="font-size:20px;"><?= e(money($myTotal)) ?></div></div><div class="kpi__icon blue"><i class="fa-solid fa-sack-dollar"></i></div></div>
    </div>
    <div class="kpi">
        <div class="kpi__top"><div><div class="kpi__label">Valor total pendente</div><div class="kpi__value" style="font-size:20px;"><?= e(money($allTotal)) ?></div></div><div class="kpi__icon amber"><i class="fa-solid fa-coins"></i></div></div>
    </div>
</div>

<?php if (can('expenses.view_all')): ?>
<div class="mb-3 filter-pills">
    <a class="pill <?= $onlyMine ? 'active' : '' ?>" href="<?= e(url('approvals?scope=mine')) ?>"><i class="fa-solid fa-user-check"></i> Aguardando a minha decisão</a>
    <a class="pill <?= !$onlyMine ? 'active' : '' ?>" href="<?= e(url('approvals?scope=all')) ?>"><i class="fa-solid fa-list"></i> Todas as pendentes</a>
</div>
<?php endif; ?>

<div class="card">
    <div class="card__header">
        <div><h3>Despesas para Aprovação</h3><p><?= count($items) ?> resultado(s)</p></div>
    </div>
    <div class="table-wrap">
        <table class="data-table js-table">
            <thead>
                <tr>
                    <th data-sort="0">Código</th>
                    <th>Descrição</th>
                    <th>Responsável</th>
                    <th>Departamento</th>
                    <th data-sort="4">Data</th>
                    <th>Nível</th>
                    <th data-sort="6" class="text-right">Valor (AOA)</th>
                    <th class="text-right">Acções</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($items === []): ?>
                <tr class="no-filter"><td colspan="8"><div class="table-empty"><i class="fa-solid fa-stamp"></i> Não existem despesas aguardando decisão.</div></td></tr>
            <?php else: foreach ($items as $it): $expense = $it['expense']; $eid = (int) $expense['id']; ?>
                <tr>
                    <td><a href="<?= e(url('expenses/' . $eid)) ?>" class="font-bold"><?= e($expense['code']) ?></a></td>
                    <td><?= e(mb_strimwidth($expense['description'], 0, 40, '…')) ?></td>
                    <td><?= e($expense['user_name'] ?? '—') ?></td>
                    <td><?= e($expense['department_name'] ?? '—') ?></td>
                    <td><?= e(format_date($expense['expense_date'])) ?></td>
                    <td><span class="badge badge--gray">Nível <?= (int) $it['level'] ?></span></td>
                    <td class="text-right font-bold"><?= e(money((float) $expense['amount_aoa'])) ?></td>
                    <td class="text-right">
                        <div class="flex gap-1 justify-end">
                            <a href="<?= e(url('expenses/' . $eid)) ?>" class="btn btn--ghost btn--icon" title="Ver detalhe"><i class="fa-solid fa-eye"></i></a>
                            <?php if ($it['can_decide']): ?>
                                <form action="<?= e(url('approvals/' . $eid . '/approve')) ?>" method="post" data-confirm="Aprovar esta despesa?">
                                    <?= csrf_field() ?>
                                    <button class="btn btn--success btn--icon" title="Aprovar"><i class="fa-solid fa-check"></i></button>
                                </form>
                                <button class="btn btn--danger btn--icon" title="Rejeitar" data-modal-open="rejectModal-<?= $eid ?>"><i class="fa-solid fa-xmark"></i></button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php foreach ($items as $it): if (!$it['can_decide']) continue; $eid = (int) $it['expense']['id']; ?>
<div class="modal-overlay" id="rejectModal-<?= $eid ?>">
    <div class="modal">
        <div class="modal__header"><h3>Rejeitar Despesa <?= e($it['expense']['code']) ?></h3><button class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
        <form action="<?= e(url('approvals/' . $eid . '/reject')) ?>" method="post">
            <?= csrf_field() ?>
            <div class="modal__body">
                <div class="field">
                    <label for="reason-<?= $eid ?>">Motivo da rejeição <span class="req">*</span></label>
                    <textarea id="reason-<?= $eid ?>" name="reason" required placeholder="Indique o motivo da rejeição..."></textarea>
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--ghost" data-modal-close>Cancelar</button>
                <button type="submit" class="btn btn--danger">Rejeitar despesa</button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

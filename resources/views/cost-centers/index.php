<?php
/**
 * Gestão de centros de custo.
 * @var array<int,array<string,mixed>> $costCenters
 * @var array<int,array<string,mixed>> $departments
 * @var array<int,array<string,mixed>> $managers
 * @var array<int,float> $spending
 */
$canManage = can('cost_centers.manage');
?>
<div class="flex justify-end mb-3">
    <?php if ($canManage): ?>
        <button class="btn btn--primary" data-modal-open="newCostCenterModal"><i class="fa-solid fa-plus"></i> Novo Centro de Custo</button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card__header"><div><h3>Centros de Custo</h3><p><?= count($costCenters) ?> registo(s)</p></div></div>
    <div class="table-wrap">
        <table class="data-table js-table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Código</th>
                    <th>Departamento</th>
                    <th>Responsável</th>
                    <th class="text-right">Limite</th>
                    <th class="text-right">Gasto</th>
                    <th style="min-width:130px;">Execução</th>
                    <th>Estado</th>
                    <?php if ($canManage): ?><th class="text-right">Acções</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php if ($costCenters === []): ?>
                <tr class="no-filter"><td colspan="9"><div class="table-empty"><i class="fa-solid fa-diagram-project"></i> Nenhum centro de custo configurado.</div></td></tr>
            <?php else: foreach ($costCenters as $cc): ?>
                <?php
                $limit = (float) $cc['budget_limit'];
                $spent = $spending[(int) $cc['id']] ?? 0.0;
                $pct = $limit > 0 ? min(100, ($spent / $limit) * 100) : 0;
                $tone = $pct >= 100 ? 'red' : ($pct >= 85 ? 'amber' : 'green');
                ?>
                <tr>
                    <td><strong><?= e($cc['name']) ?></strong></td>
                    <td><span class="badge badge--gray"><?= e($cc['code']) ?></span></td>
                    <td><?= e($cc['department_name'] ?? '—') ?></td>
                    <td><?= e($cc['manager_name'] ?? '—') ?></td>
                    <td class="text-right"><?= e(money($limit)) ?></td>
                    <td class="text-right font-bold"><?= e(money($spent)) ?></td>
                    <td>
                        <div class="flex items-center gap-1">
                            <div class="progress" style="flex:1;"><div class="progress__bar <?= e($tone) ?>" style="width:<?= number_format($pct, 1, '.', '') ?>%"></div></div>
                            <span class="text-sm text-muted" style="min-width:38px;"><?= number_format($pct, 0) ?>%</span>
                        </div>
                    </td>
                    <td><?= \App\Helpers\StatusBadge::active($cc['status']) ?></td>
                    <?php if ($canManage): ?>
                        <td class="text-right">
                            <div class="flex gap-1 justify-end">
                                <button class="btn btn--ghost btn--icon" data-modal-open="editCostCenter<?= (int) $cc['id'] ?>" title="Editar"><i class="fa-solid fa-pen"></i></button>
                                <form method="post" action="<?= e(url('cost-centers/' . $cc['id'] . '/delete')) ?>" data-confirm="Eliminar o centro de custo <?= e($cc['name']) ?>?">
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
    <div class="modal-overlay" id="newCostCenterModal">
        <div class="modal">
            <form method="post" action="<?= e(url('cost-centers')) ?>">
                <?= csrf_field() ?>
                <div class="modal__header"><h3>Novo Centro de Custo</h3><button type="button" class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
                <div class="modal__body"><?php $costCenter = null; require BASE_PATH . '/resources/views/cost-centers/_fields.php'; ?></div>
                <div class="modal__footer"><button type="button" class="btn btn--ghost" data-modal-close>Cancelar</button><button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Criar</button></div>
            </form>
        </div>
    </div>

    <?php foreach ($costCenters as $cc): ?>
        <div class="modal-overlay" id="editCostCenter<?= (int) $cc['id'] ?>">
            <div class="modal">
                <form method="post" action="<?= e(url('cost-centers/' . $cc['id'])) ?>">
                    <?= csrf_field() ?>
                    <div class="modal__header"><h3>Editar Centro de Custo</h3><button type="button" class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
                    <div class="modal__body"><?php $costCenter = $cc; require BASE_PATH . '/resources/views/cost-centers/_fields.php'; ?></div>
                    <div class="modal__footer"><button type="button" class="btn btn--ghost" data-modal-close>Cancelar</button><button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Guardar</button></div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

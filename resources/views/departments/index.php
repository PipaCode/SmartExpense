<?php
/**
 * Gestão de departamentos.
 * @var array<int,array<string,mixed>> $departments
 * @var array<int,array<string,mixed>> $managers
 * @var array<int,array<string,mixed>> $parents
 */
$canManage = can('departments.manage');
$nameById = [];
foreach ($departments as $d) { $nameById[(int) $d['id']] = $d['name']; }
?>
<div class="flex justify-end mb-3">
    <?php if ($canManage): ?>
        <button class="btn btn--primary" data-modal-open="newDepartmentModal"><i class="fa-solid fa-plus"></i> Novo Departamento</button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card__header"><div><h3>Departamentos</h3><p><?= count($departments) ?> registo(s)</p></div></div>
    <div class="table-wrap">
        <table class="data-table js-table">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>Código</th>
                    <th>Ascendente</th>
                    <th>Responsável</th>
                    <th class="text-center">Utilizadores</th>
                    <th>Estado</th>
                    <?php if ($canManage): ?><th class="text-right">Acções</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php if ($departments === []): ?>
                <tr class="no-filter"><td colspan="7"><div class="table-empty"><i class="fa-solid fa-sitemap"></i> Nenhum departamento configurado.</div></td></tr>
            <?php else: foreach ($departments as $d): ?>
                <tr>
                    <td><strong><?= e($d['name']) ?></strong><?php if ($d['description']): ?><div class="text-sm text-muted"><?= e($d['description']) ?></div><?php endif; ?></td>
                    <td><span class="badge badge--gray"><?= e($d['code']) ?></span></td>
                    <td><?= e($d['parent_id'] ? ($nameById[(int) $d['parent_id']] ?? '—') : '—') ?></td>
                    <td><?= e($d['manager_name'] ?? '—') ?></td>
                    <td class="text-center"><?= (int) $d['users_count'] ?></td>
                    <td><?= \App\Helpers\StatusBadge::active($d['status']) ?></td>
                    <?php if ($canManage): ?>
                        <td class="text-right">
                            <div class="flex gap-1 justify-end">
                                <button class="btn btn--ghost btn--icon" data-modal-open="editDepartment<?= (int) $d['id'] ?>" title="Editar"><i class="fa-solid fa-pen"></i></button>
                                <form method="post" action="<?= e(url('departments/' . $d['id'] . '/delete')) ?>" data-confirm="Eliminar o departamento <?= e($d['name']) ?>?">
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
    <div class="modal-overlay" id="newDepartmentModal">
        <div class="modal">
            <form method="post" action="<?= e(url('departments')) ?>">
                <?= csrf_field() ?>
                <div class="modal__header"><h3>Novo Departamento</h3><button type="button" class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
                <div class="modal__body"><?php $department = null; require BASE_PATH . '/resources/views/departments/_fields.php'; ?></div>
                <div class="modal__footer"><button type="button" class="btn btn--ghost" data-modal-close>Cancelar</button><button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Criar</button></div>
            </form>
        </div>
    </div>

    <?php foreach ($departments as $d): ?>
        <div class="modal-overlay" id="editDepartment<?= (int) $d['id'] ?>">
            <div class="modal">
                <form method="post" action="<?= e(url('departments/' . $d['id'])) ?>">
                    <?= csrf_field() ?>
                    <div class="modal__header"><h3>Editar Departamento</h3><button type="button" class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
                    <div class="modal__body"><?php $department = $d; require BASE_PATH . '/resources/views/departments/_fields.php'; ?></div>
                    <div class="modal__footer"><button type="button" class="btn btn--ghost" data-modal-close>Cancelar</button><button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Guardar</button></div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

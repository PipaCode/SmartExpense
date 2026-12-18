<?php
/**
 * Matriz de permissões de um perfil.
 * @var array<string,mixed> $role
 * @var array<string,array<int,array<string,mixed>>> $permissionGroups
 * @var array<string,string> $moduleLabels
 * @var array<int,int> $selected
 * @var bool $isSuperAdmin
 */
?>
<form method="post" action="<?= e(url('roles/' . $role['id'])) ?>">
    <?= csrf_field() ?>

    <div class="card mb-4">
        <div class="card__body flex justify-between items-center wrap gap-2">
            <div>
                <h3 style="font-size:16px;"><?= e($role['name']) ?></h3>
                <p class="text-sm text-muted"><?= e($role['description'] ?? '') ?></p>
            </div>
            <div class="flex gap-2">
                <button type="button" class="btn btn--ghost btn--sm" data-check-all="1"><i class="fa-solid fa-check-double"></i> Seleccionar tudo</button>
                <button type="button" class="btn btn--ghost btn--sm" data-check-all="0"><i class="fa-regular fa-square"></i> Limpar</button>
            </div>
        </div>
    </div>

    <div class="grid grid--3 mb-4">
        <?php foreach ($permissionGroups as $module => $perms): ?>
            <div class="card">
                <div class="card__header">
                    <h3><i class="fa-solid fa-layer-group"></i> <?= e($moduleLabels[$module] ?? ucfirst($module)) ?></h3>
                    <label class="checkbox"><input type="checkbox" data-module-toggle="<?= e($module) ?>"> Todos</label>
                </div>
                <div class="card__body" style="display:grid;gap:10px;">
                    <?php foreach ($perms as $perm): ?>
                        <label class="checkbox" style="justify-content:flex-start;">
                            <input type="checkbox" name="permissions[]" value="<?= (int) $perm['id'] ?>"
                                   data-module="<?= e($module) ?>"
                                   <?= in_array((int) $perm['id'], $selected, true) ? 'checked' : '' ?>>
                            <span>
                                <strong style="color:var(--text);"><?= e($perm['name']) ?></strong>
                                <span class="text-sm text-muted" style="display:block;"><?= e($perm['slug']) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="flex gap-2 justify-end mb-4">
        <a href="<?= e(url('roles')) ?>" class="btn btn--ghost">Cancelar</a>
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Guardar permissões</button>
    </div>
</form>

<?php
$pageScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-module-toggle]').forEach(function (box) {
        box.addEventListener('change', function () {
            var module = box.dataset.moduleToggle;
            document.querySelectorAll('input[data-module="' + module + '"]').forEach(function (cb) {
                cb.checked = box.checked;
            });
        });
    });
    document.querySelectorAll('[data-check-all]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var state = btn.dataset.checkAll === '1';
            document.querySelectorAll('input[name="permissions[]"]').forEach(function (cb) { cb.checked = state; });
            document.querySelectorAll('[data-module-toggle]').forEach(function (cb) { cb.checked = state; });
        });
    });
});
</script>
HTML;
?>

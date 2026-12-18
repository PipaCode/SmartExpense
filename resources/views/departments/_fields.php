<?php
/**
 * Campos do formulário de departamento.
 * @var array<string,mixed>|null $department
 * @var array<int,array<string,mixed>> $parents
 * @var array<int,array<string,mixed>> $managers
 */
$department ??= null;
$value = static function (string $key, mixed $default = '') use ($department): mixed {
    return $department[$key] ?? $default;
};
?>
<div class="form-grid">
    <div class="field">
        <label>Nome <span class="req">*</span></label>
        <input type="text" name="name" value="<?= e($value('name')) ?>" required maxlength="120">
    </div>
    <div class="field">
        <label>Código <span class="req">*</span></label>
        <input type="text" name="code" value="<?= e($value('code')) ?>" required maxlength="30" style="text-transform:uppercase;">
    </div>
    <div class="field">
        <label>Departamento ascendente</label>
        <select name="parent_id">
            <option value="">— Nenhum —</option>
            <?php foreach ($parents as $p): ?>
                <?php if ($department && (int) $p['id'] === (int) $department['id']) continue; ?>
                <option value="<?= (int) $p['id'] ?>" <?= (string) $value('parent_id') === (string) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>Responsável</label>
        <select name="manager_id">
            <option value="">— Não atribuído —</option>
            <?php foreach ($managers as $m): ?>
                <option value="<?= (int) $m['id'] ?>" <?= (string) $value('manager_id') === (string) $m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>Estado</label>
        <select name="status">
            <?php $st = (string) $value('status', 'active'); ?>
            <option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Activo</option>
            <option value="inactive" <?= $st === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
        </select>
    </div>
    <div class="field field--full">
        <label>Descrição</label>
        <textarea name="description" maxlength="255"><?= e($value('description')) ?></textarea>
    </div>
</div>

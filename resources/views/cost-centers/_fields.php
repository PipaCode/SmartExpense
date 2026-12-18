<?php
/**
 * Campos do formulário de centro de custo.
 * @var array<string,mixed>|null $costCenter
 * @var array<int,array<string,mixed>> $departments
 * @var array<int,array<string,mixed>> $managers
 */
$costCenter ??= null;
$value = static function (string $key, mixed $default = '') use ($costCenter): mixed {
    return $costCenter[$key] ?? $default;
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
        <label>Departamento</label>
        <select name="department_id">
            <option value="">— Nenhum —</option>
            <?php foreach ($departments as $dep): ?>
                <option value="<?= (int) $dep['id'] ?>" <?= (string) $value('department_id') === (string) $dep['id'] ? 'selected' : '' ?>><?= e($dep['name']) ?></option>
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
        <label>Limite orçamental (AOA)</label>
        <input type="number" name="budget_limit" step="0.01" min="0" value="<?= e($value('budget_limit', '0')) ?>">
    </div>
    <div class="field">
        <label>Estado</label>
        <select name="status">
            <?php $st = (string) $value('status', 'active'); ?>
            <option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Activo</option>
            <option value="inactive" <?= $st === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
        </select>
    </div>
</div>

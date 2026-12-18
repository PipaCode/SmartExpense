<?php
/**
 * Campos do formulário de categoria (partilhado entre criar/editar).
 * @var array<string,mixed>|null $category
 * @var array<int,string> $icons
 */
$category ??= null;
$value = static function (string $key, mixed $default = '') use ($category): mixed {
    return $category[$key] ?? $default;
};
$_errors = \App\Core\Session::get('_errors', []);
?>
<div class="form-grid">
    <div class="field field--full">
        <label>Nome <span class="req">*</span></label>
        <input type="text" name="name" value="<?= e($value('name')) ?>" required maxlength="120">
        <?php if ($err = ($_errors['name'] ?? null)): ?><span class="error"><?= e($err) ?></span><?php endif; ?>
    </div>
    <div class="field">
        <label>Cor</label>
        <input type="color" name="color" value="<?= e($value('color', '#2563EB')) ?>" style="height:42px;padding:4px;">
    </div>
    <div class="field">
        <label>Ícone</label>
        <select name="icon">
            <?php $current = (string) $value('icon', 'wallet'); ?>
            <?php foreach ($icons as $icon): ?>
                <option value="<?= e($icon) ?>" <?= $current === $icon ? 'selected' : '' ?>><?= e($icon) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>Estado</label>
        <select name="status">
            <?php $st = (string) $value('status', 'active'); ?>
            <option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Activa</option>
            <option value="inactive" <?= $st === 'inactive' ? 'selected' : '' ?>>Inactiva</option>
        </select>
    </div>
    <div class="field field--full">
        <label>Descrição</label>
        <textarea name="description" maxlength="255"><?= e($value('description')) ?></textarea>
    </div>
</div>

<?php
/**
 * Campos do formulário de receita.
 * @var array<string,mixed>|null $income
 * @var array<int,array<string,mixed>> $categories
 * @var array<int,array<string,mixed>> $departments
 * @var array<int,array<string,mixed>> $currencies
 */
$income ??= null;
$value = static function (string $key, mixed $default = '') use ($income): mixed {
    return $income[$key] ?? $default;
};
?>
<div class="form-grid">
    <div class="field field--full">
        <label>Descrição <span class="req">*</span></label>
        <input type="text" name="description" value="<?= e($value('description')) ?>" required maxlength="255">
    </div>
    <div class="field">
        <label>Valor <span class="req">*</span></label>
        <input type="number" step="0.01" min="0.01" name="amount" value="<?= e($value('amount')) ?>" required>
    </div>
    <div class="field">
        <label>Moeda</label>
        <select name="currency">
            <?php $cur = (string) $value('currency', 'AOA'); ?>
            <?php foreach ($currencies as $c): ?>
                <option value="<?= e($c['code']) ?>" <?= $cur === $c['code'] ? 'selected' : '' ?>><?= e($c['code']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>Data <span class="req">*</span></label>
        <input type="date" name="income_date" value="<?= e($value('income_date', date('Y-m-d'))) ?>" required>
    </div>
    <div class="field">
        <label>Categoria</label>
        <select name="category_id">
            <option value="">— Nenhuma —</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (string) $value('category_id') === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>Departamento</label>
        <select name="department_id">
            <option value="">— Nenhum —</option>
            <?php foreach ($departments as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= (string) $value('department_id') === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field field--full">
        <label>Origem / Fonte</label>
        <input type="text" name="source" value="<?= e($value('source')) ?>" maxlength="160" placeholder="Ex.: Venda de serviços, reembolso, financiamento...">
    </div>
    <div class="field field--full">
        <label>Observações</label>
        <textarea name="notes" maxlength="500"><?= e($value('notes')) ?></textarea>
    </div>
</div>

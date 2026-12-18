<?php
/**
 * Formulário de criação/edição de orçamento.
 * @var array<string,mixed>|null $budget
 * @var array<int,array<string,mixed>> $categories
 * @var array<int,float> $amounts
 * @var array<int,array<string,mixed>> $departments
 * @var array<int,array<string,mixed>> $costCenters
 */
$isEdit = $budget !== null;
$action = $isEdit ? url('budgets/' . $budget['id']) : url('budgets');
$value = static function (string $key, mixed $default = '') use ($budget) {
    return old($key, $budget[$key] ?? $default);
};
$oldAmounts = old('categories', $amounts);
if (!is_array($oldAmounts)) { $oldAmounts = []; }
$months = [1=>'Janeiro',2=>'Fevereiro',3=>'Março',4=>'Abril',5=>'Maio',6=>'Junho',7=>'Julho',8=>'Agosto',9=>'Setembro',10=>'Outubro',11=>'Novembro',12=>'Dezembro'];
$periodType = (string) $value('period_type', 'mensal');
?>
<form method="post" action="<?= e($action) ?>" class="grid grid--3" style="align-items:start;">
    <?= csrf_field() ?>
    <div style="grid-column: span 2;">
        <div class="card mb-4">
            <div class="card__header"><div><h3>Dados do Orçamento</h3></div></div>
            <div class="card__body">
                <div class="form-grid">
                    <div class="field field--full">
                        <label>Nome <span class="req">*</span></label>
                        <input type="text" name="name" value="<?= e($value('name')) ?>" required maxlength="160" placeholder="Ex.: Orçamento Operacional 2026">
                    </div>
                    <div class="field">
                        <label>Tipo de período <span class="req">*</span></label>
                        <select name="period_type" id="periodType">
                            <option value="mensal" <?= $periodType === 'mensal' ? 'selected' : '' ?>>Mensal</option>
                            <option value="anual" <?= $periodType === 'anual' ? 'selected' : '' ?>>Anual</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Ano <span class="req">*</span></label>
                        <input type="number" name="year" value="<?= e($value('year', date('Y'))) ?>" min="2000" max="2100" required>
                    </div>
                    <div class="field" id="monthField">
                        <label>Mês <span class="req">*</span></label>
                        <select name="month">
                            <?php $selMonth = (string) $value('month', date('n')); ?>
                            <?php foreach ($months as $num => $label): ?>
                                <option value="<?= $num ?>" <?= $selMonth === (string) $num ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Estado</label>
                        <?php $st = (string) $value('status', 'active'); ?>
                        <select name="status">
                            <option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Activo</option>
                            <option value="closed" <?= $st === 'closed' ? 'selected' : '' ?>>Fechado</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__header"><div><h3>Limites por Categoria</h3><p>Defina o valor máximo por categoria (opcional).</p></div></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Categoria</th><th class="text-right" style="width:200px;">Valor orçamentado (Kz)</th></tr></thead>
                    <tbody>
                    <?php if ($categories === []): ?>
                        <tr class="no-filter"><td colspan="2"><div class="table-empty">Nenhuma categoria activa.</div></td></tr>
                    <?php else: foreach ($categories as $cat): ?>
                        <tr>
                            <td><span class="tag-dot" style="background: <?= e($cat['color'] ?? '#94A3B8') ?>"></span> <?= e($cat['name']) ?></td>
                            <td><input type="number" step="0.01" min="0" name="categories[<?= (int) $cat['id'] ?>]" class="cat-amount" value="<?= isset($oldAmounts[(int) $cat['id']]) ? e((string) $oldAmounts[(int) $cat['id']]) : '' ?>" placeholder="0,00"></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div>
        <div class="card mb-4">
            <div class="card__header"><div><h3>Âmbito</h3></div></div>
            <div class="card__body">
                <div class="field mb-2">
                    <label>Departamento</label>
                    <select name="department_id">
                        <option value="">— Global —</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= (int) $d['id'] ?>" <?= (string) $value('department_id') === (string) $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Centro de custo</label>
                    <select name="cost_center_id">
                        <option value="">— Global —</option>
                        <?php foreach ($costCenters as $cc): ?>
                            <option value="<?= (int) $cc['id'] ?>" <?= (string) $value('cost_center_id') === (string) $cc['id'] ? 'selected' : '' ?>><?= e($cc['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card__header"><div><h3>Valor e Alertas</h3></div></div>
            <div class="card__body">
                <div class="field mb-2">
                    <label>Valor total orçamentado (Kz) <span class="req">*</span></label>
                    <input type="number" step="0.01" min="0" name="total_amount" id="totalAmount" value="<?= e($value('total_amount', '0')) ?>" required>
                </div>
                <div class="field mb-2">
                    <label>Soma das categorias</label>
                    <div class="font-bold" id="catSum">Kz 0,00</div>
                    <div class="text-sm text-muted" id="catDiff"></div>
                </div>
                <hr style="border:none;border-top:1px solid var(--border);margin:14px 0;">
                <label class="text-sm text-muted">Limiares de alerta (%)</label>
                <div class="form-grid mt-1">
                    <div class="field"><label>Nível 1</label><input type="number" name="alert_threshold_1" value="<?= e($value('alert_threshold_1', '70')) ?>" min="1" max="100"></div>
                    <div class="field"><label>Nível 2</label><input type="number" name="alert_threshold_2" value="<?= e($value('alert_threshold_2', '85')) ?>" min="1" max="100"></div>
                    <div class="field"><label>Nível 3</label><input type="number" name="alert_threshold_3" value="<?= e($value('alert_threshold_3', '100')) ?>" min="1" max="100"></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__body flex" style="flex-direction:column;gap:10px;">
                <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-floppy-disk"></i> <?= $isEdit ? 'Guardar alterações' : 'Criar orçamento' ?></button>
                <a href="<?= e(url('budgets')) ?>" class="btn btn--ghost btn--block">Cancelar</a>
            </div>
        </div>
    </div>
</form>

<script>
(function () {
    var periodType = document.getElementById('periodType');
    var monthField = document.getElementById('monthField');
    function toggleMonth() {
        if (!periodType || !monthField) return;
        monthField.style.display = periodType.value === 'mensal' ? '' : 'none';
    }
    if (periodType) periodType.addEventListener('change', toggleMonth);
    toggleMonth();

    var amounts = document.querySelectorAll('.cat-amount');
    var totalInput = document.getElementById('totalAmount');
    var sumLabel = document.getElementById('catSum');
    var diffLabel = document.getElementById('catDiff');
    function fmt(v) { return 'Kz ' + v.toLocaleString('pt-PT', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function recalc() {
        var sum = 0;
        amounts.forEach(function (i) { sum += parseFloat(i.value) || 0; });
        if (sumLabel) sumLabel.textContent = fmt(sum);
        var total = parseFloat(totalInput && totalInput.value) || 0;
        if (diffLabel) {
            var diff = total - sum;
            diffLabel.textContent = Math.abs(diff) < 0.005 ? '' : (diff > 0 ? 'Falta alocar ' + fmt(diff) : 'Categorias excedem o total em ' + fmt(-diff));
            diffLabel.style.color = diff < -0.005 ? 'var(--red)' : 'var(--muted, #64748B)';
        }
    }
    amounts.forEach(function (i) { i.addEventListener('input', recalc); });
    if (totalInput) totalInput.addEventListener('input', recalc);
    recalc();
})();
</script>


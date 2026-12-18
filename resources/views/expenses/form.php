<?php
/**
 * Formulário de despesa (criar / editar).
 * @var array<string,mixed>|null $expense
 * @var array<int,array<string,mixed>> $attachments
 * @var array<int,array<string,mixed>> $categories
 * @var array<int,array<string,mixed>> $subcategories
 * @var array<int,array<string,mixed>> $departments
 * @var array<int,array<string,mixed>> $costCenters
 * @var array<int,array<string,mixed>> $paymentMethods
 * @var array<int,array<string,mixed>> $suppliers
 * @var array<int,array<string,mixed>> $currencies
 * @var string $defaultCurrency
 */
$isEdit = $expense !== null;
$action = $isEdit ? url('expenses/' . $expense['id']) : url('expenses');
$value = static fn (string $key, mixed $default = '') => e(old($key, $expense[$key] ?? $default));
?>
<form action="<?= e($action) ?>" method="post" enctype="multipart/form-data" data-validate id="expenseForm">
    <?= csrf_field() ?>

    <div class="grid grid--3">
        <div class="card" style="grid-column: span 2;">
            <div class="card__header"><div><h3>Informação da Despesa</h3><p>Dados principais do registo</p></div></div>
            <div class="card__body">
                <div class="form-grid">
                    <div class="field field--full">
                        <label for="description">Descrição <span class="req">*</span></label>
                        <input type="text" id="description" name="description" value="<?= $value('description') ?>" required placeholder="Ex.: Combustível equipa comercial">
                    </div>
                    <div class="field">
                        <label for="category_id">Categoria <span class="req">*</span></label>
                        <select id="category_id" name="category_id" required data-subcategories-target="#subcategory_id">
                            <option value="">Selecione...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= (string) old('category_id', $expense['category_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="subcategory_id">Subcategoria</label>
                        <select id="subcategory_id" name="subcategory_id" data-selected="<?= e((string) old('subcategory_id', $expense['subcategory_id'] ?? '')) ?>">
                            <option value="">— Sem subcategoria —</option>
                            <?php foreach ($subcategories as $sub): ?>
                                <option value="<?= (int) $sub['id'] ?>" data-category="<?= (int) $sub['category_id'] ?>" <?= (string) old('subcategory_id', $expense['subcategory_id'] ?? '') === (string) $sub['id'] ? 'selected' : '' ?>><?= e($sub['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="amount">Valor <span class="req">*</span></label>
                        <input type="number" id="amount" name="amount" step="0.01" min="0.01" value="<?= $value('amount') ?>" required placeholder="0,00">
                    </div>
                    <div class="field">
                        <label for="currency">Moeda <span class="req">*</span></label>
                        <select id="currency" name="currency" required>
                            <?php foreach ($currencies as $cur): ?>
                                <option value="<?= e($cur['code']) ?>" <?= (string) old('currency', $expense['currency'] ?? $defaultCurrency) === (string) $cur['code'] ? 'selected' : '' ?>>
                                    <?= e($cur['code'] . ' — ' . $cur['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="expense_date">Data da Despesa <span class="req">*</span></label>
                        <input type="date" id="expense_date" name="expense_date" value="<?= $value('expense_date', date('Y-m-d')) ?>" required>
                    </div>
                    <div class="field">
                        <label for="department_id">Departamento</label>
                        <select id="department_id" name="department_id">
                            <option value="">— Nenhum —</option>
                            <?php foreach ($departments as $dep): ?>
                                <option value="<?= (int) $dep['id'] ?>" <?= (string) old('department_id', $expense['department_id'] ?? '') === (string) $dep['id'] ? 'selected' : '' ?>><?= e($dep['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="cost_center_id">Centro de Custo</label>
                        <select id="cost_center_id" name="cost_center_id">
                            <option value="">— Nenhum —</option>
                            <?php foreach ($costCenters as $cc): ?>
                                <option value="<?= (int) $cc['id'] ?>" <?= (string) old('cost_center_id', $expense['cost_center_id'] ?? '') === (string) $cc['id'] ? 'selected' : '' ?>><?= e($cc['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="payment_method_id">Método de Pagamento</label>
                        <select id="payment_method_id" name="payment_method_id">
                            <option value="">— Nenhum —</option>
                            <?php foreach ($paymentMethods as $pm): ?>
                                <option value="<?= (int) $pm['id'] ?>" <?= (string) old('payment_method_id', $expense['payment_method_id'] ?? '') === (string) $pm['id'] ? 'selected' : '' ?>><?= e($pm['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="supplier_id">Fornecedor</label>
                        <select id="supplier_id" name="supplier_id">
                            <option value="">— Nenhum —</option>
                            <?php foreach ($suppliers as $s): ?>
                                <option value="<?= (int) $s['id'] ?>" <?= (string) old('supplier_id', $expense['supplier_id'] ?? '') === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="invoice_number">Nº de Factura / Documento</label>
                        <input type="text" id="invoice_number" name="invoice_number" value="<?= $value('invoice_number') ?>" placeholder="Ex.: FT 2026/00123">
                    </div>
                    <div class="field field--full">
                        <label for="notes">Observações</label>
                        <textarea id="notes" name="notes" placeholder="Notas adicionais sobre esta despesa..."><?= $value('notes') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__header"><div><h3>Comprovativos</h3><p>Anexe facturas ou recibos</p></div></div>
            <div class="card__body">
                <div class="field">
                    <label for="attachments">Anexar ficheiros</label>
                    <input type="file" id="attachments" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.xls,.xlsx">
                    <span class="hint">PDF, JPG, PNG, WEBP, XLS/XLSX · até 5 MB por ficheiro.</span>
                </div>

                <?php if ($attachments !== []): ?>
                    <div class="section-title mt-3">Anexos actuais</div>
                    <?php foreach ($attachments as $att): ?>
                        <div class="flex justify-between items-center mb-2">
                            <a href="<?= e(url('expenses/' . $expense['id'] . '/attachment/' . $att['id'])) ?>" target="_blank" class="text-sm flex items-center gap-1">
                                <i class="fa-solid fa-paperclip"></i> <?= e(mb_strimwidth($att['original_name'], 0, 26, '…')) ?>
                            </a>
                            <button type="button" class="btn btn--ghost btn--icon" title="Remover"
                                    onclick="removeAttachment(<?= (int) $expense['id'] ?>, <?= (int) $att['id'] ?>)">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="card__footer">
                <div class="flex gap-2 justify-end">
                    <a href="<?= e($isEdit ? url('expenses/' . $expense['id']) : url('expenses')) ?>" class="btn btn--ghost">Cancelar</a>
                    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> <?= $isEdit ? 'Guardar alterações' : 'Registar despesa' ?></button>
                </div>
            </div>
        </div>
    </div>
</form>

<?php if ($isEdit): ?>
<form id="removeAttachmentForm" method="post" class="hidden"></form>
<script>
function removeAttachment(expenseId, attachmentId) {
    SmartExpense.confirm('Remover este anexo?').then(function (ok) {
        if (!ok) return;
        const form = document.getElementById('removeAttachmentForm');
        form.action = '<?= e(url('expenses')) ?>/' + expenseId + '/attachment/' + attachmentId + '/delete';
        const token = document.createElement('input');
        token.type = 'hidden'; token.name = '_token'; token.value = '<?= e(csrf_token()) ?>';
        form.appendChild(token);
        form.submit();
    });
}
</script>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Filtrar subcategorias pela categoria seleccionada no carregamento inicial
    const category = document.getElementById('category_id');
    const sub = document.getElementById('subcategory_id');
    if (category && sub) {
        Array.from(sub.options).forEach(function (opt) {
            if (opt.dataset.category && opt.dataset.category !== category.value) opt.style.display = 'none';
        });
    }
});
</script>


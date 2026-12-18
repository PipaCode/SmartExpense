<?php
/**
 * Formulário de fornecedor.
 * @var array<string,mixed>|null $supplier
 */
$isEdit = $supplier !== null;
$action = $isEdit ? url('suppliers/' . $supplier['id']) : url('suppliers');
$val = static function (string $key, mixed $default = '') use ($supplier): mixed {
    $old = old($key, null);
    return $old !== null ? $old : ($supplier[$key] ?? $default);
};
$errors = \App\Core\Session::get('_errors', []);
?>
<form method="post" action="<?= e($action) ?>" data-validate>
    <?= csrf_field() ?>
    <div class="card">
        <div class="card__header"><h3><i class="fa-solid fa-truck-field"></i> Dados do Fornecedor</h3></div>
        <div class="card__body">
            <div class="form-grid">
                <div class="field">
                    <label>Denominação social <span class="req">*</span></label>
                    <input type="text" name="name" value="<?= e($val('name')) ?>" required maxlength="160">
                    <?php if ($err = ($errors['name'] ?? null)): ?><span class="error"><?= e($err) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label>NIF</label>
                    <input type="text" name="nif" value="<?= e($val('nif')) ?>" maxlength="30">
                    <?php if ($err = ($errors['nif'] ?? null)): ?><span class="error"><?= e($err) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label>Pessoa de contacto</label>
                    <input type="text" name="contact_name" value="<?= e($val('contact_name')) ?>" maxlength="120">
                </div>
                <div class="field">
                    <label>Telefone</label>
                    <input type="text" name="phone" value="<?= e($val('phone')) ?>" maxlength="30" placeholder="+244 ...">
                </div>
                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= e($val('email')) ?>" maxlength="180">
                    <?php if ($err = ($errors['email'] ?? null)): ?><span class="error"><?= e($err) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label>Tipo de serviço</label>
                    <input type="text" name="service_type" value="<?= e($val('service_type')) ?>" maxlength="120" placeholder="Combustível, TI, ...">
                </div>
                <div class="field field--full">
                    <label>Endereço</label>
                    <input type="text" name="address" value="<?= e($val('address')) ?>" maxlength="255">
                </div>
                <div class="field">
                    <label>Estado</label>
                    <select name="status">
                        <?php $st = (string) $val('status', 'active'); ?>
                        <option value="active" <?= $st === 'active' ? 'selected' : '' ?>>Activo</option>
                        <option value="inactive" <?= $st === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card__footer flex gap-2 justify-end">
            <a href="<?= e($isEdit ? url('suppliers/' . $supplier['id']) : url('suppliers')) ?>" class="btn btn--ghost">Cancelar</a>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> <?= $isEdit ? 'Guardar alterações' : 'Criar fornecedor' ?></button>
        </div>
    </div>
</form>

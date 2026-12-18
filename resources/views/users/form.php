<?php
/**
 * Formulário de criação/edição de utilizador.
 * @var array<string,mixed>|null $user
 * @var array<int,array<string,mixed>> $roles
 * @var array<int,int> $selectedRoles
 * @var array<int,array<string,mixed>> $departments
 */
$isEdit = $user !== null;
$action = $isEdit ? url('users/' . $user['id']) : url('users');
$val = static function (string $key, mixed $default = '') use ($user): mixed {
    $old = old($key, null);
    if ($old !== null) {
        return $old;
    }
    return $user[$key] ?? $default;
};
?>
<form method="post" action="<?= e($action) ?>" data-validate class="grid grid--2" style="align-items:start;">
    <?= csrf_field() ?>

    <div class="card">
        <div class="card__header"><h3><i class="fa-solid fa-id-card"></i> Dados do Utilizador</h3></div>
        <div class="card__body">
            <div class="form-grid">
                <div class="field">
                    <label>Nome completo <span class="req">*</span></label>
                    <input type="text" name="name" value="<?= e($val('name')) ?>" required>
                    <?php if ($err = (\App\Core\Session::get('_errors')['name'] ?? null)): ?><span class="error"><?= e($err) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label>Nome de utilizador <span class="req">*</span></label>
                    <input type="text" name="username" value="<?= e($val('username')) ?>" required autocomplete="off">
                    <?php if ($err = (\App\Core\Session::get('_errors')['username'] ?? null)): ?><span class="error"><?= e($err) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label>Email <span class="req">*</span></label>
                    <input type="email" name="email" value="<?= e($val('email')) ?>" required>
                    <?php if ($err = (\App\Core\Session::get('_errors')['email'] ?? null)): ?><span class="error"><?= e($err) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label>Telefone</label>
                    <input type="text" name="phone" value="<?= e($val('phone')) ?>" placeholder="+244 ...">
                </div>
                <div class="field">
                    <label>Departamento</label>
                    <select name="department_id">
                        <option value="">— Sem departamento —</option>
                        <?php foreach ($departments as $dep): ?>
                            <option value="<?= (int) $dep['id'] ?>" <?= (string) $val('department_id') === (string) $dep['id'] ? 'selected' : '' ?>><?= e($dep['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Estado <span class="req">*</span></label>
                    <select name="status" required>
                        <?php foreach (['active' => 'Activo', 'inactive' => 'Inactivo', 'suspended' => 'Suspenso'] as $k => $lbl): ?>
                            <option value="<?= e($k) ?>" <?= $val('status', 'active') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="flex" style="flex-direction:column;gap:18px;">
        <div class="card">
            <div class="card__header"><h3><i class="fa-solid fa-user-shield"></i> Perfis e Permissões</h3></div>
            <div class="card__body">
                <p class="text-sm text-muted mb-2">Atribua um ou mais perfis. As permissões efectivas resultam da união dos perfis.</p>
                <div style="display:grid;gap:10px;">
                    <?php foreach ($roles as $role): ?>
                        <label class="checkbox" style="justify-content:flex-start;padding:9px 12px;border:1px solid var(--border);border-radius:10px;">
                            <input type="checkbox" name="roles[]" value="<?= (int) $role['id'] ?>" <?= in_array((int) $role['id'], $selectedRoles, true) ? 'checked' : '' ?>>
                            <span>
                                <strong style="color:var(--text);"><?= e($role['name']) ?></strong>
                                <span class="text-sm text-muted" style="display:block;"><?= e($role['description'] ?? '') ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__header"><h3><i class="fa-solid fa-key"></i> Segurança</h3></div>
            <div class="card__body">
                <?php if ($isEdit): ?>
                    <div class="alert alert--info mb-3"><i class="fa-solid fa-circle-info"></i><div>Preencha apenas se pretender redefinir a palavra-passe. O utilizador terá de a alterar no próximo acesso.</div></div>
                <?php else: ?>
                    <p class="text-sm text-muted mb-2">O utilizador será obrigado a alterar a palavra-passe no primeiro acesso.</p>
                <?php endif; ?>
                <div class="form-grid" style="grid-template-columns:1fr;">
                    <div class="field">
                        <label>Palavra-passe <?= $isEdit ? '' : '<span class="req">*</span>' ?></label>
                        <div class="input-group">
                            <input type="password" name="password" id="userPassword" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password">
                            <i class="fa-solid fa-eye toggle-pass" data-toggle-password="#userPassword"></i>
                        </div>
                        <span class="hint">Mínimo 8 caracteres, com maiúscula, minúscula, número e símbolo.</span>
                        <?php if ($err = (\App\Core\Session::get('_errors')['password'] ?? null)): ?><span class="error"><?= e($err) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label>Confirmar palavra-passe <?= $isEdit ? '' : '<span class="req">*</span>' ?></label>
                        <div class="input-group">
                            <input type="password" name="password_confirmation" id="userPassword2" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password">
                            <i class="fa-solid fa-eye toggle-pass" data-toggle-password="#userPassword2"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex gap-2 justify-end">
            <a href="<?= e($isEdit ? url('users/' . $user['id']) : url('users')) ?>" class="btn btn--ghost">Cancelar</a>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> <?= $isEdit ? 'Guardar alterações' : 'Criar utilizador' ?></button>
        </div>
    </div>
</form>

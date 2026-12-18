<?php
/**
 * Perfil do utilizador autenticado.
 * @var array<string,mixed> $user
 * @var array<string,mixed>|null $department
 * @var array<int,array<string,mixed>> $roles
 * @var array<int,string> $permissions
 * @var array<int,array<string,mixed>> $activity
 */
?>
<div class="grid grid--3" style="align-items:start;">
    <div class="flex" style="flex-direction:column;gap:18px;">
        <div class="card">
            <div class="card__body text-center">
                <div class="avatar" style="width:76px;height:76px;font-size:28px;margin:0 auto 14px;"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></div>
                <h3 style="font-size:17px;"><?= e($user['name']) ?></h3>
                <p class="text-muted text-sm mb-3">@<?= e($user['username']) ?></p>
                <div class="flex justify-center gap-1 wrap">
                    <?php foreach ($roles as $role): ?><span class="badge badge--blue"><?= e($role['name']) ?></span><?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__header"><h3><i class="fa-solid fa-shield-halved"></i> Segurança</h3></div>
            <div class="card__body" style="display:grid;gap:12px;">
                <div><div class="kpi__label">Último acesso</div><div><?= $user['last_login_at'] ? e(format_date($user['last_login_at'], 'd/m/Y H:i')) : '—' ?></div></div>
                <div><div class="kpi__label">Último IP</div><div><?= e($user['last_login_ip'] ?: '—') ?></div></div>
                <a href="<?= e(url('change-password')) ?>" class="btn btn--ghost btn--block"><i class="fa-solid fa-key"></i> Alterar palavra-passe</a>
            </div>
        </div>
    </div>

    <div class="flex" style="flex-direction:column;gap:18px;grid-column:span 2;">
        <div class="card">
            <div class="card__header"><h3><i class="fa-solid fa-user"></i> Dados Pessoais</h3></div>
            <div class="card__body">
                <form method="post" action="<?= e(url('profile')) ?>" data-validate>
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="field">
                            <label>Nome completo <span class="req">*</span></label>
                            <input type="text" name="name" value="<?= e(old('name', $user['name'])) ?>" required>
                        </div>
                        <div class="field">
                            <label>Email <span class="req">*</span></label>
                            <input type="email" name="email" value="<?= e(old('email', $user['email'])) ?>" required>
                            <?php if ($err = (\App\Core\Session::get('_errors')['email'] ?? null)): ?><span class="error"><?= e($err) ?></span><?php endif; ?>
                        </div>
                        <div class="field">
                            <label>Telefone</label>
                            <input type="text" name="phone" value="<?= e(old('phone', $user['phone'] ?? '')) ?>" placeholder="+244 ...">
                        </div>
                        <div class="field">
                            <label>Departamento</label>
                            <input type="text" value="<?= e($department['name'] ?? '—') ?>" disabled>
                            <span class="hint">O departamento é atribuído pelo administrador.</span>
                        </div>
                    </div>
                    <div class="flex justify-end mt-3">
                        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Guardar alterações</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="grid grid--2" style="align-items:start;">
            <div class="card">
                <div class="card__header"><h3><i class="fa-solid fa-key"></i> As minhas permissões</h3><p><?= count($permissions) ?></p></div>
                <div class="card__body">
                    <div class="flex gap-1 wrap">
                        <?php foreach ($permissions as $perm): ?><span class="badge badge--gray"><?= e($perm) ?></span><?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card__header"><h3><i class="fa-solid fa-clock-rotate-left"></i> Actividade recente</h3></div>
                <div class="card__body" style="display:grid;gap:12px;">
                    <?php if ($activity === []): ?>
                        <p class="text-muted text-sm">Sem actividade registada.</p>
                    <?php else: foreach ($activity as $log): ?>
                        <div class="flex justify-between items-center">
                            <div>
                                <span class="badge badge--blue"><?= e($log['action']) ?></span>
                                <span class="text-sm text-muted"><?= e($log['entity']) ?></span>
                            </div>
                            <span class="text-sm text-muted"><?= e(format_date($log['created_at'], 'd/m/Y H:i')) ?></span>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

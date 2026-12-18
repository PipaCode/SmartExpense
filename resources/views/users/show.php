<?php
/**
 * Detalhe do utilizador.
 * @var array<string,mixed> $user
 * @var array<int,array<string,mixed>> $roles
 * @var array<string,mixed>|null $department
 * @var array<int,array<string,mixed>> $activity
 * @var array<int,string> $permissions
 */
$isSelf = (int) $user['id'] === (int) auth()->id();
?>
<div class="grid grid--3" style="align-items:start;">
    <div class="flex" style="flex-direction:column;gap:18px;">
        <div class="card">
            <div class="card__body text-center">
                <div class="avatar" style="width:72px;height:72px;font-size:26px;margin:0 auto 14px;"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></div>
                <h3 style="font-size:17px;"><?= e($user['name']) ?></h3>
                <p class="text-muted text-sm mb-3">@<?= e($user['username']) ?></p>
                <div class="flex justify-center gap-1 wrap mb-3">
                    <span class="badge badge--<?= $user['status'] === 'active' ? 'green' : ($user['status'] === 'suspended' ? 'red' : 'gray') ?>"><?= e(ucfirst($user['status'])) ?></span>
                    <?php if ((int) $user['must_change_password'] === 1): ?><span class="badge badge--amber">Alterar palavra-passe</span><?php endif; ?>
                </div>
                <?php if (can('users.edit')): ?>
                    <div class="flex gap-2 justify-center wrap">
                        <form method="post" action="<?= e(url('users/' . $user['id'] . '/toggle')) ?>" data-confirm="Alterar o estado deste utilizador?" style="display:inline;">
                            <?= csrf_field() ?>
                            <button class="btn btn--ghost btn--sm" <?= $isSelf ? 'disabled' : '' ?>>
                                <i class="fa-solid fa-power-off"></i> <?= $user['status'] === 'active' ? 'Desactivar' : 'Activar' ?>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card__header"><h3>Informação</h3></div>
            <div class="card__body" style="display:grid;gap:12px;">
                <div><div class="kpi__label">Email</div><div><?= e($user['email']) ?></div></div>
                <div><div class="kpi__label">Telefone</div><div><?= e($user['phone'] ?: '—') ?></div></div>
                <div><div class="kpi__label">Departamento</div><div><?= e($department['name'] ?? '—') ?></div></div>
                <div><div class="kpi__label">Criado em</div><div><?= e(format_date($user['created_at'], 'd/m/Y H:i')) ?></div></div>
                <div><div class="kpi__label">Último acesso</div><div><?= $user['last_login_at'] ? e(format_date($user['last_login_at'], 'd/m/Y H:i')) : 'Nunca' ?></div></div>
                <div><div class="kpi__label">Último IP</div><div><?= e($user['last_login_ip'] ?: '—') ?></div></div>
            </div>
        </div>
    </div>

    <div class="flex" style="flex-direction:column;gap:18px;grid-column:span 2;">
        <div class="grid grid--2" style="align-items:start;">
            <div class="card">
                <div class="card__header"><h3><i class="fa-solid fa-user-shield"></i> Perfis</h3></div>
                <div class="card__body" style="display:grid;gap:10px;">
                    <?php if ($roles === []): ?>
                        <p class="text-muted text-sm">Nenhum perfil atribuído.</p>
                    <?php else: foreach ($roles as $role): ?>
                        <div style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;">
                            <strong><?= e($role['name']) ?></strong>
                            <div class="text-sm text-muted"><?= e($role['description'] ?? '') ?></div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card__header"><h3><i class="fa-solid fa-key"></i> Permissões Efectivas</h3><p><?= count($permissions) ?></p></div>
                <div class="card__body">
                    <?php if ($permissions === []): ?>
                        <p class="text-muted text-sm">Sem permissões.</p>
                    <?php else: ?>
                        <div class="flex gap-1 wrap">
                            <?php foreach ($permissions as $perm): ?><span class="badge badge--gray"><?= e($perm) ?></span><?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__header"><h3><i class="fa-solid fa-clock-rotate-left"></i> Actividade Recente</h3></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Acção</th><th>Registo</th><th>Data</th><th>IP</th></tr></thead>
                    <tbody>
                    <?php if ($activity === []): ?>
                        <tr><td colspan="4"><div class="table-empty"><i class="fa-regular fa-clock"></i> Sem actividade registada.</div></td></tr>
                    <?php else: foreach ($activity as $log): ?>
                        <tr>
                            <td><span class="badge badge--blue"><?= e($log['action']) ?></span></td>
                            <td><?= e($log['entity']) ?><?= $log['entity_id'] ? ' #' . e($log['entity_id']) : '' ?></td>
                            <td class="text-sm text-muted"><?= e(format_date($log['created_at'], 'd/m/Y H:i')) ?></td>
                            <td class="text-sm text-muted"><?= e($log['ip_address'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
/**
 * Lista de perfis (roles).
 * @var array<int,array<string,mixed>> $roles
 */
?>
<div class="card mb-4">
    <div class="card__body">
        <div class="alert alert--info">
            <i class="fa-solid fa-shield-halved"></i>
            <div>O perfil <strong>Super Administrador</strong> possui sempre acesso total e não pode ser editado. Os restantes perfis são configuráveis através da matriz de permissões.</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card__header">
        <div><h3>Perfis do Sistema</h3><p><?= count($roles) ?> perfil(is)</p></div>
    </div>
    <div class="table-wrap">
        <table class="data-table js-table">
            <thead>
                <tr>
                    <th>Perfil</th>
                    <th>Descrição</th>
                    <th class="text-center">Nível</th>
                    <th class="text-center">Utilizadores</th>
                    <th class="text-center">Permissões</th>
                    <th class="text-right">Acções</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($roles as $role): ?>
                <tr>
                    <td>
                        <strong><?= e($role['name']) ?></strong>
                        <?php if ((int) $role['is_system'] === 1): ?><span class="badge badge--gray">Sistema</span><?php endif; ?>
                        <div class="text-sm text-muted"><?= e($role['slug']) ?></div>
                    </td>
                    <td class="text-sm text-muted"><?= e($role['description'] ?? '—') ?></td>
                    <td class="text-center"><span class="badge badge--blue"><?= (int) $role['level'] ?></span></td>
                    <td class="text-center"><?= (int) $role['users_count'] ?></td>
                    <td class="text-center"><?= (int) $role['permissions_count'] ?></td>
                    <td class="text-right">
                        <?php if (can('roles.manage')): ?>
                            <?php if ($role['slug'] === 'super_admin'): ?>
                                <span class="text-sm text-muted">Acesso total</span>
                            <?php else: ?>
                                <a href="<?= e(url('roles/' . $role['id'] . '/edit')) ?>" class="btn btn--ghost btn--sm"><i class="fa-solid fa-sliders"></i> Permissões</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-sm text-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

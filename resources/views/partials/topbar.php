<?php
/**
 * Barra superior (topbar).
 * Espera $user (array|null) e $initials definidos no layout.
 */
use App\Models\Notification;

$user = $user ?? auth()->user();
$recent = $user ? Notification::forUser((int) $user['id'], 6) : [];
?>
<header class="topbar">
    <button class="topbar__toggle" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>

    <form class="topbar__search" action="<?= e(url('expenses')) ?>" method="get" role="search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="search" name="search" placeholder="Pesquisar despesas, código, factura..." value="<?= e($_GET['search'] ?? '') ?>" aria-label="Pesquisar">
    </form>

    <div class="topbar__actions">
        <button class="icon-btn" data-theme-toggle title="Alternar tema" aria-label="Alternar tema">
            <i class="fa-solid fa-circle-half-stroke"></i>
        </button>

        <div class="dropdown">
            <button class="icon-btn" data-dropdown title="Notificações" aria-label="Notificações">
                <i class="fa-regular fa-bell"></i>
                <span class="dot <?= $unread > 0 ? '' : 'hidden' ?>" data-notif-badge><?= $unread > 9 ? '9' : (int) $unread ?></span>
            </button>
            <div class="dropdown__menu" style="min-width:340px;">
                <div class="dropdown__header flex justify-between items-center">
                    <span>Notificações</span>
                    <?php if ($unread > 0): ?>
                        <a href="<?= e(url('notifications')) ?>" class="text-sm">Ver todas</a>
                    <?php endif; ?>
                </div>
                <?php if ($recent === []): ?>
                    <div class="text-center text-muted" style="padding:26px 12px;">
                        <i class="fa-regular fa-bell-slash" style="font-size:22px;opacity:.5;display:block;margin-bottom:8px;"></i>
                        Sem notificações
                    </div>
                <?php else: ?>
                    <?php foreach ($recent as $n): ?>
                        <a class="notif-item <?= (int) $n['is_read'] === 0 ? 'unread' : '' ?>" href="<?= e($n['link'] ?: url('notifications')) ?>">
                            <div class="notif-item__icon badge--blue"><i class="fa-solid fa-bell"></i></div>
                            <div class="notif-item__body">
                                <strong><?= e($n['title']) ?></strong>
                                <p><?= e($n['message']) ?></p>
                                <time><?= e(format_date($n['created_at'], 'd/m/Y H:i')) ?></time>
                            </div>
                        </a>
                    <?php endforeach; ?>
                    <a class="dropdown__item justify-center text-sm mt-1" href="<?= e(url('notifications')) ?>">Ver todas as notificações</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="dropdown">
            <div class="user-chip" data-dropdown>
                <div class="avatar"><?= e($initials ?: '?') ?></div>
                <div class="user-chip__meta">
                    <strong><?= e($user['name'] ?? 'Utilizador') ?></strong>
                    <span><?= e(ucfirst(str_replace('_', ' ', (string) ($user['username'] ?? '')))) ?></span>
                </div>
            </div>
            <div class="dropdown__menu">
                <div class="dropdown__header">
                    <strong><?= e($user['name'] ?? '') ?></strong>
                    <div class="text-sm text-muted"><?= e($user['email'] ?? '') ?></div>
                </div>
                <a class="dropdown__item" href="<?= e(url('profile')) ?>"><i class="fa-solid fa-user"></i> O meu perfil</a>
                <a class="dropdown__item" href="<?= e(url('change-password')) ?>"><i class="fa-solid fa-key"></i> Alterar palavra-passe</a>
                <a class="dropdown__item" href="<?= e(url('notifications')) ?>"><i class="fa-regular fa-bell"></i> Notificações</a>
                <form action="<?= e(url('logout')) ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="dropdown__item" style="color:var(--red);">
                        <i class="fa-solid fa-right-from-bracket"></i> Terminar sessão
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>

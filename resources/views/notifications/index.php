<?php
/**
 * Centro de notificações.
 * @var array<int,array<string,mixed>> $notifications
 * @var int $unreadCount @var int $total @var int $page @var int $pages
 */
$iconMap = [
    'expense_submitted' => ['blue', 'fa-paper-plane'],
    'expense_aprovada'  => ['green', 'fa-circle-check'],
    'expense_rejeitada' => ['red', 'fa-circle-xmark'],
    'budget_warning'    => ['amber', 'fa-triangle-exclamation'],
    'budget_exceeded'   => ['red', 'fa-gauge-high'],
];
?>
<div class="grid grid--3 mb-4">
    <div class="kpi"><div class="kpi__top"><div><div class="kpi__label">Total de Notificações</div><div class="kpi__value" style="font-size:22px;"><?= (int) $total ?></div></div><div class="kpi__icon blue"><i class="fa-regular fa-bell"></i></div></div></div>
    <div class="kpi"><div class="kpi__top"><div><div class="kpi__label">Não Lidas</div><div class="kpi__value" style="font-size:22px;"><?= (int) $unreadCount ?></div></div><div class="kpi__icon amber"><i class="fa-solid fa-bell"></i></div></div></div>
    <div class="kpi"><div class="kpi__top"><div><div class="kpi__label">Lidas</div><div class="kpi__value" style="font-size:22px;"><?= (int) ($total - $unreadCount) ?></div></div><div class="kpi__icon green"><i class="fa-solid fa-check-double"></i></div></div></div>
</div>

<div class="card">
    <div class="card__header">
        <div><h3>Notificações</h3><p><?= (int) $total ?> registo(s)</p></div>
        <?php if ($unreadCount > 0): ?>
            <form method="post" action="<?= e(url('notifications/read-all')) ?>" data-confirm="Marcar todas as notificações como lidas?">
                <?= csrf_field() ?>
                <button class="btn btn--ghost btn--sm"><i class="fa-solid fa-check-double"></i> Marcar todas como lidas</button>
            </form>
        <?php endif; ?>
    </div>
    <div class="card__body">
        <?php if ($notifications === []): ?>
            <div class="table-empty"><i class="fa-regular fa-bell-slash"></i> Sem notificações.</div>
        <?php else: foreach ($notifications as $n): [$tone, $icon] = $iconMap[$n['type']] ?? ['gray', 'fa-bell']; ?>
            <div class="notif-item <?= (int) $n['is_read'] === 0 ? 'unread' : '' ?>" style="display:flex;gap:12px;padding:14px 4px;border-bottom:1px solid var(--border);">
                <div class="notif-item__icon badge--<?= e($tone) ?>" style="width:40px;height:40px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="fa-solid <?= e($icon) ?>"></i>
                </div>
                <div style="flex:1;">
                    <div class="flex justify-between items-center gap-2">
                        <strong><?= e($n['title']) ?></strong>
                        <time class="text-sm text-muted"><?= e(format_date($n['created_at'], 'd/m/Y H:i')) ?></time>
                    </div>
                    <p class="text-sm" style="margin:4px 0 6px;"><?= e($n['message']) ?></p>
                    <div class="flex gap-1">
                        <?php if (!empty($n['link'])): ?>
                            <a href="<?= e($n['link']) ?>" class="btn btn--ghost btn--sm"><i class="fa-solid fa-arrow-right"></i> Abrir</a>
                        <?php endif; ?>
                        <?php if ((int) $n['is_read'] === 0): ?>
                            <form method="post" action="<?= e(url('notifications/' . $n['id'] . '/read')) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn--ghost btn--sm"><i class="fa-solid fa-check"></i> Marcar como lida</button>
                            </form>
                        <?php else: ?>
                            <span class="badge badge--gray"><i class="fa-solid fa-check"></i> Lida</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
    <?php if ($pages > 1): ?>
        <div class="card__footer flex justify-between items-center">
            <span class="text-sm text-muted">Página <?= (int) $page ?> de <?= (int) $pages ?></span>
            <div class="flex gap-1">
                <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?>
                    <a class="btn btn--sm <?= $p === $page ? 'btn--primary' : 'btn--ghost' ?>" href="<?= e(url('notifications?page=' . $p)) ?>"><?= $p ?></a>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

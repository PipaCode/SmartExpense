<?php
/**
 * Detalhe de uma despesa.
 * @var array<string,mixed> $expense
 * @var array<int,array<string,mixed>> $attachments
 * @var array<int,array<string,mixed>> $approvals
 * @var bool $canDecide
 */
$status = $expense['status'];
$owner = (int) $expense['user_id'] === (int) auth()->id();
?>
<div class="grid grid--3">
    <div style="grid-column: span 2;">
        <div class="card mb-4">
            <div class="card__header">
                <div>
                    <h3><?= e($expense['description']) ?></h3>
                    <p><?= e($expense['code']) ?> · registada em <?= e(format_date($expense['created_at'], 'd/m/Y H:i')) ?></p>
                </div>
                <?= \App\Helpers\StatusBadge::expense($status) ?>
            </div>
            <div class="card__body">
                <div class="grid grid--2">
                    <div><span class="text-sm text-muted">Valor (AOA)</span><div class="kpi__value" style="font-size:22px;"><?= e(money((float) $expense['amount_aoa'])) ?></div></div>
                    <div><span class="text-sm text-muted">Valor original</span><div class="font-bold"><?= e(number_format((float) $expense['amount'], 2, ',', '.')) ?> <?= e($expense['currency']) ?></div></div>
                </div>
                <div class="grid grid--3 mt-3">
                    <div><span class="text-sm text-muted">Categoria</span><div><span class="tag-dot" style="background: <?= e($expense['category_color'] ?? '#94A3B8') ?>"></span> <?= e($expense['category_name'] ?? '—') ?></div></div>
                    <div><span class="text-sm text-muted">Subcategoria</span><div><?= e($expense['subcategory_name'] ?? '—') ?></div></div>
                    <div><span class="text-sm text-muted">Data da despesa</span><div><?= e(format_date($expense['expense_date'])) ?></div></div>
                    <div><span class="text-sm text-muted">Departamento</span><div><?= e($expense['department_name'] ?? '—') ?></div></div>
                    <div><span class="text-sm text-muted">Centro de custo</span><div><?= e($expense['cost_center_name'] ?? '—') ?></div></div>
                    <div><span class="text-sm text-muted">Método de pagamento</span><div><?= e($expense['payment_method_name'] ?? '—') ?></div></div>
                    <div><span class="text-sm text-muted">Fornecedor</span><div><?= e($expense['supplier_name'] ?? '—') ?></div></div>
                    <div><span class="text-sm text-muted">Nº documento</span><div><?= e($expense['invoice_number'] ?? '—') ?></div></div>
                    <div><span class="text-sm text-muted">Responsável</span><div><?= e($expense['user_name'] ?? '—') ?></div></div>
                </div>
                <?php if (!empty($expense['notes'])): ?>
                    <hr style="border:none;border-top:1px solid var(--border);margin:18px 0;">
                    <span class="text-sm text-muted">Observações</span>
                    <p class="mt-1"><?= nl2br(e($expense['notes'])) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card__header"><div><h3>Histórico de Aprovação</h3></div></div>
            <div class="card__body">
                <?php if ($approvals === []): ?>
                    <div class="text-muted text-sm">Ainda não foi submetida para aprovação.</div>
                <?php else: foreach ($approvals as $ap): ?>
                    <div class="flex gap-2 items-center mb-3">
                        <div class="kpi__icon <?= $ap['decision'] === 'aprovada' ? 'green' : ($ap['decision'] === 'rejeitada' ? 'red' : 'amber') ?>" style="width:34px;height:34px;font-size:14px;">
                            <i class="fa-solid <?= $ap['decision'] === 'aprovada' ? 'fa-check' : ($ap['decision'] === 'rejeitada' ? 'fa-xmark' : 'fa-clock') ?>"></i>
                        </div>
                        <div>
                            <div class="text-sm font-bold">Nível <?= (int) $ap['level'] ?> — <?= e(ucfirst($ap['decision'])) ?></div>
                            <div class="text-sm text-muted">
                                <?= $ap['approver_name'] ? e($ap['approver_name']) : 'Aguardando decisão' ?>
                                <?= $ap['decided_at'] ? '· ' . e(format_date($ap['decided_at'], 'd/m/Y H:i')) : '' ?>
                            </div>
                            <?php if (!empty($ap['reason'])): ?><div class="text-sm" style="color:var(--red);">Motivo: <?= e($ap['reason']) ?></div><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <div>
        <div class="card mb-4">
            <div class="card__header"><div><h3>Comprovativos</h3></div></div>
            <div class="card__body">
                <?php if ($attachments === []): ?>
                    <div class="text-muted text-sm"><i class="fa-regular fa-file"></i> Sem comprovativos anexados.</div>
                <?php else: foreach ($attachments as $att): ?>
                    <a class="dropdown__item mb-1" href="<?= e(url('expenses/' . $expense['id'] . '/attachment/' . $att['id'])) ?>" target="_blank">
                        <i class="fa-solid fa-paperclip"></i>
                        <span class="text-sm"><?= e(mb_strimwidth($att['original_name'], 0, 24, '…')) ?></span>
                    </a>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card__header"><div><h3>Acções</h3></div></div>
            <div class="card__body flex" style="flex-direction:column;gap:10px;">
                <?php if (can('expenses.edit') && in_array($status, ['rascunho', 'rejeitada'], true) && ($owner || can('expenses.view_all'))): ?>
                    <form action="<?= e(url('expenses/' . $expense['id'] . '/submit')) ?>" method="post" data-confirm="Submeter esta despesa para aprovação?">
                        <?= csrf_field() ?>
                        <button class="btn btn--primary btn--block"><i class="fa-solid fa-paper-plane"></i> Submeter para aprovação</button>
                    </form>
                    <a href="<?= e(url('expenses/' . $expense['id'] . '/edit')) ?>" class="btn btn--ghost btn--block"><i class="fa-solid fa-pen"></i> Editar</a>
                <?php endif; ?>

                <?php if ($canDecide): ?>
                    <form action="<?= e(url('approvals/' . $expense['id'] . '/approve')) ?>" method="post" data-confirm="Aprovar esta despesa?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="return_to" value="expense">
                        <button class="btn btn--success btn--block"><i class="fa-solid fa-check"></i> Aprovar</button>
                    </form>
                    <button class="btn btn--danger btn--block" data-modal-open="rejectModal"><i class="fa-solid fa-xmark"></i> Rejeitar</button>
                <?php endif; ?>

                <?php if (can('expenses.approve') && $status === 'aprovada'): ?>
                    <form action="<?= e(url('expenses/' . $expense['id'] . '/pay')) ?>" method="post" data-confirm="Marcar como paga?">
                        <?= csrf_field() ?>
                        <button class="btn btn--primary btn--block"><i class="fa-solid fa-money-bill-wave"></i> Marcar como paga</button>
                    </form>
                <?php endif; ?>

                <?php if (can('expenses.create')): ?>
                    <form action="<?= e(url('expenses/' . $expense['id'] . '/duplicate')) ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn--ghost btn--block"><i class="fa-solid fa-copy"></i> Duplicar</button>
                    </form>
                <?php endif; ?>

                <?php if (can('expenses.delete') && $status !== 'paga'): ?>
                    <form action="<?= e(url('expenses/' . $expense['id'] . '/delete')) ?>" method="post" data-confirm="Eliminar esta despesa? Esta acção será registada na auditoria.">
                        <?= csrf_field() ?>
                        <button class="btn btn--ghost btn--block" style="color:var(--red);"><i class="fa-solid fa-trash"></i> Eliminar</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($canDecide): ?>
<div class="modal-overlay" id="rejectModal">
    <div class="modal">
        <div class="modal__header"><h3>Rejeitar Despesa</h3><button class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
        <form action="<?= e(url('approvals/' . $expense['id'] . '/reject')) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="return_to" value="expense">
            <div class="modal__body">
                <div class="field">
                    <label for="reason">Motivo da rejeição <span class="req">*</span></label>
                    <textarea id="reason" name="reason" required placeholder="Indique o motivo da rejeição..."></textarea>
                </div>
            </div>
            <div class="modal__footer">
                <button type="button" class="btn btn--ghost" data-modal-close>Cancelar</button>
                <button type="submit" class="btn btn--danger">Rejeitar despesa</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

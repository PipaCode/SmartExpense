<?php
/**
 * Histórico de auditoria.
 * @var array<int,array<string,mixed>> $logs
 * @var array<string,mixed> $filters
 * @var array<int,array<string,mixed>> $users
 * @var array<int,string> $entities @var array<int,string> $actions
 * @var int $page @var int $pages @var int $total
 */
$actionLabels = [
    'create' => ['Criado', 'green'], 'update' => ['Actualizado', 'blue'], 'delete' => ['Eliminado', 'red'],
    'submit' => ['Submetida', 'blue'], 'approve' => ['Aprovada', 'green'], 'reject' => ['Rejeitada', 'red'],
    'mark_paid' => ['Pago', 'purple'], 'cancel' => ['Cancelada', 'gray'], 'delete_attachment' => ['Anexo removido', 'red'],
    'login' => ['Início de sessão', 'blue'], 'logout' => ['Fim de sessão', 'gray'],
];
$pretty = static function (?string $json): string {
    if ($json === null || $json === '') { return '—'; }
    $data = json_decode($json, true);
    return $data === null ? $json : json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
};
?>
<div class="card mb-4">
    <div class="card__body">
        <form method="get" action="<?= e(url('audit')) ?>" class="filters">
            <div class="field">
                <label>Utilizador</label>
                <select name="user_id">
                    <option value="">Todos</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= (int) $u['id'] ?>" <?= (string) $filters['user_id'] === (string) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Entidade</label>
                <select name="entity">
                    <option value="">Todas</option>
                    <?php foreach ($entities as $entity): ?>
                        <option value="<?= e($entity) ?>" <?= $filters['entity'] === $entity ? 'selected' : '' ?>><?= e(ucfirst($entity)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Acção</label>
                <select name="action">
                    <option value="">Todas</option>
                    <?php foreach ($actions as $action): ?>
                        <option value="<?= e($action) ?>" <?= $filters['action'] === $action ? 'selected' : '' ?>><?= e($actionLabels[$action][0] ?? ucfirst($action)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label>De</label><input type="date" name="date_from" value="<?= e((string) $filters['date_from']) ?>"></div>
            <div class="field"><label>Até</label><input type="date" name="date_to" value="<?= e((string) $filters['date_to']) ?>"></div>
            <button class="btn btn--primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
            <a href="<?= e(url('audit')) ?>" class="btn btn--ghost"><i class="fa-solid fa-rotate-left"></i> Limpar</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card__header"><div><h3>Registo de Actividades</h3><p><?= (int) $total ?> resultado(s)</p></div></div>
    <div class="table-wrap">
        <table class="data-table js-table">
            <thead>
                <tr>
                    <th data-sort="0">Data / Hora</th>
                    <th>Utilizador</th>
                    <th>Acção</th>
                    <th>Entidade</th>
                    <th>ID</th>
                    <th>IP</th>
                    <th class="text-right">Detalhes</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($logs === []): ?>
                <tr class="no-filter"><td colspan="7"><div class="table-empty"><i class="fa-solid fa-clipboard-list"></i> Sem registos de auditoria.</div></td></tr>
            <?php else: foreach ($logs as $i => $log): [$label, $tone] = $actionLabels[$log['action']] ?? [ucfirst((string) $log['action']), 'gray']; ?>
                <tr>
                    <td class="text-sm"><?= e(format_date($log['created_at'], 'd/m/Y H:i:s')) ?></td>
                    <td><?= e($log['user_name'] ?? 'Sistema') ?></td>
                    <td><span class="badge badge--<?= e($tone) ?>"><?= e($label) ?></span></td>
                    <td><span class="badge badge--gray"><?= e($log['entity']) ?></span></td>
                    <td class="text-sm text-muted"><?= e($log['entity_id'] ?? '—') ?></td>
                    <td class="text-sm text-muted"><?= e($log['ip_address'] ?? '—') ?></td>
                    <td class="text-right">
                        <button class="btn btn--ghost btn--sm" data-modal-open="auditDetail<?= (int) $log['id'] ?>"><i class="fa-solid fa-magnifying-glass"></i> Ver</button>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <div class="card__footer flex justify-between items-center">
            <span class="text-sm text-muted">Página <?= (int) $page ?> de <?= (int) $pages ?></span>
            <div class="flex gap-1">
                <?php
                $qs = $_GET; unset($qs['page']);
                $baseQuery = http_build_query($qs);
                for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++):
                ?>
                    <a class="btn btn--sm <?= $p === $page ? 'btn--primary' : 'btn--ghost' ?>" href="<?= e(url('audit?' . ($baseQuery ? $baseQuery . '&' : '') . 'page=' . $p)) ?>"><?= $p ?></a>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php foreach ($logs as $log): ?>
<div class="modal-overlay" id="auditDetail<?= (int) $log['id'] ?>">
    <div class="modal">
        <div class="modal__header"><h3>Detalhe do Registo #<?= (int) $log['id'] ?></h3><button class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button></div>
        <div class="modal__body">
            <div class="grid grid--2 mb-3">
                <div><span class="text-sm text-muted">Acção</span><div class="font-bold"><?= e($actionLabels[$log['action']][0] ?? $log['action']) ?></div></div>
                <div><span class="text-sm text-muted">Entidade</span><div class="font-bold"><?= e($log['entity']) ?> #<?= e($log['entity_id'] ?? '—') ?></div></div>
                <div><span class="text-sm text-muted">Utilizador</span><div><?= e($log['user_name'] ?? 'Sistema') ?></div></div>
                <div><span class="text-sm text-muted">Data</span><div><?= e(format_date($log['created_at'], 'd/m/Y H:i:s')) ?></div></div>
            </div>
            <?php if (!empty($log['user_agent'])): ?>
                <span class="text-sm text-muted">User-Agent</span>
                <p class="text-sm mb-3" style="word-break:break-all;"><?= e($log['user_agent']) ?></p>
            <?php endif; ?>
            <div class="grid grid--2">
                <div>
                    <span class="text-sm text-muted">Valores anteriores</span>
                    <pre style="background:var(--surface-2,#F1F5F9);padding:10px;border-radius:8px;font-size:12px;overflow:auto;max-height:260px;"><?= e($pretty($log['old_values'] ?? null)) ?></pre>
                </div>
                <div>
                    <span class="text-sm text-muted">Valores posteriores</span>
                    <pre style="background:var(--surface-2,#F1F5F9);padding:10px;border-radius:8px;font-size:12px;overflow:auto;max-height:260px;"><?= e($pretty($log['new_values'] ?? null)) ?></pre>
                </div>
            </div>
        </div>
        <div class="modal__footer"><button type="button" class="btn btn--ghost" data-modal-close>Fechar</button></div>
    </div>
</div>
<?php endforeach; ?>

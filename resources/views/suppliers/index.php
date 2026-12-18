<?php
/**
 * Lista de fornecedores.
 * @var array<int,array<string,mixed>> $suppliers
 * @var array<string,mixed> $filters
 */
?>
<div class="card mb-4">
    <div class="card__body">
        <form method="get" action="<?= e(url('suppliers')) ?>" class="filters">
            <div class="field" style="flex:1;min-width:220px;">
                <label>Pesquisar</label>
                <input type="search" name="search" placeholder="Nome, NIF ou email..." value="<?= e($filters['search']) ?>">
            </div>
            <div class="field">
                <label>Estado</label>
                <select name="status">
                    <option value="">Todos</option>
                    <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Activo</option>
                    <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <button class="btn btn--primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
            <a href="<?= e(url('suppliers')) ?>" class="btn btn--ghost"><i class="fa-solid fa-rotate-left"></i> Limpar</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card__header"><div><h3>Fornecedores</h3><p><?= count($suppliers) ?> resultado(s)</p></div></div>
    <div class="table-wrap">
        <table class="data-table js-table">
            <thead>
                <tr>
                    <th>Fornecedor</th>
                    <th>NIF</th>
                    <th>Contacto</th>
                    <th>Tipo de Serviço</th>
                    <th class="text-center">Despesas</th>
                    <th class="text-right">Total Gasto</th>
                    <th>Estado</th>
                    <th class="text-right">Acções</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($suppliers === []): ?>
                <tr class="no-filter"><td colspan="8"><div class="table-empty"><i class="fa-solid fa-truck-field"></i> Nenhum fornecedor encontrado.</div></td></tr>
            <?php else: foreach ($suppliers as $s): ?>
                <tr>
                    <td><a href="<?= e(url('suppliers/' . $s['id'])) ?>" class="font-bold"><?= e($s['name']) ?></a></td>
                    <td><?= e($s['nif'] ?: '—') ?></td>
                    <td class="text-sm">
                        <?php if ($s['contact_name']): ?><?= e($s['contact_name']) ?><br><?php endif; ?>
                        <span class="text-muted"><?= e($s['email'] ?: ($s['phone'] ?: '—')) ?></span>
                    </td>
                    <td><?= e($s['service_type'] ?: '—') ?></td>
                    <td class="text-center"><?= (int) $s['expenses_count'] ?></td>
                    <td class="text-right font-bold"><?= e(money((float) $s['total_spent'])) ?></td>
                    <td><?= \App\Helpers\StatusBadge::active($s['status']) ?></td>
                    <td class="text-right">
                        <div class="flex gap-1 justify-end">
                            <a href="<?= e(url('suppliers/' . $s['id'])) ?>" class="btn btn--ghost btn--icon" title="Ver"><i class="fa-solid fa-eye"></i></a>
                            <?php if (can('suppliers.manage')): ?>
                                <a href="<?= e(url('suppliers/' . $s['id'] . '/edit')) ?>" class="btn btn--ghost btn--icon" title="Editar"><i class="fa-solid fa-pen"></i></a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

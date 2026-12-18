<?php
/**
 * Gestão de categorias e subcategorias.
 * @var array<int,array<string,mixed>> $categories
 * @var array<int,array<int,array<string,mixed>>> $subcategories
 * @var array<int,string> $icons
 */
$canManage = can('categories.manage');
?>
<div class="page-actions flex gap-2 justify-end mb-3">
    <?php if ($canManage): ?>
        <button class="btn btn--primary" data-modal-open="newCategoryModal"><i class="fa-solid fa-plus"></i> Nova Categoria</button>
    <?php endif; ?>
</div>

<div class="grid grid--3">
    <?php foreach ($categories as $cat): ?>
        <div class="card">
            <div class="card__header">
                <div class="flex items-center gap-2">
                    <span style="width:38px;height:38px;border-radius:11px;display:grid;place-items:center;background:<?= e($cat['color']) ?>22;color:<?= e($cat['color']) ?>;">
                        <i class="fa-solid fa-<?= e($cat['icon']) ?>"></i>
                    </span>
                    <div>
                        <h3><?= e($cat['name']) ?></h3>
                        <p class="text-sm text-muted"><?= (int) $cat['expenses_count'] ?> despesa(s)</p>
                    </div>
                </div>
                <?= \App\Helpers\StatusBadge::active($cat['status']) ?>
            </div>
            <div class="card__body">
                <p class="text-sm text-muted mb-2"><?= e($cat['description'] ?? 'Sem descrição') ?></p>

                <div class="flex justify-between items-center mb-1">
                    <span class="section-title" style="margin:0;">Subcategorias (<?= (int) $cat['subcategories_count'] ?>)</span>
                </div>
                <div class="flex gap-1 wrap mb-3">
                    <?php $subs = $subcategories[(int) $cat['id']] ?? []; ?>
                    <?php if ($subs === []): ?>
                        <span class="text-sm text-muted">Sem subcategorias.</span>
                    <?php else: foreach ($subs as $sub): ?>
                        <span class="badge badge--gray">
                            <?= e($sub['name']) ?>
                            <?php if ($canManage && (int) $sub['expenses_count'] === 0): ?>
                                <form method="post" action="<?= e(url('subcategories/' . $sub['id'] . '/delete')) ?>" data-confirm="Eliminar a subcategoria <?= e($sub['name']) ?>?" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <button style="background:none;border:none;color:inherit;cursor:pointer;padding:0 0 0 4px;"><i class="fa-solid fa-xmark"></i></button>
                                </form>
                            <?php endif; ?>
                        </span>
                    <?php endforeach; endif; ?>
                </div>

                <?php if ($canManage): ?>
                    <form method="post" action="<?= e(url('categories/' . $cat['id'] . '/subcategories')) ?>" class="flex gap-1">
                        <?= csrf_field() ?>
                        <input type="text" name="subcategory_name" placeholder="Nova subcategoria" style="flex:1;padding:8px 11px;border-radius:10px;border:1px solid var(--border);background:var(--surface);color:var(--text);font-size:13px;">
                        <button class="btn btn--ghost btn--icon" title="Adicionar"><i class="fa-solid fa-plus"></i></button>
                    </form>
                <?php endif; ?>
            </div>
            <?php if ($canManage): ?>
                <div class="card__footer flex gap-2 justify-end">
                    <button class="btn btn--ghost btn--sm" data-modal-open="editCategory<?= (int) $cat['id'] ?>"><i class="fa-solid fa-pen"></i> Editar</button>
                    <form method="post" action="<?= e(url('categories/' . $cat['id'] . '/delete')) ?>" data-confirm="Eliminar a categoria <?= e($cat['name']) ?>?">
                        <?= csrf_field() ?>
                        <button class="btn btn--danger btn--sm"><i class="fa-solid fa-trash"></i> Eliminar</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <?php if ($categories === []): ?>
        <div class="card"><div class="card__body"><div class="table-empty"><i class="fa-regular fa-folder-open"></i> Nenhuma categoria configurada.</div></div></div>
    <?php endif; ?>
</div>

<?php if ($canManage): ?>
    <!-- Modal: nova categoria -->
    <div class="modal-overlay" id="newCategoryModal">
        <div class="modal">
            <form method="post" action="<?= e(url('categories')) ?>">
                <?= csrf_field() ?>
                <div class="modal__header">
                    <h3>Nova Categoria</h3>
                    <button type="button" class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="modal__body">
                    <?php require BASE_PATH . '/resources/views/categories/_fields.php'; ?>
                </div>
                <div class="modal__footer">
                    <button type="button" class="btn btn--ghost" data-modal-close>Cancelar</button>
                    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Criar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modais: editar categorias -->
    <?php foreach ($categories as $cat): ?>
        <div class="modal-overlay" id="editCategory<?= (int) $cat['id'] ?>">
            <div class="modal">
                <form method="post" action="<?= e(url('categories/' . $cat['id'])) ?>">
                    <?= csrf_field() ?>
                    <div class="modal__header">
                        <h3>Editar Categoria</h3>
                        <button type="button" class="modal__close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
                    </div>
                    <div class="modal__body">
                        <?php $category = $cat; require BASE_PATH . '/resources/views/categories/_fields.php'; ?>
                    </div>
                    <div class="modal__footer">
                        <button type="button" class="btn btn--ghost" data-modal-close>Cancelar</button>
                        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

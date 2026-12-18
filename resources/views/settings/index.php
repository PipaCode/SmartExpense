<?php
/**
 * Configurações do sistema, agrupadas por área.
 * @var array<string,array<int,array<string,mixed>>> $groups
 */
$groupIcons = [
    'Identidade'             => 'fa-solid fa-building',
    'Aprovação de Despesas'  => 'fa-solid fa-check-double',
    'Alertas de Orçamento'   => 'fa-solid fa-bell',
    'Notificações'           => 'fa-solid fa-envelope',
    'Aparência'              => 'fa-solid fa-palette',
    'Outras'                 => 'fa-solid fa-gear',
];
?>
<form method="post" action="<?= e(url('settings')) ?>">
    <?= csrf_field() ?>

    <div class="grid grid--2">
        <?php foreach ($groups as $groupName => $settings): ?>
            <div class="card">
                <div class="card__header">
                    <div>
                        <h3><i class="<?= e($groupIcons[$groupName] ?? 'fa-solid fa-gear') ?>" style="color:var(--primary);margin-right:8px;"></i><?= e($groupName) ?></h3>
                        <p><?= count($settings) ?> parâmetro(s)</p>
                    </div>
                </div>
                <div class="card__body">
                    <div class="form-grid">
                        <?php foreach ($settings as $setting):
                            $key   = (string) $setting['key_name'];
                            $value = (string) ($setting['value'] ?? '');
                            $type  = (string) ($setting['type'] ?? 'string');
                            $label = (string) ($setting['label'] ?? $key);
                        ?>
                            <div class="field">
                                <label for="set_<?= e($key) ?>"><?= e($label) ?></label>

                                <?php if ($type === 'bool'): ?>
                                    <select id="set_<?= e($key) ?>" name="settings[<?= e($key) ?>]">
                                        <option value="1" <?= $value === '1' ? 'selected' : '' ?>>Activo</option>
                                        <option value="0" <?= $value !== '1' ? 'selected' : '' ?>>Inactivo</option>
                                    </select>

                                <?php elseif ($key === 'theme_default'): ?>
                                    <select id="set_<?= e($key) ?>" name="settings[<?= e($key) ?>]">
                                        <option value="light" <?= $value === 'light' ? 'selected' : '' ?>>Claro</option>
                                        <option value="dark" <?= $value === 'dark' ? 'selected' : '' ?>>Escuro</option>
                                    </select>

                                <?php elseif ($key === 'default_currency'): ?>
                                    <select id="set_<?= e($key) ?>" name="settings[<?= e($key) ?>]">
                                        <?php foreach (['AOA', 'USD', 'EUR'] as $currency): ?>
                                            <option value="<?= e($currency) ?>" <?= $value === $currency ? 'selected' : '' ?>><?= e($currency) ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                <?php elseif ($type === 'number'): ?>
                                    <input type="number" step="0.01" min="0" id="set_<?= e($key) ?>" name="settings[<?= e($key) ?>]" value="<?= e($value) ?>">

                                <?php else: ?>
                                    <input type="text" id="set_<?= e($key) ?>" name="settings[<?= e($key) ?>]" value="<?= e($value) ?>">
                                <?php endif; ?>

                                <small class="text-muted" style="font-size:11px;"><?= e($key) ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card mt-4">
        <div class="card__body flex justify-between align-center">
            <span class="text-muted"><i class="fa-solid fa-shield-halved"></i> As alterações são registadas na auditoria do sistema.</span>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Guardar configurações</button>
        </div>
    </div>
</form>

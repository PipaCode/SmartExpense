<?php
/**
 * Alteração de palavra-passe (utilizador autenticado).
 */
use App\Core\Session;

$errors = Session::get('_errors', []);
$forced = !empty($force);
?>
<div class="card" style="max-width:560px;">
    <div class="card__header">
        <div>
            <h3>Alterar palavra-passe</h3>
            <p>Actualize as credenciais de acesso à sua conta.</p>
        </div>
    </div>
    <div class="card__body">
        <?php if ($forced): ?>
            <div class="alert alert--warning mb-3">
                <i class="fa-solid fa-triangle-exclamation"></i>
                Por motivos de segurança, deve alterar a palavra-passe no primeiro acesso.
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert--error mb-3"><i class="fa-solid fa-circle-exclamation"></i> <?= e(reset($errors)) ?></div>
        <?php endif; ?>

        <form action="<?= e(url('change-password')) ?>" method="post" data-validate>
            <?= csrf_field() ?>
            <div class="field mb-3">
                <label for="current_password">Palavra-passe actual <span class="req">*</span></label>
                <div class="input-group">
                    <input type="password" id="current_password" name="current_password" required style="padding-right:40px;">
                    <i class="fa-solid fa-eye toggle-pass" data-toggle-password="#current_password"></i>
                </div>
            </div>
            <div class="field mb-3">
                <label for="new_password">Nova palavra-passe <span class="req">*</span></label>
                <div class="input-group">
                    <input type="password" id="new_password" name="new_password" required style="padding-right:40px;">
                    <i class="fa-solid fa-eye toggle-pass" data-toggle-password="#new_password"></i>
                </div>
                <span class="hint">Mínimo 8 caracteres, com maiúscula, minúscula, número e símbolo.</span>
            </div>
            <div class="field mb-3">
                <label for="new_password_confirmation">Confirmar nova palavra-passe <span class="req">*</span></label>
                <input type="password" id="new_password_confirmation" name="new_password_confirmation" required>
            </div>
            <div class="flex gap-2 justify-end">
                <?php if (!$forced): ?>
                    <a href="<?= e(url('dashboard')) ?>" class="btn btn--ghost">Cancelar</a>
                <?php endif; ?>
                <button type="submit" class="btn btn--primary"><i class="fa-solid fa-key"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>

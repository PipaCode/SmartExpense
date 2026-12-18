<?php
/**
 * Recuperação de palavra-passe — definir nova palavra-passe.
 * @var string $token
 */
use App\Core\Session;

$error = Session::getFlash('error');
?>
<div class="auth animate-in">
    <?php require BASE_PATH . '/resources/views/partials/auth-visual.php'; ?>
    <div class="auth__form-side">
        <div class="auth__card">
            <h2>Definir nova palavra-passe</h2>
            <p>A palavra-passe deve ter no mínimo 8 caracteres, incluindo maiúscula, minúscula, número e símbolo.</p>

            <?php if ($error): ?>
                <div class="alert alert--error mb-3"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div>
            <?php endif; ?>

            <form class="auth__form" action="<?= e(url('reset-password')) ?>" method="post" data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="field">
                    <label for="password">Nova palavra-passe</label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" required style="padding-right:40px;">
                        <i class="fa-solid fa-eye toggle-pass" data-toggle-password="#password"></i>
                    </div>
                </div>
                <div class="field">
                    <label for="password_confirmation">Confirmar palavra-passe</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required>
                </div>
                <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-key"></i> Redefinir palavra-passe</button>
            </form>

            <p class="text-center text-sm mt-4 mb-0">
                <a href="<?= e(url('login')) ?>"><i class="fa-solid fa-arrow-left"></i> Voltar ao login</a>
            </p>
        </div>
    </div>
</div>

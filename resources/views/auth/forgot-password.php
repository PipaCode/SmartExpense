<?php
/**
 * Recuperação de palavra-passe — pedido.
 */
use App\Core\Csrf;
use App\Core\Session;

$flash = Session::getFlash('success');
$error = Session::getFlash('error');
$resetLink = Session::getFlash('reset_link');
$isDebug = (bool) config('debug');
?>
<div class="auth animate-in">
    <?php require BASE_PATH . '/resources/views/partials/auth-visual.php'; ?>
    <div class="auth__form-side">
        <div class="auth__card">
            <h2>Recuperar palavra-passe</h2>
            <p>Indique o email associado à sua conta. Enviaremos as instruções de recuperação.</p>

            <?php if ($flash): ?>
                <div class="alert alert--success mb-3"><i class="fa-solid fa-circle-check"></i> <?= e($flash) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert--error mb-3"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div>
            <?php endif; ?>
            <?php if ($resetLink && $isDebug): ?>
                <div class="alert alert--info mb-3">
                    <i class="fa-solid fa-link"></i>
                    <div>Ambiente de desenvolvimento — ligação de recuperação:<br>
                        <a href="<?= e($resetLink) ?>"><?= e($resetLink) ?></a>
                    </div>
                </div>
            <?php endif; ?>

            <form class="auth__form" action="<?= e(url('forgot-password')) ?>" method="post" data-validate>
                <?= csrf_field() ?>
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="exemplo@empresa.ao" required>
                </div>
                <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-paper-plane"></i> Enviar instruções</button>
            </form>

            <p class="text-center text-sm mt-4 mb-0">
                <a href="<?= e(url('login')) ?>"><i class="fa-solid fa-arrow-left"></i> Voltar ao login</a>
            </p>
        </div>
    </div>
</div>

<?php
/**
 * Página de autenticação (login).
 */
use App\Core\Csrf;
use App\Core\Session;

$errors = Session::get('_errors', []);
$flash = Session::getFlash('error');
?>
<div class="auth animate-in">
    <?php require BASE_PATH . '/resources/views/partials/auth-visual.php'; ?>

    <div class="auth__form-side">
        <div class="auth__card">
            <div class="text-center mb-3" style="display:none;" id="authBrandMobile">
                <div class="kpi__icon blue" style="margin:0 auto 10px;"><i class="fa-solid fa-wallet"></i></div>
            </div>
            <h2>Bem-vindo de volta</h2>
            <p>Inicie sessão para aceder ao painel de gestão de despesas.</p>

            <?php if ($flash): ?>
                <div class="alert alert--error mb-3"><i class="fa-solid fa-circle-exclamation"></i> <?= e($flash) ?></div>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
                <div class="alert alert--error mb-3">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div><?= e(reset($errors)) ?></div>
                </div>
            <?php endif; ?>

            <form class="auth__form" action="<?= e(url('login')) ?>" method="post" data-validate id="loginForm">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="login">Email ou nome de utilizador</label>
                    <div class="input-group">
                        <i class="fa-solid fa-user" style="position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
                        <input type="text" id="login" name="login" placeholder="exemplo@empresa.ao"
                               value="<?= e(old('login')) ?>" required autofocus
                               style="padding-left:38px;" autocomplete="username">
                    </div>
                    <span class="error hidden">Informe o seu email ou utilizador.</span>
                </div>

                <div class="field">
                    <label for="password">Palavra-passe</label>
                    <div class="input-group">
                        <i class="fa-solid fa-lock" style="position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--text-muted);"></i>
                        <input type="password" id="password" name="password" placeholder="••••••••" required
                               style="padding-left:38px;padding-right:40px;" autocomplete="current-password">
                        <i class="fa-solid fa-eye toggle-pass" data-toggle-password="#password" title="Mostrar/ocultar"></i>
                    </div>
                    <span class="error hidden">Introduza a sua palavra-passe.</span>
                </div>

                <div class="auth__meta">
                    <label class="checkbox"><input type="checkbox" name="remember" value="1"> Manter sessão iniciada</label>
                    <a href="<?= e(url('forgot-password')) ?>">Esqueceu-se da palavra-passe?</a>
                </div>

                <button type="submit" class="btn btn--primary btn--block" id="loginBtn">
                    <span class="btn-label"><i class="fa-solid fa-right-to-bracket"></i> Iniciar sessão</span>
                    <span class="btn-loading hidden"><i class="fa-solid fa-spinner fa-spin"></i> A autenticar...</span>
                </button>
            </form>

            <p class="text-center text-muted text-sm mt-4 mb-0">
                O registo de novos utilizadores é efectuado pelo administrador do sistema.
            </p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('loginForm');
    const btn = document.getElementById('loginBtn');
    form.addEventListener('submit', function () {
        btn.disabled = true;
        btn.querySelector('.btn-label').classList.add('hidden');
        btn.querySelector('.btn-loading').classList.remove('hidden');
    });

    document.getElementById('login').addEventListener('blur', function () {
        this.closest('.field').querySelector('.error').classList.toggle('hidden', this.value.trim() !== '');
    });
    document.getElementById('password').addEventListener('blur', function () {
        this.closest('.field').querySelector('.error').classList.toggle('hidden', this.value !== '');
    });
});
</script>

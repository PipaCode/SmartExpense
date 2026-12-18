<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\Validator;
use App\Services\AuthService;
use App\Services\MailService;

/**
 * Autenticação: login, logout, recuperação e alteração de palavra-passe.
 */
final class AuthController extends Controller
{
    public function root(): void
    {
        redirect(Auth::instance()->check() ? 'dashboard' : 'login');
    }

    public function showLogin(): void
    {
        $this->view('auth/login', ['title' => 'Iniciar sessão'], 'layouts/auth');
    }

    public function login(): void
    {
        $login = trim((string) $this->request->input('login'));
        $password = (string) $this->request->input('password');

        if ($login === '' || $password === '') {
            Session::set('_errors', ['login' => 'Preencha o email/utilizador e a palavra-passe.']);
            Session::set('_old', ['login' => $login]);
            back('login');
        }

        $result = AuthService::attempt($login, $password, $this->request->ip(), (bool) $this->request->input('remember'));

        if (!$result['success']) {
            Session::set('_errors', ['login' => $result['message']]);
            Session::set('_old', ['login' => $login]);
            back('login');
        }

        Session::remove('_old');

        if ($result['user'] && (int) $result['user']['must_change_password'] === 1) {
            flash('success', 'Sessão iniciada. Altere a palavra-passe para continuar.');
            $this->redirect('change-password');
        }

        $intended = Session::pull('_intended');
        redirect($intended ?: 'dashboard');
    }

    public function logout(): void
    {
        Auth::instance()->logout();
        Session::start();
        flash('success', 'Sessão terminada com sucesso.');
        // reinicia token CSRF na nova sessão
        Csrf::regenerate();
        redirect('login');
    }

    public function showForgot(): void
    {
        $this->view('auth/forgot-password', ['title' => 'Recuperar palavra-passe'], 'layouts/auth');
    }

    public function sendReset(): void
    {
        $email = trim((string) $this->request->input('email'));
        $validator = Validator::make(['email' => $email], ['email' => 'required|email'], ['email' => 'email']);
        if ($validator->fails()) {
            Session::set('_errors', $validator->errors());
            back('forgot-password');
        }

        $reset = AuthService::createPasswordReset($email);
        if ($reset) {
            $link = url('reset-password/' . $reset['token']);
            MailService::send(
                $email,
                'Recuperação de palavra-passe · SmartExpense',
                MailService::passwordResetEmail((string) $reset['user']['name'], $link)
            );
            if ((bool) config('debug')) {
                Session::set('_flash_reset_link', $link);
            }
        }

        // Resposta genérica por segurança (não revela existência do email)
        flash('success', 'Se o email indicado estiver registado, receberá instruções de recuperação.');
        $this->redirect('forgot-password');
    }

    public function showReset(string $token): void
    {
        if (!AuthService::validateResetToken($token)) {
            flash('error', 'A ligação de recuperação é inválida ou expirou.');
            $this->redirect('login');
        }
        $this->view('auth/reset-password', ['title' => 'Nova palavra-passe', 'token' => $token], 'layouts/auth');
    }

    public function resetPassword(): void
    {
        $token = (string) $this->request->input('token');
        $password = (string) $this->request->input('password');
        $confirmation = (string) $this->request->input('password_confirmation');

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            ['password' => 'required|password|confirmed'],
            ['password' => 'palavra-passe']
        );
        if ($validator->fails()) {
            Session::set('_errors', $validator->errors());
            back('reset-password/' . $token);
        }

        if (!AuthService::resetPassword($token, $password)) {
            flash('error', 'A ligação de recuperação é inválida ou expirou.');
            $this->redirect('login');
        }

        flash('success', 'Palavra-passe redefinida com sucesso. Inicie sessão.');
        $this->redirect('login');
    }

    public function showChange(): void
    {
        $user = auth()->user();
        $this->view('auth/change-password', [
            'title' => 'Alterar palavra-passe',
            'pageTitle' => 'Alterar palavra-passe',
            'pageSubtitle' => 'Segurança da conta',
            'force' => (bool) ($user['must_change_password'] ?? 0),
        ]);
    }

    public function changePassword(): void
    {
        $current = (string) $this->request->input('current_password');
        $new = (string) $this->request->input('new_password');
        $confirmation = (string) $this->request->input('new_password_confirmation');

        $validator = Validator::make(
            ['new_password' => $new, 'new_password_confirmation' => $confirmation],
            ['new_password' => 'required|password|confirmed'],
            ['new_password' => 'nova palavra-passe']
        );
        if ($validator->fails()) {
            Session::set('_errors', $validator->errors());
            back('change-password');
        }

        $result = AuthService::changePassword((int) auth()->id(), $current, $new);
        if (!$result['success']) {
            Session::set('_errors', ['current_password' => $result['message']]);
            back('change-password');
        }

        flash('success', $result['message']);
        $this->redirect('dashboard');
    }
}

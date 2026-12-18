<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;

/**
 * Envio de emails. Utiliza PHPMailer se estiver disponível (vendor/),
 * caso contrário registra o envio no log (útil em desenvolvimento).
 */
final class MailService
{
    /**
     * @param array{alert?:string} $context
     */
    public static function send(string $to, string $subject, string $htmlBody, string $altBody = ''): bool
    {
        $autoload = BASE_PATH . '/vendor/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
        }

        if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
            return self::sendWithPHPMailer($to, $subject, $htmlBody, $altBody);
        }

        // Fallback: registar no log
        Logger::info(sprintf('EMAIL (fallback) para=%s assunto="%s" corpo=%s', $to, $subject, strip_tags($htmlBody)));
        return true;
    }

    private static function sendWithPHPMailer(string $to, string $subject, string $htmlBody, string $altBody): bool
    {
        $cfg = config('mail');
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $cfg['host'];
            $mail->Port       = $cfg['port'];
            $mail->SMTPAuth   = $cfg['username'] !== '';
            $mail->Username   = $cfg['username'];
            $mail->Password   = $cfg['password'];
            if ($cfg['encryption']) {
                $mail->SMTPSecure = $cfg['encryption'];
            }
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($cfg['from_mail'], $cfg['from_name']);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $altBody ?: strip_tags($htmlBody);
            $mail->send();
            return true;
        } catch (\Throwable $e) {
            Logger::error('Falha no envio de email: ' . $e->getMessage());
            return false;
        }
    }

    public static function passwordResetEmail(string $name, string $link): string
    {
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
        return <<<HTML
        <div style="font-family:Inter,Arial,sans-serif;max-width:560px;margin:auto;">
            <h2 style="color:#14213D;">Recuperação de palavra-passe</h2>
            <p>Olá {$safeName},</p>
            <p>Recebemos um pedido para redefinir a palavra-passe da sua conta SmartExpense.</p>
            <p style="margin:24px 0;">
                <a href="{$safeLink}" style="background:#2563EB;color:#fff;padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:600;">Redefinir palavra-passe</a>
            </p>
            <p style="color:#64748B;font-size:13px;">Se não solicitou esta alteração, ignore este email. A ligação expira em 60 minutos.</p>
        </div>
        HTML;
    }
}

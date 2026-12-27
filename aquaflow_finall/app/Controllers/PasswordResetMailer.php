<?php
namespace App\Controllers;

require_once __DIR__ . '/MailC.php';

use RuntimeException;

/**
 * Mails du mot de passe (partie Yasmine) : lien de reinitialisation + notification de securite.
 * L'envoi passe par MailC et la configuration deja presente dans le projet
 * (config/mail.local.php pour le SMTP, config/auth.local.php pour base_url).
 */
class PasswordResetMailer
{
    private function baseUrl(): string
    {
        $appUrl = rtrim((string) (authConfig()['base_url'] ?? ''), '/');
        $parts = parse_url($appUrl);
        $isLocalHttp = is_array($parts)
            && ($parts['scheme'] ?? '') === 'http'
            && in_array(strtolower($parts['host'] ?? ''), ['localhost', '127.0.0.1', '[::1]'], true);

        if (
            !is_array($parts)
            || !isset($parts['host'])
            || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
            || !in_array($parts['scheme'] ?? '', ['https', 'http'], true)
            || (($parts['scheme'] ?? '') !== 'https' && !$isLocalHttp)
        ) {
            throw new RuntimeException('Password reset email configuration is incomplete.');
        }
        return $appUrl;
    }

    private function layout(string $appName, string $innerHtml): string
    {
        return '<!doctype html><html lang="fr"><body style="margin:0;background:#f3f7fa;font-family:Arial,sans-serif;color:#17324d">'
            . '<div style="max-width:560px;margin:32px auto;padding:32px;background:#fff;border-radius:12px">'
            . '<h1 style="font-size:22px;color:#073c72">' . htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') . '</h1>'
            . $innerHtml
            . '</div></body></html>';
    }

    public function send(string $email, string $name, string $token): void
    {
        $appName = 'AquaFlow';
        $resetUrl = $this->baseUrl() . '/index.php?page=reset_password&token=' . rawurlencode($token);
        $greeting = $name !== '' ? 'Bonjour ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',' : 'Bonjour,';
        $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

        $html = $this->layout($appName,
            '<p>' . $greeting . '</p>'
            . '<p>Nous avons reçu une demande de réinitialisation du mot de passe associé à votre compte.</p>'
            . '<p style="margin:28px 0"><a href="' . $safeUrl . '" style="display:inline-block;padding:14px 22px;background:#087f8c;color:#fff;text-decoration:none;border-radius:7px;font-weight:bold">Réinitialiser mon mot de passe</a></p>'
            . '<p>Ce lien est valable pendant une heure et ne peut être utilisé qu’une seule fois. Si vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail.</p>'
            . '<p style="font-size:12px;color:#637587">Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :<br><a href="' . $safeUrl . '">' . $safeUrl . '</a></p>'
        );

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)
            || !(new MailC())->envoyer($email, 'Réinitialisation de votre mot de passe - ' . $appName, $html)) {
            throw new RuntimeException('Password reset email could not be delivered.');
        }
    }

    /**
     * Notification de securite envoyee apres un changement ou une reinitialisation.
     * Lance RuntimeException si l'envoi echoue.
     */
    public function sendNotification(string $email, string $name, string $subject, string $message): void
    {
        $appName = 'AquaFlow';
        $greeting = $name !== '' ? 'Bonjour ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',' : 'Bonjour,';
        $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $when = date('d/m/Y à H:i');

        $html = $this->layout($appName,
            '<p>' . $greeting . '</p>'
            . '<p>' . $safeMessage . ' (le ' . $when . ').</p>'
            . '<p>Si vous n’êtes pas à l’origine de cette action, utilisez immédiatement « Mot de passe oublié » et contactez l’administrateur.</p>'
        );

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)
            || !(new MailC())->envoyer($email, $subject . ' - ' . $appName, $html)) {
            throw new RuntimeException('Notification email could not be delivered.');
        }
    }
}

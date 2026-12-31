<?php
namespace App\Controllers;

class MailC
{
    private array $resultatCourant = [];

    public function configuration(): array
    {
        $root = dirname(__DIR__, 2);
        $config = require $root . '/config/mail.local.example.php';
        if (is_file($root . '/config/mail.local.php')) {
            $config = array_replace($config, require $root . '/config/mail.local.php');
        }
        return $config;
    }

    public function configurationErrors(): array
    {
        $c = $this->configuration();
        if (($c['mode'] ?? '') === 'local') return [];
        $errors = [];
        if (($c['mode'] ?? '') !== 'smtp') $errors[] = 'Choisir smtp ou local dans config/mail.local.php.';
        if (empty($c['host']) || !in_array((int) ($c['port'] ?? 0), [465, 587], true)) $errors[] = 'Serveur SMTP ou port 465/587 à renseigner.';
        if (empty($c['username']) || empty($c['password'])) $errors[] = 'Identifiant et mot de passe SMTP à renseigner.';
        if (!filter_var($c['from'] ?? '', FILTER_VALIDATE_EMAIL)) $errors[] = 'Adresse expéditrice valide à renseigner.';
        if (!extension_loaded('openssl')) $errors[] = 'Activer OpenSSL dans PHP.';
        return $errors;
    }

    public function dernierResultat(): array
    {
        if ($this->resultatCourant) return $this->resultatCourant;
        $file = dirname(__DIR__, 2) . '/storage/mail-status.json';
        if (!is_file($file)) return [];
        $data = json_decode(file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    protected function smtpClient()
    {
        $base = dirname(__DIR__, 2) . '/vendor/phpmailer/';
        require_once $base . 'Exception.php';
        require_once $base . 'SMTP.php';
        require_once $base . 'PHPMailer.php';
        return new \PHPMailer\PHPMailer\PHPMailer(true);
    }

    private function resultat(string $code): void
    {
        $messages = [
            'smtp_sent' => 'Le serveur SMTP a accepté le message. Vérifier également les courriers indésirables.',
            'local_saved' => 'Mode local : aucun email envoyé. Le message est enregistré dans storage/mails.log.',
            'configuration' => 'Configuration SMTP incomplète ou invalide. Vérifier config/mail.local.php.',
            'recipient' => 'Adresse destinataire invalide ou refusée par le serveur.',
            'smtp_auth' => 'Authentification SMTP refusée. Pour Gmail, vérifier le compte et son mot de passe d’application.',
            'smtp_connection' => 'Serveur SMTP inaccessible. Vérifier réseau, hôte et port.',
            'smtp_tls' => 'Échec TLS : vérifier OpenSSL et les certificats de PHP. La vérification TLS reste activée.',
            'smtp_sender' => 'Adresse expéditrice refusée : utiliser une adresse autorisée par le compte SMTP.',
            'smtp_error' => 'Envoi refusé par le serveur SMTP. Vérifier le compte expéditeur et sa configuration.',
            'storage_error' => 'Écriture du message local impossible. Vérifier les droits du dossier storage.',
        ];
        $data = ['time' => date('c'), 'code' => $code, 'message' => $messages[$code] ?? 'Envoi impossible.'];
        $this->resultatCourant = $data;
        $dir = dirname(__DIR__, 2) . '/storage';
        if (is_dir($dir)) @file_put_contents($dir . '/mail-status.json', json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
        if (!in_array($code, ['smtp_sent', 'local_saved'], true)) error_log('AquaFlow email : ' . $code);
    }

    private function codeErreur(string $text): string
    {
        $text = strtolower($text);
        if (strpos($text, 'authenticat') !== false) return 'smtp_auth';
        if (strpos($text, 'certificate') !== false || strpos($text, 'tls') !== false || strpos($text, 'ssl') !== false) return 'smtp_tls';
        if (strpos($text, 'connect') !== false || strpos($text, 'timed out') !== false) return 'smtp_connection';
        if (strpos($text, 'recipient') !== false) return 'recipient';
        if (strpos($text, 'from address') !== false || strpos($text, 'sender') !== false) return 'smtp_sender';
        return 'smtp_error';
    }

    public function envoyer(string $destinataire, string $sujet, string $html): bool
    {
        if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
            $this->resultat('recipient');
            return false;
        }
        $config = $this->configuration();
        if ($config['mode'] === 'local') {
            $dir = dirname(__DIR__, 2) . '/storage';
            $ok = is_dir($dir) && @file_put_contents($dir . '/mails.log', date('c') . "\n" . $destinataire . "\n" . $sujet . "\n" . $html . "\n\n", FILE_APPEND | LOCK_EX) !== false;
            $this->resultat($ok ? 'local_saved' : 'storage_error');
            return $ok;
        }
        if ($this->configurationErrors()) {
            $this->resultat('configuration');
            return false;
        }
        try {
            $mail = $this->smtpClient();
            $mail->isSMTP();
            $mail->Host = trim($config['host']);
            $mail->Port = (int) $config['port'];
            $mail->SMTPAuth = true;
            $mail->Username = trim($config['username']);
            $mail->Password = $config['password'];
            if (strtolower($mail->Host) === 'smtp.gmail.com') $mail->Password = str_replace(' ', '', $mail->Password);
            $mail->SMTPSecure = $mail->Port === 465 ? 'ssl' : 'tls';
            $mail->CharSet = 'UTF-8';
            $mail->Timeout = 15;
            $mail->SMTPDebug = 0;
            $mail->setFrom($config['from'], $config['name']);
            $mail->addAddress($destinataire);
            $mail->isHTML(true);
            $mail->Subject = $sujet;
            $mail->Body = $html;
            $mail->AltBody = strip_tags($html);
            $ok = $mail->send();
            $this->resultat($ok ? 'smtp_sent' : $this->codeErreur($mail->ErrorInfo));
            return $ok;
        } catch (\Throwable $e) {
            $this->resultat($this->codeErreur($e->getMessage()));
            return false;
        }
    }
}

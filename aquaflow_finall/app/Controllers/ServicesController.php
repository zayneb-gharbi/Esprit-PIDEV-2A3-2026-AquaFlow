<?php
namespace App\Controllers;

require_once __DIR__ . '/AdminBaseController.php';
require_once __DIR__ . '/MailC.php';
require_once __DIR__ . '/SocialController.php';

class ServicesController extends AdminBaseController
{
    protected string $page = 'services';
    protected string $title = 'Services de connexion | AquaFlow';

    public function index(): void
    {
        $admin = $this->requireAdmin(new UtilisateurC());
        $mail = new MailC();
        $message = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!is_string($_POST['csrf_token'] ?? null) || !verifyCsrf($_POST['csrf_token'])) {
                http_response_code(403);
                $message = 'Requête invalide. Rechargez la page.';
            } elseif (($_POST['action'] ?? '') === 'test-mail') {
                $limite = new AuthentificationC();
                try {
                    $limite->limiter('smtp-test-admin-' . $admin['id_user'], 3);
                    $mail->envoyer($admin['email'], 'Test email AquaFlow', '<p>Le test email AquaFlow a été demandé depuis votre espace administrateur.</p>');
                    $message = $mail->dernierResultat()['message'] ?? 'Consultez le résultat de l’envoi.';
                } catch (\DomainException $e) {
                    $message = 'Trop de tests récents. Réessayez plus tard.';
                }
            }
        }
        $auth = authConfig();
        $social = new SocialController();
        $callbacks = [];
        foreach (['google', 'facebook'] as $provider) {
            try { $callbacks[$provider] = $social->callback($provider); }
            catch (\DomainException $e) { $callbacks[$provider] = ''; }
        }
        $config = $mail->configuration();
        $this->render('services', [
            'baseUrl' => $auth['base_url'],
            'callbacks' => $callbacks,
            'providers' => authProviders(),
            'isHttps' => parse_url($auth['base_url'], PHP_URL_SCHEME) === 'https',
            'mailMode' => $config['mode'],
            'mailHost' => $config['host'],
            'mailPort' => (int) $config['port'],
            'mailErrors' => $mail->configurationErrors(),
            'lastMail' => $mail->dernierResultat(),
            'message' => $message,
        ]);
    }
}

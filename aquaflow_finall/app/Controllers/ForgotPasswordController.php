<?php
namespace App\Controllers;

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/UtilisateurC.php';
require_once __DIR__ . '/PasswordResetMailer.php';

class ForgotPasswordController extends Controller
{
    protected string $page = 'forgot_password';
    protected string $title = 'Mot de passe oublié | AquaFlow';
    protected bool $withNav = false;

    public function index(): void
    {
        if (!empty($_SESSION['id_user'])) {
            redirect('profile');
        }

        $errors = [];
        $email = '';
        $sent = false;
        $mail = new MailC();
        $mailLocal = $mail->configuration()['mode'] === 'local';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
                $errors['general'] = 'Requête invalide. Veuillez réessayer.';
            } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
            } elseif ($mail->configurationErrors()) {
                $errors['general'] = 'Le service email est indisponible. Contactez l’administrateur.';
            } else {
                $sent = true;
                $uc = new UtilisateurC();
                $user = $uc->getActiveUtilisateurByEmail($email);
                if ($user) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    if ($uc->createPasswordResetToken((int) $user['id_user'], $tokenHash)) {
                        try {
                            (new PasswordResetMailer())->send(
                                $user['email'],
                                trim($user['prenom'] . ' ' . $user['nom']),
                                $token
                            );
                        } catch (\RuntimeException $e) {
                            $uc->invalidatePasswordResetToken($tokenHash);
                            error_log('Password reset email delivery failed.');
                        }
                    } else {
                        error_log('Password reset token could not be stored.');
                    }
                }
            }
        }

        $this->render('forgot_password', compact('errors', 'email', 'sent', 'mailLocal'));
    }
}

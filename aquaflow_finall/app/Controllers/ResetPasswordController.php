<?php
namespace App\Controllers;

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/UtilisateurC.php';
require_once __DIR__ . '/PasswordResetMailer.php';

class ResetPasswordController extends Controller
{
    protected string $page = 'reset_password';
    protected string $title = 'Réinitialiser mon mot de passe | AquaFlow';
    protected bool $withNav = false;

    public function index(): void
    {
        if (!empty($_SESSION['id_user'])) {
            redirect('profile');
        }
        header('Cache-Control: no-store, private');

        $token = $_SERVER['REQUEST_METHOD'] === 'POST'
            ? trim($_POST['token'] ?? '')
            : trim($_GET['token'] ?? '');
        $tokenIsValid = (bool) preg_match('/^[a-f0-9]{64}$/', $token);
        $validationFailed = false;
        $uc = new UtilisateurC();
        if ($tokenIsValid) {
            $tokenStatus = $uc->isPasswordResetTokenValid(hash('sha256', $token));
            $validationFailed = $tokenStatus === null;
            $tokenIsValid = $tokenStatus === true;
        }

        $errors = [];
        $completed = false;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
                $errors['general'] = 'Requête invalide. Veuillez réessayer.';
            } elseif ($validationFailed) {
                $errors['general'] = 'Impossible de vérifier ce lien pour le moment. Veuillez réessayer plus tard.';
            } elseif (!$tokenIsValid) {
                $errors['general'] = 'Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouveau lien.';
            } else {
                $password = $_POST['password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';
                if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9]).{8,}$/', $password)) {
                    $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.';
                }
                if ($confirmPassword === '' || $password !== $confirmPassword) {
                    $errors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
                }

                if (!$errors) {
                    // titulaire du jeton lu AVANT consommation (pour la notification)
                    $owner = $uc->getUtilisateurByResetToken(hash('sha256', $token));
                    $result = $uc->consumePasswordResetToken(
                        hash('sha256', $token),
                        password_hash($password, PASSWORD_DEFAULT)
                    );
                    if ($result === true) {
                        $completed = true;
                        $tokenIsValid = false;
                        if ($owner) {
                            logActivity((int) $owner['id_user'], 'Réinitialisation du mot de passe', 'Mot de passe réinitialisé via le lien reçu par e-mail');
                            // notification par e-mail (partie Yasmine) : un echec d'envoi ne bloque pas la reinitialisation
                            try {
                                (new PasswordResetMailer())->sendNotification(
                                    $owner['email'],
                                    trim($owner['prenom'] . ' ' . $owner['nom']),
                                    'Votre mot de passe a été réinitialisé',
                                    'Le mot de passe de votre compte vient d’être réinitialisé'
                                );
                            } catch (\RuntimeException $e) {
                                error_log('Password reset notification failed.');
                            }
                        }
                    } elseif ($result === null) {
                        $errors['general'] = 'Impossible de réinitialiser votre mot de passe pour le moment. Veuillez réessayer plus tard.';
                    } else {
                        $errors['general'] = 'Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouveau lien.';
                    }
                }
            }
        }

        $this->render('reset_password', compact('errors', 'token', 'tokenIsValid', 'completed', 'validationFailed'));
    }
}

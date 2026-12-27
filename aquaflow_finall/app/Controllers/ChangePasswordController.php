<?php
namespace App\Controllers;

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/UtilisateurC.php';
require_once __DIR__ . '/PasswordResetMailer.php';

class ChangePasswordController extends Controller
{
    protected string $page = 'profile';
    protected string $title = 'Changer mon mot de passe | AquaFlow';

    public function index(): void
    {
        requireLogin();
        $uc = new UtilisateurC();
        $user = $uc->getUtilisateur((int) $_SESSION['id_user']);
        if (!$user || $user['statut'] !== 'actif') {
            redirect('logout');
        }

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
                $errors['general'] = 'Requête invalide. Veuillez réessayer.';
            } else {
                $currentPassword = $_POST['current_password'] ?? '';
                $newPassword = $_POST['new_password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';

                if ($currentPassword === '' || !password_verify($currentPassword, $user['mot_de_passe'])) {
                    $errors['current_password'] = 'Votre mot de passe actuel est incorrect.';
                }
                if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9]).{8,}$/', $newPassword)) {
                    $errors['new_password'] = 'Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.';
                } elseif (password_verify($newPassword, $user['mot_de_passe'])) {
                    $errors['new_password'] = 'Le nouveau mot de passe doit être différent de l’ancien.';
                }
                if ($confirmPassword === '' || $newPassword !== $confirmPassword) {
                    $errors['confirm_password'] = 'Les mots de passe ne correspondent pas.';
                }

                if (!$errors) {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    if ($uc->updatePasswordAndRevokeResetTokens((int) $_SESSION['id_user'], $newHash)) {
                        // la session courante reste valide ; les autres sessions sont refusees (controle d'empreinte dans index.php)
                        $_SESSION['auth_password_hash'] = hash('sha256', $newHash);
                        session_regenerate_id(true);
                        unset($_SESSION['csrf_token']);
                        logActivity((int) $_SESSION['id_user'], 'Changement de mot de passe', 'Mot de passe modifié par son titulaire');
                        // notification par e-mail (partie Yasmine) : un echec d'envoi ne bloque pas le changement
                        try {
                            (new PasswordResetMailer())->sendNotification(
                                $user['email'],
                                trim($user['prenom'] . ' ' . $user['nom']),
                                'Votre mot de passe a été modifié',
                                'Le mot de passe de votre compte vient d’être modifié'
                            );
                        } catch (\RuntimeException $e) {
                            error_log('Password change notification failed.');
                        }
                        setFlash('Votre mot de passe a été modifié.');
                        redirect('profile');
                    }
                    $errors['general'] = 'Le changement de mot de passe a échoué. Veuillez réessayer.';
                }
            }
        }

        $this->office = $this->officeForSession();
        $this->render('change_password', ['errors' => $errors]);
    }
}

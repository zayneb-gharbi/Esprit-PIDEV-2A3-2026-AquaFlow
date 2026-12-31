<?php
namespace App\Controllers;

require_once __DIR__ . '/UtilisateurC.php';

// SigninController.php : page de connexion (GET = formulaire, POST = connexion)
class SigninController extends Controller
{
    protected string $page = 'signin';
    protected string $title = 'Aqua Flow | Gestion de l’eau';
    protected bool $withNav = false;

    public function index(): void
    {
        // deja connecte : on va directement a la bonne page
        if (!empty($_SESSION['id_user'])) {
            redirect(($_SESSION['role'] ?? '') == 'A' ? 'dashboard' : 'profile');
        }

        $alert         = ['text' => '', 'type' => 'error'];   // message general (en haut du formulaire)
        $loginErrors   = [];                                   // une erreur par champ : identifiant, password
        $oldIdentifier = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $oldIdentifier = trim($_POST['identifiant'] ?? '');
            $result        = $this->login();   // en cas de succes : session + redirection
            $loginErrors   = $result['errors'];
            $alert['text'] = $result['alert'];
        } else {
            $flash = takeFlash();
            if ($flash) {
                $alert = ['text' => $flash['text'], 'type' => $flash['type']];
            }
        }

        $this->render('signin', [
            'activeView'     => 'login',
            'alert'          => $alert,
            'loginErrors'    => $loginErrors,
            'registerErrors' => [],
            'oldIdentifier'  => $oldIdentifier,
            'old'            => []
        ], 'signin_scripts');
    }

    // verifie les identifiants ; renvoie ['errors' => [champ => message], 'alert' => message general]
    private function login(): array
    {
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
            return ['errors' => [], 'alert' => "Requête invalide. Veuillez réessayer."];
        }

        $identifiant = trim($_POST['identifiant'] ?? '');
        $password    = $_POST['password'] ?? '';

        $errors = [];
        if ($identifiant === '') {
            $errors['identifiant'] = "Veuillez saisir votre e-mail ou votre numéro de téléphone.";
        }
        if ($password === '') {
            $errors['password'] = "Veuillez saisir votre mot de passe.";
        }
        if ($errors) {
            return ['errors' => $errors, 'alert' => ''];
        }

        require_once __DIR__.'/AuthentificationC.php';
        try {
            $limite=new AuthentificationC();
            $limite->limiter('login-ip-'.($_SERVER['REMOTE_ADDR']??'local'),30);
            $limite->limiter('login-'.strtolower($identifiant),10);
        } catch (\DomainException $e) { return ['errors'=>[], 'alert'=>$e->getMessage()]; }
        $uc = new UtilisateurC();
        $user = $uc->getUtilisateurByIdentifiant($identifiant);

        // message generique (sous le mot de passe) : on ne revele jamais si c'est l'identifiant ou le mot de passe
        if (!$user || !password_verify($password, $user['mot_de_passe'])) {
            return ['errors' => ['password' => "E-mail/téléphone ou mot de passe incorrect."], 'alert' => ''];
        }

        // etat du compte : le message concerne l'identifiant (le compte), donc il s'affiche sous ce champ
        if ($user['statut'] == 'en_attente') {
            return ['errors' => ['identifiant' => "Votre compte est en attente d'approbation par un administrateur."], 'alert' => ''];
        }
        if ($user['statut'] == 'bloque') {
            return ['errors' => ['identifiant' => "Votre compte a été bloqué par un administrateur."], 'alert' => ''];
        }
        if ($user['statut'] == 'desactive') {
            return ['errors' => ['identifiant' => "Votre compte est désactivé."], 'alert' => ''];
        }

        require_once __DIR__.'/AuthentificationController.php';
        (new AuthentificationController())->premierFacteur($user);
        return ['errors'=>[], 'alert'=>''];
    }
}

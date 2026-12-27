<?php
namespace App\Controllers;

require_once __DIR__ . '/UtilisateurC.php';

use App\Models\Utilisateur;

// SignupController.php : creation de compte (POST envoye par le formulaire "Create account")
class SignupController extends Controller
{
    protected string $page = 'signin';
    protected string $title = 'Aqua Flow | Gestion de l’eau';
    protected bool $withNav = false;

    public function index(): void
    {
        // on n'arrive ici normalement que par POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('signin');
        }

        $result = $this->register();   // en cas de succes : redirection vers la connexion

        // erreur : on reaffiche la page avec le formulaire d'inscription ouvert,
        // les valeurs deja saisies (sauf mots de passe) et une erreur sous chaque champ concerne
        $this->render('signin', [
            'activeView'     => 'register',
            'alert'          => ['text' => $result['alert'], 'type' => 'error'],
            'loginErrors'    => [],
            'registerErrors' => $result['errors'],
            'oldIdentifier'  => '',
            'old'            => [
                'role'         => $_POST['role'] ?? 'civilian',
                'first_name'   => trim($_POST['first_name'] ?? ''),
                'last_name'    => trim($_POST['last_name'] ?? ''),
                'email'        => trim($_POST['email'] ?? ''),
                'phone'        => trim($_POST['phone'] ?? ''),
                'service_area' => trim($_POST['service_area'] ?? ''),
                'experience'   => trim($_POST['experience'] ?? '')
            ]
        ], 'signin_scripts');
    }

    // renvoie ['errors' => [champ => message], 'alert' => message general] (ou redirige si tout est bon)
    private function register(): array
    {
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
            return ['errors' => [], 'alert' => "Requête invalide. Veuillez réessayer."];
        }

        $prenom    = trim($_POST['first_name'] ?? '');
        $nom       = trim($_POST['last_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $phone     = str_replace([' ', '-'], '', trim($_POST['phone'] ?? ''));
        $password  = $_POST['password'] ?? '';
        $confirm   = $_POST['confirm_password'] ?? '';
        $roleForm  = $_POST['role'] ?? '';

        if ($roleForm != 'civilian' && $roleForm != 'plumber') {
            return ['errors' => [], 'alert' => "Rôle invalide."];
        }

        // ---------- validation cote serveur (memes regles que script.js) : une erreur par champ ----------
        $errors = [];

        if ($prenom === '') {
            $errors['first_name'] = "Le prénom est obligatoire.";
        } elseif (!preg_match('/^[a-zA-Z]+$/', $prenom)) {
            $errors['first_name'] = "Le prénom doit contenir uniquement des lettres anglaises (A-Z).";
        }

        if ($nom === '') {
            $errors['last_name'] = "Le nom est obligatoire.";
        } elseif (!preg_match('/^[a-zA-Z]+$/', $nom)) {
            $errors['last_name'] = "Le nom doit contenir uniquement des lettres anglaises (A-Z).";
        }

        if ($email === '') {
            $errors['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Veuillez saisir une adresse e-mail valide.";
        }

        if ($phone === '') {
            $errors['phone'] = "Le numéro de téléphone est obligatoire.";
        } elseif (!preg_match('/^(?:\+216|00216)?[2-9][0-9]{7}$/', $phone)) {
            $errors['phone'] = "Veuillez saisir un numéro de téléphone tunisien valide.";
        }

        if ($password === '') {
            $errors['password'] = "Le mot de passe est obligatoire.";
        } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9]).{8,}$/', $password)) {
            $errors['password'] = "Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.";
        }

        if ($confirm === '') {
            $errors['confirm_password'] = "Veuillez confirmer votre mot de passe.";
        } elseif ($password !== $confirm) {
            $errors['confirm_password'] = "Les mots de passe ne correspondent pas.";
        }

        if ($roleForm == 'plumber') {
            $role   = 'P';
            $statut = 'en_attente';          // le plombier attend l'approbation de l'admin
            $zone   = trim($_POST['service_area'] ?? '');
            $expRaw = trim($_POST['experience'] ?? '');
            $exp    = filter_var($expRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 70]]);
            if ($zone === '') {
                $errors['service_area'] = "Veuillez sélectionner votre zone de service.";
            }
            if ($expRaw === '') {
                $errors['experience'] = "Veuillez saisir vos années d'expérience.";
            } elseif ($exp === false) {
                $errors['experience'] = "L'expérience doit être un nombre entier entre 0 et 70.";
            }
        } else {
            $role   = 'C';
            $statut = 'actif';
            $zone   = null;
            $exp    = null;
        }

        // ---------- email / telephone deja utilises ? (sous le champ concerne) ----------
        $uc = new UtilisateurC();
        if (!isset($errors['email']) && $uc->getUtilisateurByIdentifiant($email)) {
            $errors['email'] = "Cet e-mail est déjà utilisé.";
        }
        if (!isset($errors['phone']) && $uc->getUtilisateurByIdentifiant($phone)) {
            $errors['phone'] = "Ce numéro de téléphone est déjà utilisé.";
        }

        if ($errors) {
            return ['errors' => $errors, 'alert' => ''];
        }

        // ---------- insertion (mot de passe hache) ----------
        $u = new Utilisateur(
            null,
            $nom,
            $prenom,
            $email,
            $phone,
            password_hash($password, PASSWORD_DEFAULT),
            $role,
            $zone,
            $exp,
            $statut
        );

        if (!$uc->addUtilisateur($u)) {
            return ['errors' => [], 'alert' => "L'inscription a échoué. Veuillez réessayer."];
        }

        $createdUser = $uc->getUtilisateurByIdentifiant($email);
        if ($createdUser) {
            logActivity((int)$createdUser['id_user'], 'Création de compte', 'Création d’un compte ' . ($role === 'P' ? 'plombier' : 'citoyen'));
        }

        if ($role == 'P') {
            setFlash("Compte créé. Un administrateur doit l'approuver avant que vous puissiez vous connecter.");
        } else {
            setFlash("Compte créé. Vous pouvez maintenant vous connecter.");
        }
        redirect('signin');
        return ['errors' => [], 'alert' => ''];
    }
}

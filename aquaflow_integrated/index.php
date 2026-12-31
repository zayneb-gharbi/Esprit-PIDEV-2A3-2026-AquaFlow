<?php
/**
 * AquaFlow — point d'entree unique (front controller).
 * Toutes les pages passent par index.php?page=... et par un controller MVC.
 */
$config = require __DIR__ . '/config/config.php';
date_default_timezone_set($config['app']['timezone']);

require_once __DIR__ . '/helpers/helpers.php';
require_once __DIR__ . '/helpers/content_filter.php';

/**
 * Table de routage : ?page=... => [Controller, action].
 * Un seul controller par page, une seule vue par action : architecture MVC stricte.
 */
$routes = [
    'factures' => ['FacturationController'],
    'facture' => ['FacturationController','detail'],
    'facture-form' => ['FacturationController','formulaire'],
    'facture-action' => ['FacturationController','action'],
    'facture-pdf' => ['FacturationController','pdf'],
    'services'=>['ServicesController'],
    'signalement-photo'=>['SignalementController','photo'],
    'signalements'=>['SignalementController'],
    'signalement'=>['SignalementController','detail'],
    'signalement-new'=>['SignalementController','nouveau'],
    'signalement-edit'=>['SignalementController','modifier'],
    'signalement-action'=>['SignalementController','action'],
    'signalement-stats'=>['SignalementController','stats'],
    'signalement-history'=>['SignalementController','historique'],

    // Tâches d'intervention et rapports du plombier (module conservé du projet aquaflow_final)
    'interventions' => ['InterventionController','index'],
    'intervention' => ['InterventionController','detail'],
    'intervention-new' => ['InterventionController','nouveau'],
    'intervention-edit' => ['InterventionController','modifier'],
    'intervention-delete' => ['InterventionController','supprimer'],
    'rapport-new' => ['RapportController','nouveau'],
    'rapport-edit' => ['RapportController','modifier'],
    'rapport-delete' => ['RapportController','supprimer'],
    'types-signalement'=>['TypeSignalementController'],
    'change_password'=>['ChangePasswordController'],
    'forgot_password'=>['ForgotPasswordController'],
    'reset_password'=>['ResetPasswordController'],
    'details'=>['DetailsController'],
    'securite'=>['AuthentificationController'],
    'verification'=>['AuthentificationController','verification'],
    'oauth_start'=>['SocialController','debut'],
    'oauth_callback'=>['SocialController','callbackAction'],
    'social_inscription'=>['SocialController','inscription'],
    // Authentification
    'signin'          => ['SigninController'],
    'signup'          => ['SignupController'],
    'logout'          => ['LogoutController'],

    // Accueil / tableau de bord
    'dashboard'       => ['DashboardController'],

    // Profil
    'profile'         => ['ProfileController'],
    'profile-edit'    => ['ProfileEditController'],

    // Administration des utilisateurs
    'admin'           => ['AdminController'],
    'stats'           => ['StatsController'],
    'citoyens'        => ['CitoyensController'],
    'plombiers'       => ['PlombiersController'],
    'export-users'    => ['ExportController'],

    // Historique
    'personal-history'=> ['HistoriqueController', 'personnel'],
    'global-history'  => ['HistoriqueController', 'global'],

    // Module Zones / Affectations
    'admin-zones' => ['ZoneController', 'index'],
    'admin-zones-show' => ['ZoneController', 'show'],
    'admin-zones-create' => ['ZoneController', 'create'],
    'admin-zones-store' => ['ZoneController', 'store'],
    'admin-zones-edit' => ['ZoneController', 'edit'],
    'admin-zones-update' => ['ZoneController', 'update'],
    'admin-zones-delete' => ['ZoneController', 'delete'],
    'admin-affectations' => ['AffectationController', 'index'],
    'admin-affectations-create' => ['AffectationController', 'create'],
    'admin-affectations-store' => ['AffectationController', 'store'],
    'admin-affectations-edit' => ['AffectationController', 'edit'],
    'admin-affectations-update' => ['AffectationController', 'update'],
    'admin-affectations-delete' => ['AffectationController', 'delete'],
    'admin-affectations-terminer' => ['AffectationController', 'terminer'],
    'zones' => ['ZonesPubliquesController', 'index'],
    'zones-show' => ['ZonesPubliquesController', 'show'],

    // Module Événements & Ressources
    'evenements' => ['EvenementController'],
    'evenement' => ['EvenementController', 'detail'],
    'evenement-participer' => ['EvenementController', 'participer'],
    'evenement-annuler' => ['EvenementController', 'annuler'],
    'evenement-billet' => ['EvenementController', 'billet'],
    'mes-evenements' => ['EvenementController', 'mes'],
    'evenements-calendrier' => ['EvenementController', 'calendrier'],
    'evenements-ressources' => ['EvenementController', 'ressources'],
    'mes-propositions' => ['EvenementController', 'propositions'],
    'evenement-proposer' => ['EvenementController', 'proposer'],
    'evenement-supprimer' => ['EvenementController', 'supprimer'],
    'evenement-ressource' => ['EvenementController', 'ressource'],
    'evenement-ressource-supprimer' => ['EvenementController', 'supprimerRessource'],
    'admin-evenements' => ['AdminEvenementController'],
    'admin-evenement' => ['AdminEvenementController', 'detail'],
    'admin-evenement-form' => ['AdminEvenementController', 'formulaire'],
    'admin-evenement-supprimer' => ['AdminEvenementController', 'supprimer'],
    'admin-evenement-approuver' => ['AdminEvenementController', 'approuver'],
    'admin-evenement-rejeter' => ['AdminEvenementController', 'rejeter'],
    'admin-evenements-calendrier' => ['AdminEvenementController', 'calendrier'],
    'admin-ressources' => ['AdminEvenementController', 'ressources'],
    'admin-ressource-form' => ['AdminEvenementController', 'ressourceForm'],
    'admin-ressource-supprimer' => ['AdminEvenementController', 'ressourceSupprimer'],
    'admin-participants' => ['AdminEvenementController', 'participants'],
    'admin-participants-export' => ['AdminEvenementController', 'export'],
    'admin-participation-supprimer' => ['AdminEvenementController', 'participationSupprimer'],

    // Module Compteurs / Relevés intégré au routeur principal
    'compteurs-stats' => ['CompteursDashboardController', 'statistics'],
    'compteurs' => ['CompteurController', 'index'],
    'compteur-form' => ['CompteurController', 'form'],
    'compteur-save' => ['CompteurController', 'save'],
    'compteur-delete' => ['CompteurController', 'delete'],
    'export-compteurs' => ['CompteurController', 'export'],
    'releves' => ['ReleveController', 'index'],
    'releve-form' => ['ReleveController', 'form'],
    'releve-save' => ['ReleveController', 'save'],
    'releve-delete' => ['ReleveController', 'delete'],
    'export-releves' => ['ReleveController', 'export'],
];
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $relative = substr($class, strlen($prefix));
    if (strncmp($relative, 'Helpers\\', 8) === 0) {
        $file = __DIR__ . '/helpers/' . str_replace('\\', '/', substr($relative, 8)) . '.php';
    } else {
        $file = __DIR__ . '/app/' . str_replace('\\', '/', $relative) . '.php';
    }
    if (is_file($file)) require_once $file;
});
require_once __DIR__ . '/helpers/compteurs_helpers.php';
require_once __DIR__ . '/helpers/zones_helpers.php';
require_once __DIR__ . '/helpers/evenements_helpers.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
if (!empty($_SESSION['id_user'])) {
    $u=(new \App\Controllers\UtilisateurC())->getUtilisateur($_SESSION['id_user']);
    $s=(new \App\Controllers\AuthentificationC())->lire($_SESSION['id_user']);
    if (!$u || $u['statut']!=='actif' || !isset($_SESSION['auth_version'],$_SESSION['auth_password_hash'])
        || $_SESSION['auth_version']!==$s->getVersion()
        || !hash_equals($_SESSION['auth_password_hash'],hash('sha256',$u['mot_de_passe']))) {
        $_SESSION=[]; session_regenerate_id(true); redirect('signin');
    }
    $_SESSION['role']=$u['role'];
}
if (isset($_SESSION['last_activity']) && time()-$_SESSION['last_activity']>1800) {
    $_SESSION=[]; session_regenerate_id(true); redirect('signin');
}
$_SESSION['last_activity']=time();


// Accueil : dashboard si connecte, connexion sinon.
$default = !empty($_SESSION['id_user']) ? 'dashboard' : 'signin';
$page = (isset($_GET['page']) && is_string($_GET['page'])) ? $_GET['page'] : $default;

if (!isset($routes[$page])) {
    http_response_code(404);
    require_once __DIR__ . '/app/Views/frontend/pages/404.php';
    exit;
}

$route = $routes[$page];
$action         = $route[1] ?? 'index';

\App\Controllers\Router::dispatch($route[0], $action);

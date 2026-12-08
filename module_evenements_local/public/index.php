<?php
define('ESPACE', 'front');
// FRONT OFFICE — espace citoyen sans connexion : module Événements (liste, détails, formulaire d'inscription, « Mes événements »)
// et module Ressources (page dédiée en lecture seule — aucune écriture possible depuis cet espace)
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../controllers/Auth.php';
require_once __DIR__ . '/../controllers/UtilisateurC.php';
require_once __DIR__ . '/../controllers/EvenementC.php';
require_once __DIR__ . '/../controllers/RessourceEvenementC.php';
require_once __DIR__ . '/../controllers/ParticipationC.php';

$a = $_GET['a'] ?? 'home';
$id = (int)($_GET['id'] ?? 0);
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post) csrf_check();

function vue(string $v, array $d): void { render($v, $d, 'front/layout'); }

try {
    if (in_array($a, ['login', 'register', 'logout'], true)) redirect('index.php');   // plus d'écran de connexion
    $ec = new EvenementC();
    $rc = new RessourceEvenementC();
    $pc = new ParticipationC();
    $uc = new UtilisateurC();

    // Participant courant : mémorisé en session après sa première inscription (aucun compte, aucun mot de passe)
    $pid = (int)($_SESSION['participant_id'] ?? 0);
    $GLOBALS['participant'] = $pid ? $uc->trouver($pid) : null;

    // Page « détails » d'un événement publié (avec formulaire d'inscription et erreurs éventuelles)
    $afficher = function (int $id, array $err = [], int $nb = 1, ?Utilisateur $part = null) use ($ec, $pc, $pid) {
        $ev = $ec->trouver($id);
        if (!$ev || in_array($ev['statut'], ['en_attente', 'rejete'], true)) { http_response_code(404); exit('Événement introuvable.'); }
        $c = $GLOBALS['participant'];
        $part ??= $c ? new Utilisateur(null, $c['nom'], $c['prenom'], $c['email'], $c['telephone']) : new Utilisateur();
        vue('front/show', ['ev' => $ev, 'inscrits' => $pc->totalPlaces($id),
            'moi' => $pid ? $pc->inscriptionDe($pid, $id) : null, 'part' => $part,
            'err' => $err, 'nb' => $nb, 'titre' => $ev['titre'], 'crumb' => $ev['titre']]);
    };

    if ($a === 'show') {
        $afficher($id);

    } elseif ($a === 'participer') {                       // Formulaire d'inscription (prénom, nom, e-mail, téléphone, personnes)
        if (!$post) redirect('index.php?a=show&id=' . $id);
        $part = Utilisateur::fromPost($_POST);
        $nb = (int)($_POST['nb_personnes'] ?? 0);
        $err = $part->validerCoordonnees();
        $uid = 0;
        if (!$err) {
            $exist = $uc->trouverParEmail($part->email);
            if ($exist && $exist['role'] !== 'user') $err['email'] = 'Cette adresse e-mail ne peut pas être utilisée pour une inscription.';
            elseif ($exist && (int)$exist['id'] !== $pid)        // e-mail déjà pris par un autre participant : on ne rattache JAMAIS la session à son compte
                $err['email'] = 'Cette adresse e-mail est déjà utilisée par un autre participant. Utilisez une autre adresse.';
            elseif ($exist && !$exist['actif']) $err['email'] = 'Ce compte est désactivé : inscription impossible.';
            elseif ($exist) $uid = (int)$exist['id'];
            elseif ($uc->trouverParTelephone($part->telephone))       // téléphone UNIQUE dans la table utilisateur du groupe
                $err['telephone'] = 'Ce numéro de téléphone est déjà utilisé par un autre participant.';
            else {
                $part->mot_de_passe = bin2hex(random_bytes(12));          // pas de compte : mot de passe aléatoire inutilisable
                $uc->creer($part);
                $uid = (int)$uc->trouverParEmail($part->email)['id'];
            }
        }
        if (!$err) {
            $err = $pc->inscrire($id, $uid, $nb);
            if (!$err) {
                $_SESSION['participant_id'] = $uid;
                flash('Inscription confirmée pour ' . $nb . ' personne' . ($nb > 1 ? 's' : '') . '.');
                redirect('index.php?a=show&id=' . $id);
            }
        }
        $afficher($id, $err, $nb, $part);

    } elseif ($a === 'ressources') {                       // MODULE RESSOURCES : consultation seule (GET uniquement)
        $q = trim($_GET['q'] ?? ''); $ty = $_GET['type'] ?? ''; $evf = (int)($_GET['evenement_id'] ?? 0);
        vue('front/ressources', ['rows' => $rc->lister($evf, $q, $ty, true),            // événements publiés uniquement
            'events' => $ec->lister('', '', 'date_debut', true), 'q' => $q, 'ty' => $ty, 'ev' => $evf,
            'titre' => 'Ressources', 'section' => 'ressources']);

    } elseif ($a === 'mes') {                              // Mes événements (participant mémorisé en session)
        vue('front/mes', ['rows' => $pid ? $pc->mesEvenements($pid) : [], 'titre' => 'Mes événements', 'crumb' => 'Mes événements']);

    } else {                                               // Liste des événements publiés
        $q = trim($_GET['q'] ?? '');
        $ph = $_GET['phase'] ?? '';
        $all = $ec->lister($q, '', 'date_debut', true);
        foreach ($all as &$r) $r['phase'] = phase($r);
        unset($r);
        $count = array_count_values(array_column($all, 'phase'));
        $rows = isset(PHASES[$ph]) ? array_values(array_filter($all, fn($r) => $r['phase'] === $ph)) : $all;
        $ordre = ['en_cours' => 0, 'planifie' => 1, 'termine' => 2, 'annule' => 3];
        usort($rows, fn($a, $b) => [$ordre[$a['phase']], $a['date_debut']] <=> [$ordre[$b['phase']], $b['date_debut']]);
        vue('front/home', ['rows' => $rows, 'count' => $count, 'q' => $q, 'ph' => $ph, 'titre' => 'Événements']);
    }
} catch (PDOException $ex) {
    http_response_code(500);
    error_log($ex->getMessage());
    exit('Erreur base de données. Vérifiez que MySQL est démarré et que sql/schema.sql est importé.');
}

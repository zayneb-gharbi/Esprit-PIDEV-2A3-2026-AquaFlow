<?php
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/../models/UtilisateurModel.php';
require_once __DIR__ . '/../models/EvenementModel.php';
require_once __DIR__ . '/../models/RessourceEvenementModel.php';
require_once __DIR__ . '/../models/ParticipationModel.php';

class BackController
{
    private EvenementModel $ec;
    private string $a;
    private int $id;
    private bool $post;

    public function run(): void
    {
        try {
            $this->a = $_GET['a'] ?? 'index';
            $this->id = (int)($_GET['id'] ?? 0);
            $this->post = $_SERVER['REQUEST_METHOD'] === 'POST';
            if ($this->post) csrf_check();
            $this->ec = new EvenementModel();
            if ($this->a === 'login' || $this->a === 'logout') redirect('admin.php');
            Auth::auto('admin');
            Auth::exigerStaff();
            $GLOBALS['nb_attente'] = Auth::estAdmin() ? $this->ec->compterAttente() : 0;
            match ($_GET['c'] ?? 'evenement') {
                'evenement' => $this->evenement(),
                'ressource' => $this->ressource(),
                'participation' => $this->participation(),
                default => exit(http_response_code(404) . 'Page introuvable'),
            };
        } catch (PDOException $ex) {
            http_response_code(500);
            error_log($ex->getMessage());
            exit('Erreur base de données. Vérifiez MySQL et sql/schema.sql.');
        }
    }

    private function evenement(): void
    {
        $ec = $this->ec;
        $a = $this->a;
        $id = $this->id;
        $post = $this->post;
        switch ($a) {
            case 'index':
                $q = trim($_GET['q'] ?? ''); $s = $_GET['statut'] ?? ''; $t = $_GET['tri'] ?? 'date_debut';
                render('evenements/index', ['rows' => $ec->lister($q, $s, $t), 'st' => $ec->stats(), 'q' => $q, 's' => $s, 't' => $t, 'titre' => 'Événements']);
                break;
            case 'calendrier':
                [$annee, $mois] = mois_demande();
                render('evenements/calendrier', ['events' => array_values(array_filter($ec->lister(), fn($x) => $x['statut'] !== 'rejete')),
                    'annee' => $annee, 'mois' => $mois, 'titre' => 'Calendrier']);
                break;
            case 'show':
                $ev = $ec->trouver($id) ?? exit(http_response_code(404) . 'Introuvable');
                render('evenements/show', ['ev' => $ev, 'prep' => $ec->indicePreparation($ev),
                    'parts' => Auth::estAdmin() ? (new ParticipationModel())->lister($id) : [], 'titre' => $ev['titre']]);
                break;
            case 'create':
            case 'edit':
                $edit = $a === 'edit';
                $obj = new Evenement(); $err = []; $row = null;
                if ($edit) {
                    $row = $ec->trouver($id) ?? exit(http_response_code(404) . 'Introuvable');
                    if (!Auth::peutGererEvenement($row)) { flash('Action non autorisée sur cet événement.', 'err'); redirect('admin.php?c=evenement'); }
                    $obj = new Evenement($row['id'], $row['titre'], (string)$row['description'], $row['lieu'], $row['date_debut'],
                        $row['date_fin'], (int)$row['capacite_max'], $row['statut'], $row['categorie'], $row['createur_id']);
                } elseif (Auth::estPlombier()) {
                    $obj->setStatut('en_attente');
                }
                if ($post) {
                    $obj = Evenement::fromPost($_POST);
                    if ($edit) { $obj->setId($id); $obj->setCreateurId($row['createur_id']); }
                    // Statut imposé par le rôle : un plombier crée toujours « En attente de validation »
                    if (!Auth::estAdmin()) $obj->setStatut('en_attente');
                    elseif ($edit && in_array($row['statut'], ['en_attente', 'rejete'], true)) $obj->setStatut($row['statut']);
                    elseif (!isset(Evenement::STATUTS_ADMIN[$obj->getStatut()])) $obj->setStatut('planifie');
                    $err = $obj->valider(!$edit) + $ec->verifierRegles($obj);
                    if (!$err) {
                        if ($edit) $ec->modifier($obj); else $ec->ajouter($obj, Auth::id());
                        flash($edit ? 'Événement modifié.' : (Auth::estAdmin() ? 'Événement créé.' : 'Événement envoyé : il sera publié après validation de l\'administrateur.'));
                        redirect('admin.php?c=evenement');
                    }
                }
                render('evenements/form', ['obj' => $obj, 'err' => $err, 'edit' => $edit, 'titre' => $edit ? 'Modifier l\'événement' : 'Nouvel événement']);
                break;
            case 'delete':
                if (!$post) redirect('admin.php?c=evenement');
                $ev = $ec->trouver($id) ?? exit('Introuvable');
                if (!Auth::peutGererEvenement($ev)) flash('Action non autorisée sur cet événement.', 'err');
                elseif ($msg = $ec->peutSupprimer($ev)) flash($msg, 'err');
                else { $ec->supprimer($id); flash('Événement supprimé.'); }
                redirect('admin.php?c=evenement');
            case 'approuver':
            case 'rejeter':
                if (!$post) redirect('admin.php?c=evenement');
                Auth::exigerAdmin();
                $ev = $ec->trouver($id);
                if (!$ev || $ev['statut'] !== 'en_attente') flash('Cet événement n\'est pas en attente de validation.', 'err');
                elseif ($a === 'approuver' && strtotime($ev['date_fin']) < time()) flash('Impossible d\'approuver : la date de l\'événement est passée.', 'err');
                elseif ($a === 'approuver' && ($prep = $ec->indicePreparation($ev))['score'] < Evenement::SEUIL_PREPARATION)
                    flash('Impossible d\'approuver : indice de préparation ' . $prep['score'] . '/100 (minimum ' . Evenement::SEUIL_PREPARATION . '). Complétez les ressources de l\'événement.', 'err');
                elseif ($a === 'approuver') { $ec->changerStatut($id, 'planifie'); flash('Événement approuvé et publié.'); }
                else { $ec->changerStatut($id, 'rejete'); flash('Événement rejeté.'); }
                redirect('admin.php?c=evenement');
            default: http_response_code(404); exit('Page introuvable');
        }
    }

    private function ressource(): void
    {
        $ec = $this->ec;
        $a = $this->a;
        $id = $this->id;
        $post = $this->post;
        $rc = new RessourceEvenementModel();
        switch ($a) {
            case 'index':
                $evf = (int)($_GET['evenement_id'] ?? 0); $q = trim($_GET['q'] ?? ''); $ty = $_GET['type'] ?? '';
                render('ressources/index', ['rows' => $rc->lister($evf, $q, $ty), 'events' => $ec->lister(), 'ev' => $evf, 'q' => $q, 'ty' => $ty,
                    'titre' => Auth::estAdmin() ? 'Gestion des ressources' : 'Ressources']);
                break;
            case 'create':
            case 'edit':
                Auth::exigerAdmin();
                $edit = $a === 'edit';
                $obj = new RessourceEvenement(null, (int)($_GET['evenement_id'] ?? 0)); $err = [];
                if ($edit) {
                    $row = $rc->trouver($id) ?? exit(http_response_code(404) . 'Introuvable');
                    $obj = new RessourceEvenement($row['id'], $row['evenement_id'], $row['nom'], $row['type'], (int)$row['quantite'], (float)$row['cout_unitaire'], $row['statut']);
                }
                if ($post) {
                    $obj = RessourceEvenement::fromPost($_POST);
                    if ($edit) $obj->setId($id);
                    $err = $obj->valider();
                    if (!$err) $err = $rc->verifierRegles($obj);
                    if (!$err) {
                        $edit ? $rc->modifier($obj) : $rc->ajouter($obj);
                        flash($edit ? 'Ressource modifiée.' : 'Ressource ajoutée.');
                        redirect('admin.php?c=ressource&evenement_id=' . $obj->getEvenementId());
                    }
                }
                render('ressources/form', ['obj' => $obj, 'err' => $err, 'edit' => $edit, 'events' => $ec->lister(), 'titre' => $edit ? 'Modifier la ressource' : 'Nouvelle ressource']);
                break;
            case 'delete':
                if (!$post) redirect('admin.php?c=ressource');
                Auth::exigerAdmin();
                $row = $rc->trouver($id) ?? exit('Introuvable');
                $rc->supprimer($id);
                flash('Ressource supprimée.');
                redirect('admin.php?c=ressource&evenement_id=' . $row['evenement_id']);
            default: http_response_code(404); exit('Page introuvable');
        }
    }

    private function participation(): void
    {
        $ec = $this->ec;
        $a = $this->a;
        $id = $this->id;
        $post = $this->post;
        Auth::exigerAdmin();                     // coordonnées privées : administrateur uniquement
        $pc = new ParticipationModel();
        switch ($a) {
            case 'index':
                $evf = (int)($_GET['evenement_id'] ?? 0); $q = trim($_GET['q'] ?? '');
                render('participations/index', ['rows' => $pc->lister($evf, $q), 'events' => $ec->lister(), 'ev' => $evf, 'q' => $q, 'titre' => 'Participants']);
                break;
            case 'export':
                $pc->exporterExcel((int)($_GET['evenement_id'] ?? 0));
                exit;
            case 'delete':
                if (!$post) redirect('admin.php?c=participation');
                $pc->supprimer($id);
                flash('Inscription supprimée.');
                redirect('admin.php?c=participation&evenement_id=' . (int)($_POST['evenement_id'] ?? 0));
            default: http_response_code(404); exit('Page introuvable');
        }
    }
}

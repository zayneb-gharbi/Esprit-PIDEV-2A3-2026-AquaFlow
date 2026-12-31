<?php
namespace App\Controllers;

require_once __DIR__ . '/AdminBaseController.php';

use App\Helpers\XlsxExporter;
use App\Models\Evenement;
use App\Models\EvenementModel;
use App\Models\ParticipationModel;
use App\Models\RessourceEvenement;
use App\Models\RessourceEvenementModel;

/** Back Office : événements, ressources et participants (administrateur). */
class AdminEvenementController extends AdminBaseController
{
    private EvenementModel $ec;
    private RessourceEvenementModel $rc;
    private ParticipationModel $pc;
    private int $id;
    private int $uid;
    private bool $post;

    public function __construct()
    {
        $this->requireAdmin(new UtilisateurC());
        $this->uid = (int) $_SESSION['id_user'];
        $this->id = (int) ($_GET['id'] ?? 0);
        $this->post = $_SERVER['REQUEST_METHOD'] === 'POST';
        if ($this->post && !verifyCsrf($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            exit('Formulaire expiré. Rechargez la page.');
        }
        $this->ec = new EvenementModel();
        $this->rc = new RessourceEvenementModel();
        $this->pc = new ParticipationModel();
    }

    private function vue(string $page, string $view, string $titre, array $data = []): void
    {
        $this->page = $page;
        $this->render('evenements/' . $view, $data + ['title' => $titre . ' | AquaFlow', 'titre' => $titre, 'flash' => takeFlash()]);
    }

    private function param(string $nom, string $defaut = ''): string
    {
        $v = $_GET[$nom] ?? $defaut;
        return is_string($v) ? trim($v) : $defaut;
    }

    private function trouverOuRetour(?array $row, string $page): array
    {
        if (!$row) { setFlash('Élément introuvable.', 'error'); redirect($page); }
        return $row;
    }

    // ---------- Événements ----------
    public function index(): void
    {
        $q = $this->param('q'); $s = $this->param('statut'); $t = $this->param('tri', 'date_debut');
        $this->vue('admin-evenements', 'liste', 'Événements',
            ['rows' => $this->ec->lister($q, $s, $t), 'st' => $this->ec->stats(), 'q' => $q, 's' => $s, 't' => $t]);
    }

    public function calendrier(): void
    {
        [$annee, $mois] = mois_demande();
        $this->vue('admin-evenements-calendrier', 'calendrier', 'Calendrier des événements', [
            'events' => array_values(array_filter($this->ec->lister(), fn($x) => $x['statut'] !== 'rejete')),
            'annee' => $annee, 'mois' => $mois]);
    }

    public function detail(): void
    {
        $ev = $this->trouverOuRetour($this->ec->trouver($this->id), 'admin-evenements');
        $this->vue('admin-evenements', 'detail', $ev['titre'],
            ['ev' => $ev, 'prep' => $this->ec->indicePreparation($ev), 'parts' => $this->pc->lister($this->id)]);
    }

    /** CREATE et UPDATE */
    public function formulaire(): void
    {
        $edit = $this->id > 0;
        $obj = new Evenement(); $err = []; $row = null;
        if ($edit) {
            $row = $this->trouverOuRetour($this->ec->trouver($this->id), 'admin-evenements');
            $obj = Evenement::fromRow($row);
        }
        if ($this->post) {
            $obj = Evenement::fromPost($_POST);
            $obj->setId($edit ? $this->id : null);
            if ($edit) $obj->setCreateurId($row['createur_id']);
            if ($edit && in_array($row['statut'], ['en_attente', 'rejete'], true)) $obj->setStatut($row['statut']);
            elseif (!isset(Evenement::STATUTS_ADMIN[$obj->getStatut()])) $obj->setStatut('planifie');
            $err = $obj->valider(!$edit) + $this->ec->verifierRegles($obj);
            if (!$err) {
                if ($edit) $this->ec->modifier($obj); else $this->ec->ajouter($obj, $this->uid);
                logActivity($this->uid, $edit ? 'Modification d’événement' : 'Création d’événement', $obj->getTitre());
                setFlash($edit ? 'Événement modifié.' : 'Événement créé.');
                redirect('admin-evenements');
            }
        }
        $this->vue('admin-evenements', 'form', $edit ? 'Modifier l’événement' : 'Nouvel événement', ['obj' => $obj, 'err' => $err, 'edit' => $edit]);
    }

    public function supprimer(): void
    {
        if ($this->post) {
            $ev = $this->trouverOuRetour($this->ec->trouver($this->id), 'admin-evenements');
            if ($msg = $this->ec->peutSupprimer($ev)) {
                setFlash($msg, 'error');
            } else {
                $this->ec->supprimer($this->id);
                logActivity($this->uid, 'Suppression d’événement', $ev['titre']);
                setFlash('Événement supprimé.');
            }
        }
        redirect('admin-evenements');
    }

    public function approuver(): void
    {
        if ($this->post) {
            $ev = $this->ec->trouver($this->id);
            if (!$ev || $ev['statut'] !== 'en_attente') {
                setFlash('Cet événement n’est pas en attente de validation.', 'error');
            } elseif (strtotime($ev['date_fin']) < time()) {
                setFlash('Impossible d’approuver : la date de l’événement est passée.', 'error');
            } elseif (($prep = $this->ec->indicePreparation($ev))['score'] < Evenement::SEUIL_PREPARATION) {
                setFlash('Impossible d’approuver : indice de préparation ' . $prep['score'] . '/100 (minimum ' . Evenement::SEUIL_PREPARATION . '). Complétez les ressources.', 'error');
            } else {
                $this->ec->changerStatut($this->id, 'planifie');
                logActivity($this->uid, 'Approbation d’événement', $ev['titre']);
                setFlash('Événement approuvé et publié.');
            }
        }
        redirect('admin-evenements');
    }

    public function rejeter(): void
    {
        if ($this->post) {
            $ev = $this->ec->trouver($this->id);
            if (!$ev || $ev['statut'] !== 'en_attente') {
                setFlash('Cet événement n’est pas en attente de validation.', 'error');
            } else {
                $this->ec->changerStatut($this->id, 'rejete');
                logActivity($this->uid, 'Rejet d’événement', $ev['titre']);
                setFlash('Événement rejeté.');
            }
        }
        redirect('admin-evenements');
    }

    // ---------- Ressources ----------
    public function ressources(): void
    {
        $evf = (int) ($_GET['evenement_id'] ?? 0); $q = $this->param('q'); $ty = $this->param('type');
        $this->vue('admin-ressources', 'ressources', 'Gestion des ressources',
            ['rows' => $this->rc->lister($evf, $q, $ty), 'events' => $this->ec->lister(), 'ev' => $evf, 'q' => $q, 'ty' => $ty]);
    }

    public function ressourceForm(): void
    {
        $edit = $this->id > 0;
        $obj = new RessourceEvenement(null, (int) ($_GET['evenement_id'] ?? 0)); $err = [];
        if ($edit) {
            $row = $this->trouverOuRetour($this->rc->trouver($this->id), 'admin-ressources');
            $obj = RessourceEvenement::fromRow($row);
        }
        if ($this->post) {
            $obj = RessourceEvenement::fromPost($_POST);
            $obj->setId($edit ? $this->id : null);
            $err = $obj->valider() ?: $this->rc->verifierRegles($obj);
            if (!$err) {
                $edit ? $this->rc->modifier($obj) : $this->rc->ajouter($obj);
                setFlash($edit ? 'Ressource modifiée.' : 'Ressource ajoutée.');
                redirect('admin-ressources&evenement_id=' . $obj->getEvenementId());
            }
        }
        $this->vue('admin-ressources', 'ressource_form', $edit ? 'Modifier la ressource' : 'Nouvelle ressource',
            ['obj' => $obj, 'err' => $err, 'edit' => $edit, 'events' => $this->ec->lister()]);
    }

    public function ressourceSupprimer(): void
    {
        if (!$this->post) redirect('admin-ressources');
        $row = $this->trouverOuRetour($this->rc->trouver($this->id), 'admin-ressources');
        $this->rc->supprimer($this->id);
        setFlash('Ressource supprimée.');
        redirect('admin-ressources&evenement_id=' . (int) $row['evenement_id']);
    }

    // ---------- Participants ----------
    public function participants(): void
    {
        $evf = (int) ($_GET['evenement_id'] ?? 0); $q = $this->param('q');
        $this->vue('admin-participants', 'participants', 'Participants',
            ['rows' => $this->pc->lister($evf, $q), 'events' => $this->ec->lister(), 'ev' => $evf, 'q' => $q]);
    }

    public function export(): void
    {
        $evf = (int) ($_GET['evenement_id'] ?? 0);
        $lignes = [];
        foreach ($this->pc->lister($evf) as $r) {
            $lignes[] = [$r['evenement_titre'], $r['nom'], $r['prenom'], $r['email'], $r['telephone'], (int) $r['nb_personnes'], $r['date_inscription']];
        }
        XlsxExporter::send('participants' . ($evf ? "_evenement_$evf" : '') . '.xlsx', 'Participants',
            ['Événement', 'Nom', 'Prénom', 'E-mail', 'Téléphone', 'Personnes', 'Date inscription'], $lignes);
    }

    public function participationSupprimer(): void
    {
        if ($this->post) {
            $this->pc->supprimer($this->id);
            setFlash('Inscription supprimée.');
        }
        redirect('admin-participants&evenement_id=' . (int) ($_POST['evenement_id'] ?? 0));
    }
}

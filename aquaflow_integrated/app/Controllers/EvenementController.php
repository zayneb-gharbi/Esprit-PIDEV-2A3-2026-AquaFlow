<?php
namespace App\Controllers;

require_once __DIR__ . '/Controller.php';

use App\Models\Evenement;
use App\Models\EvenementModel;
use App\Models\Participation;
use App\Models\ParticipationModel;
use App\Models\RessourceEvenement;
use App\Models\RessourceEvenementModel;

/** Front Office : événements et ressources (citoyen et plombier). */
class EvenementController extends Controller
{
    private EvenementModel $ec;
    private RessourceEvenementModel $rc;
    private ParticipationModel $pc;
    private int $id;
    private int $pid;
    private bool $post;

    public function __construct()
    {
        requireLogin();
        // l'administrateur gère les événements dans le back office
        if (($_SESSION['role'] ?? '') === 'A') redirect('admin-evenements');
        $this->pid = (int) $_SESSION['id_user'];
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

    private function param(string $nom): string
    {
        $v = $_GET[$nom] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    public function index(): void
    {
        $q = $this->param('q');
        $ph = $this->param('phase');
        $all = $this->ec->lister($q, '', 'date_debut', true);
        foreach ($all as &$r) $r['phase'] = phase($r);
        unset($r);
        $rows = isset(PHASES[$ph]) ? array_values(array_filter($all, fn($r) => $r['phase'] === $ph)) : $all;
        $ordre = ['en_cours' => 0, 'planifie' => 1, 'termine' => 2, 'annule' => 3];
        usort($rows, fn($a, $b) => [$ordre[$a['phase']], $a['date_debut']] <=> [$ordre[$b['phase']], $b['date_debut']]);
        $this->vue('evenements', 'liste', 'Événements', ['rows' => $rows, 'q' => $q, 'ph' => $ph,
            'estPlombier' => ($_SESSION['role'] ?? '') === 'P']);
    }

    public function detail(): void
    {
        $this->afficher($this->id);
    }

    private function afficher(int $id, array $err = [], int $nb = 1): void
    {
        $ev = $this->ec->trouver($id);
        if (!$ev || in_array($ev['statut'], ['en_attente', 'rejete'], true)) {
            setFlash('Événement introuvable.', 'error');
            redirect('evenements');
        }
        $this->vue('evenements', 'detail', $ev['titre'], ['ev' => $ev, 'inscrits' => $this->pc->totalPlaces($id),
            'moi' => $this->pc->inscriptionDe($this->pid, $id), 'err' => $err, 'nb' => $nb]);
    }

    public function participer(): void
    {
        if (!$this->post) redirect('evenement&id=' . $this->id);
        $nb = (int) ($_POST['nb_personnes'] ?? 0);
        $err = $this->pc->inscrire(new Participation(null, $this->id, $this->pid, $nb));
        if ($err) {
            $this->afficher($this->id, $err, $nb);
            return;
        }
        logActivity($this->pid, 'Inscription à un événement', 'Événement #' . $this->id);
        setFlash('Inscription confirmée pour ' . $nb . ' personne' . ($nb > 1 ? 's' : '') . '.');
        redirect('evenement&id=' . $this->id);
    }

    /** Annulation d'une inscription (POST uniquement) */
    public function annuler(): void
    {
        if ($this->post) {
            $ev = $this->ec->trouver($this->id);
            if ($ev && phase($ev) !== 'termine' && $this->pc->annuler($this->pid, $this->id)) {
                logActivity($this->pid, 'Annulation d’inscription', 'Événement #' . $this->id);
                setFlash('Votre inscription est annulée.');
            } else {
                setFlash('Annulation impossible : délai de 24 heures dépassé ou événement terminé.', 'error');
            }
        }
        redirect('evenement&id=' . $this->id);
    }

    public function billet(): void
    {
        $ev = $this->ec->trouver($this->id);
        $moi = $this->pc->inscriptionDe($this->pid, $this->id);
        if (!$ev || !$moi) {
            setFlash('Aucune inscription trouvée pour cet événement.', 'error');
            redirect('mes-evenements');
        }
        $this->vue('mes-evenements', 'billet', 'Mon billet', ['ev' => $ev, 'moi' => $moi,
            'pt' => ['prenom' => $_SESSION['prenom'] ?? '', 'nom' => $_SESSION['nom'] ?? '']]);
    }

    public function mes(): void
    {
        $this->vue('mes-evenements', 'mes', 'Mes événements', ['rows' => $this->pc->mesEvenements($this->pid)]);
    }

    public function calendrier(): void
    {
        [$annee, $mois] = mois_demande();
        $this->vue('evenements-calendrier', 'calendrier', 'Calendrier',
            ['events' => $this->ec->lister('', '', 'date_debut', true), 'annee' => $annee, 'mois' => $mois]);
    }

    public function ressources(): void
    {
        $q = $this->param('q'); $ty = $this->param('type'); $evf = (int) ($_GET['evenement_id'] ?? 0);
        $this->vue('evenements-ressources', 'ressources', 'Ressources', [
            'rows' => $this->rc->lister($evf, $q, $ty, true), 'events' => $this->ec->lister('', '', 'date_debut', true),
            'q' => $q, 'ty' => $ty, 'ev' => $evf]);
    }

    // ---------- Propositions : réservées au plombier ----------
    private function exigerPlombier(): void
    {
        if (($_SESSION['role'] ?? '') !== 'P') {
            http_response_code(403);
            exit('Action réservée au plombier.');
        }
    }

    /** Arrête la requête si l'événement n'est pas une proposition en attente du plombier connecté */
    private function maProposition(int $id): array
    {
        $this->exigerPlombier();
        $ev = $this->ec->trouver($id);
        if (!$ev || (int) $ev['createur_id'] !== $this->pid || $ev['statut'] !== 'en_attente') {
            http_response_code(403);
            exit('Action non autorisée.');
        }
        return $ev;
    }

    /** READ : mes propositions avec leurs ressources (jointure) */
    public function propositions(): void
    {
        $this->exigerPlombier();
        $rows = $this->ec->lister('', '', 'date_debut', false, $this->pid);
        foreach ($rows as &$r) $r['ressources'] = $this->rc->lister((int) $r['id']);
        unset($r);
        $this->vue('mes-propositions', 'propositions', 'Mes propositions', ['rows' => $rows]);
    }

    /** CREATE et UPDATE d'un événement */
    public function proposer(): void
    {
        $this->exigerPlombier();
        $obj = new Evenement(); $err = [];
        if ($this->id) {
            $v = $this->maProposition($this->id);
            $obj = Evenement::fromRow($v);
        }
        if ($this->post) {
            $obj = Evenement::fromPost($_POST);
            $obj->setId($this->id ?: null);
            $obj->setStatut('en_attente');        // imposé par le serveur
            $err = $obj->valider(true) + $this->ec->verifierRegles($obj);
            if (!$err) {
                $this->id ? $this->ec->modifier($obj) : $this->ec->ajouter($obj, $this->pid);
                logActivity($this->pid, 'Proposition d’événement', $obj->getTitre());
                setFlash('Proposition enregistrée : en attente de validation.');
                redirect('mes-propositions');
            }
        }
        $this->vue('mes-propositions', 'proposer', $this->id ? 'Modifier ma proposition' : 'Proposer un événement', ['obj' => $obj, 'err' => $err]);
    }

    /** DELETE d'un événement (ses ressources sont supprimées en cascade) */
    public function supprimer(): void
    {
        if ($this->post) {
            $this->maProposition($this->id);
            $this->ec->supprimer($this->id);
            setFlash('Proposition supprimée.');
        }
        redirect('mes-propositions');
    }

    /** CREATE et UPDATE d'une ressource */
    public function ressource(): void
    {
        $eid = (int) ($_GET['evenement_id'] ?? 0);
        $ev = $this->maProposition($eid);
        $obj = new RessourceEvenement(null, $eid); $err = [];
        if ($this->id) {
            $v = $this->rc->trouver($this->id);
            if (!$v || (int) $v['evenement_id'] !== $eid) { http_response_code(403); exit('Action non autorisée.'); }
            $obj = RessourceEvenement::fromRow($v);
        }
        if ($this->post) {
            $obj = RessourceEvenement::fromPost($_POST);
            $obj->setId($this->id ?: null);
            $obj->setEvenementId($eid);
            $obj->setStatut('reserve');           // seule l'administration confirme
            $err = $obj->valider() ?: $this->rc->verifierRegles($obj);
            if (!$err) {
                $this->id ? $this->rc->modifier($obj) : $this->rc->ajouter($obj);
                setFlash('Ressource enregistrée.');
                redirect('mes-propositions');
            }
        }
        $this->vue('mes-propositions', 'ressource_form', 'Ressource', ['obj' => $obj, 'ev' => $ev, 'err' => $err]);
    }

    /** DELETE d'une ressource */
    public function supprimerRessource(): void
    {
        $r = $this->rc->trouver($this->id);
        if ($this->post && $r) {
            $this->maProposition((int) $r['evenement_id']);
            $this->rc->supprimer($this->id);
            setFlash('Ressource supprimée.');
        }
        redirect('mes-propositions');
    }
}

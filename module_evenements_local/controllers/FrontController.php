<?php
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/../models/UtilisateurModel.php';
require_once __DIR__ . '/../models/EvenementModel.php';
require_once __DIR__ . '/../models/RessourceEvenementModel.php';
require_once __DIR__ . '/../models/ParticipationModel.php';

function vue(string $v, array $d): void { render($v, $d, 'front/layout'); }

class FrontController
{
    private EvenementModel $ec;
    private string $a;
    private int $id;
    private bool $post;
    private RessourceEvenementModel $rc;
    private ParticipationModel $pc;
    private UtilisateurModel $uc;
    private int $pid;

    public function run(): void
    {
        try {
            $this->a = $_GET['a'] ?? 'home';
            $this->id = (int)($_GET['id'] ?? 0);
            $this->post = $_SERVER['REQUEST_METHOD'] === 'POST';
            if ($this->post) csrf_check();
            $this->ec = new EvenementModel();
            $this->rc = new RessourceEvenementModel();
            $this->pc = new ParticipationModel();
            $this->uc = new UtilisateurModel();
            // Démonstration sans connexion : ?profil=plombier ou ?profil=citoyen (à retirer avec la connexion)
            $profil = $_GET['profil'] ?? '';
            if (in_array($profil, ['plombier', 'citoyen'], true)) {
                Auth::deconnecter();
                Auth::auto($profil === 'plombier' ? 'plombier' : 'user');
                redirect('index.php');
            }
            Auth::auto('user');
            $this->pid = Auth::id();
            $GLOBALS['participant'] = $this->uc->trouver($this->pid);
            // Propositions : réservées au plombier
            if (in_array($this->a, ['propositions', 'proposer', 'supprimer', 'ressource', 'supprimer_ressource'], true) && !Auth::estPlombier()) {
                http_response_code(403);
                exit('Action réservée au plombier.');
            }
            match ($this->a) {
                'show' => $this->detail(),
                'participer' => $this->participer(),
                'ressources' => $this->ressources(),
                'calendrier' => $this->calendrier(),
                'billet' => $this->billet(),
                'mes' => $this->mes(),
                'annuler' => $this->annuler(),
                'propositions' => $this->propositions(),
                'proposer' => $this->proposer(),
                'supprimer' => $this->supprimer(),
                'ressource' => $this->ressource(),
                'supprimer_ressource' => $this->supprimerRessource(),
                default => $this->accueil(),
            };
        } catch (PDOException $ex) {
            http_response_code(500);
            error_log($ex->getMessage());
            exit('Erreur base de données. Vérifiez MySQL et sql/schema.sql.');
        }
    }

    private function detail(): void
    {
        $this->afficher($this->id);
    }

    private function participer(): void
    {
        $pc = $this->pc;
        $id = $this->id;
        $post = $this->post;
        $pid = $this->pid;
        if (!$post) redirect('index.php?a=show&id=' . $id);
        $nb = (int)($_POST['nb_personnes'] ?? 0);
        $err = $pc->inscrire($id, $pid, $nb);
        if (!$err) {
            flash('Inscription confirmée pour ' . $nb . ' personne' . ($nb > 1 ? 's' : '') . '.');
            redirect('index.php?a=show&id=' . $id);
        }
        $this->afficher($id, $err, $nb);
    }

    private function ressources(): void
    {
        $ec = $this->ec;
        $rc = $this->rc;
        $q = trim($_GET['q'] ?? ''); $ty = $_GET['type'] ?? ''; $evf = (int)($_GET['evenement_id'] ?? 0);
        vue('front/ressources', ['rows' => $rc->lister($evf, $q, $ty, true),            // événements publiés uniquement
            'events' => $ec->lister('', '', 'date_debut', true), 'q' => $q, 'ty' => $ty, 'ev' => $evf,
            'titre' => 'Ressources', 'section' => 'ressources']);
    }

    private function calendrier(): void
    {
        $ec = $this->ec;
        [$annee, $mois] = mois_demande();
        vue('front/calendrier', ['events' => $ec->lister('', '', 'date_debut', true), 'annee' => $annee, 'mois' => $mois,
            'titre' => 'Calendrier', 'crumb' => 'Calendrier']);
    }

    private function billet(): void
    {
        $ec = $this->ec;
        $pc = $this->pc;
        $id = $this->id;
        $pid = $this->pid;
        $evB = $ec->trouver($id);
        $moi = $pid ? $pc->inscriptionDe($pid, $id) : null;
        if (!$evB || !$moi) { flash('Aucune inscription trouvée pour cet événement.', 'err'); redirect('index.php?a=mes'); }
        vue('front/billet', ['ev' => $evB, 'moi' => $moi, 'titre' => 'Mon billet', 'crumb' => 'Mon billet']);
    }

    private function mes(): void
    {
        $pc = $this->pc;
        $pid = $this->pid;
        vue('front/mes', ['rows' => $pid ? $pc->mesEvenements($pid) : [], 'titre' => 'Mes événements', 'crumb' => 'Mes événements']);
    }

    private function accueil(): void
    {
        $ec = $this->ec;
        $a = $this->a;
        $q = trim($_GET['q'] ?? '');
        $ph = $_GET['phase'] ?? '';
        $all = $ec->lister($q, '', 'date_debut', true);
        foreach ($all as &$r) $r['phase'] = phase($r);
        unset($r);
        $rows = isset(PHASES[$ph]) ? array_values(array_filter($all, fn($r) => $r['phase'] === $ph)) : $all;
        $ordre = ['en_cours' => 0, 'planifie' => 1, 'termine' => 2, 'annule' => 3];
        usort($rows, fn($a, $b) => [$ordre[$a['phase']], $a['date_debut']] <=> [$ordre[$b['phase']], $b['date_debut']]);
        vue('front/home', ['rows' => $rows, 'q' => $q, 'ph' => $ph, 'titre' => 'Événements']);
    }

    private function afficher(int $id, array $err = [], int $nb = 1): void
    {
        $ec = $this->ec; $pc = $this->pc; $pid = $this->pid;
        $ev = $ec->trouver($id);
        if (!$ev || in_array($ev['statut'], ['en_attente', 'rejete'], true)) { http_response_code(404); exit('Événement introuvable.'); }
        vue('front/show', ['ev' => $ev, 'inscrits' => $pc->totalPlaces($id),
            'moi' => $pid ? $pc->inscriptionDe($pid, $id) : null, 'err' => $err, 'nb' => $nb, 'titre' => $ev['titre'], 'crumb' => $ev['titre']]);
    }

    /** Annulation d'une inscription (POST uniquement) */
    private function annuler(): void
    {
        if ($this->post) {
            $ev = $this->ec->trouver($this->id);
            if ($ev && phase($ev) !== 'termine' && $this->pc->annuler($this->pid, $this->id))
                flash('Votre inscription est annulée.');
            else
                flash('Annulation impossible : délai de 24 heures dépassé ou événement terminé.', 'err');
        }
        redirect('index.php?a=show&id=' . $this->id);
    }

    /** Arrête la requête si l'événement n'est pas une proposition en attente du citoyen connecté */
    private function maProposition(int $id): array
    {
        $ev = $this->ec->trouver($id);
        if (!$ev || (int)$ev['createur_id'] !== $this->pid || $ev['statut'] !== 'en_attente') {
            http_response_code(403);
            exit('Action non autorisée.');
        }
        return $ev;
    }

    /** READ : mes propositions avec leurs ressources (jointure) */
    private function propositions(): void
    {
        $rows = $this->ec->lister('', '', 'date_debut', false, $this->pid);
        foreach ($rows as &$r) $r['ressources'] = $this->rc->lister((int)$r['id']);
        unset($r);
        vue('front/propositions', ['rows' => $rows, 'titre' => 'Mes propositions', 'crumb' => 'Mes propositions']);
    }

    /** CREATE et UPDATE d'un événement */
    private function proposer(): void
    {
        $obj = new Evenement(); $err = [];
        if ($this->id) {
            $v = $this->maProposition($this->id);
            $obj = new Evenement($v['id'], $v['titre'], (string)$v['description'], $v['lieu'], $v['date_debut'],
                $v['date_fin'], (int)$v['capacite_max'], $v['statut'], $v['categorie'], $v['createur_id']);
        }
        if ($this->post) {
            $obj = Evenement::fromPost($_POST);
            $obj->setId($this->id ?: null);
            $obj->setStatut('en_attente');        // imposé par le serveur
            $err = $obj->valider(true) + $this->ec->verifierRegles($obj);
            if (!$err) {
                $this->id ? $this->ec->modifier($obj) : $this->ec->ajouter($obj, $this->pid);
                flash('Proposition enregistrée : en attente de validation.');
                redirect('index.php?a=propositions');
            }
        }
        $titre = $this->id ? 'Modifier ma proposition' : 'Proposer un événement';
        vue('front/proposer', ['obj' => $obj, 'err' => $err, 'titre' => $titre, 'crumb' => $titre]);
    }

    /** DELETE d'un événement (ses ressources sont supprimées en cascade) */
    private function supprimer(): void
    {
        if ($this->post) {
            $this->maProposition($this->id);
            $this->ec->supprimer($this->id);
            flash('Proposition supprimée.');
        }
        redirect('index.php?a=propositions');
    }

    /** CREATE et UPDATE d'une ressource */
    private function ressource(): void
    {
        $eid = (int)($_GET['evenement_id'] ?? 0);
        $ev = $this->maProposition($eid);
        $obj = new RessourceEvenement(null, $eid); $err = [];
        if ($this->id) {
            $v = $this->rc->trouver($this->id);
            if (!$v || (int)$v['evenement_id'] !== $eid) { http_response_code(403); exit('Action non autorisée.'); }
            $obj = new RessourceEvenement($v['id'], $eid, $v['nom'], $v['type'], (int)$v['quantite'], (float)$v['cout_unitaire'], $v['statut']);
        }
        if ($this->post) {
            $obj = RessourceEvenement::fromPost($_POST);
            $obj->setId($this->id ?: null);
            $obj->setEvenementId($eid);
            $obj->setStatut('reserve');           // seule l'administration confirme
            $err = $obj->valider() ?: $this->rc->verifierRegles($obj);
            if (!$err) {
                $this->id ? $this->rc->modifier($obj) : $this->rc->ajouter($obj);
                flash('Ressource enregistrée.');
                redirect('index.php?a=propositions');
            }
        }
        vue('front/ressource_form', ['obj' => $obj, 'ev' => $ev, 'err' => $err, 'titre' => 'Ressource', 'crumb' => 'Ressource']);
    }

    /** DELETE d'une ressource */
    private function supprimerRessource(): void
    {
        $r = $this->rc->trouver($this->id);
        if ($this->post && $r) {
            $this->maProposition((int)$r['evenement_id']);
            $this->rc->supprimer($this->id);
            flash('Ressource supprimée.');
        }
        redirect('index.php?a=propositions');
    }
}

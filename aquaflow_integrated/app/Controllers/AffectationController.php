<?php
namespace App\Controllers;

require_once __DIR__ . '/AdminBaseController.php';

use App\Models\Zone;
use App\Models\AffectationZone;
use DateTime;

/** Back Office : CRUD des affectations (plombier ↔ zone). */
class AffectationController extends AdminBaseController
{
    use ZonesModuleTrait;

    protected string $page = 'admin-affectations';
    private AffectationZone $affectations;
    private Zone $zones;

    public function __construct()
    {
        $this->requireAdmin(new UtilisateurC());
        $this->affectations = new AffectationZone();
        $this->zones = new Zone();
    }

    public function index(): void
    {
        $this->affectations->cloturerExpirees();
        $filtres = ['q' => $this->get('q'), 'statut' => $this->get('statut'), 'id_zone' => $this->get('id_zone')];
        $this->view('affectations/index', [
            'pageTitle'    => 'Affectations des plombiers',
            'active'       => 'affectations',
            'affectations' => $this->affectations->all($filtres),
            'zones'        => $this->zones->all(),
            'filtres'      => $filtres,
        ]);
    }

    public function create(): void
    {
        $plombiers = $this->affectations->plombiers();
        $idZone = (int)$this->get('id_zone');
        $this->view('affectations/form', $this->formData('create', [
            'id_zone' => $idZone ?: '', 'id_utilisateur' => '', 'date_debut' => date('Y-m-d'),
            'date_fin' => '', 'statut' => 'active', 'commentaire' => '',
        ], [], $plombiers, $idZone));
    }

    public function store(): void
    {
        $this->mustBePost();
        $data = $this->input();
        $errors = $this->validate($data);
        if ($errors) {
            $this->view('affectations/form', $this->formData('create', $data, $errors));
            return;
        }
        $objet = (new AffectationZone())->hydrate($data);   // setters
        $objet->create();
        setFlash('Affectation enregistrée.', 'success');
        redirect('admin-affectations');
    }

    public function edit(): void
    {
        $a = $this->affectations->find((int)$this->get('id'));
        if (!$a) { setFlash('Affectation introuvable.', 'error'); redirect('admin-affectations'); }
        $a['date_fin'] = $a['date_fin'] ?? '';
        $a['commentaire'] = $a['commentaire'] ?? '';
        $this->view('affectations/form', $this->formData('edit', $a));
    }

    public function update(): void
    {
        $this->mustBePost();
        $id = (int)$this->post('id_affectation');
        if (!$this->affectations->find($id)) { setFlash('Affectation introuvable.', 'error'); redirect('admin-affectations'); }
        $data = $this->input() + ['id_affectation' => $id];
        $errors = $this->validate($data, $id);
        if ($errors) {
            $this->view('affectations/form', $this->formData('edit', $data, $errors));
            return;
        }
        $objet = (new AffectationZone())->hydrate($data);
        $objet->setIdAffectation($id);
        $objet->update();
        setFlash('Affectation mise à jour.', 'success');
        redirect('admin-affectations');
    }

    public function delete(): void
    {
        $this->mustBePost();
        $this->affectations->delete((int)$this->post('id_affectation'));
        setFlash('Affectation supprimée.', 'success');
        redirect('admin-affectations');
    }

    /** Action rapide : terminer une affectation (statut terminée + date de fin = aujourd'hui). */
    public function terminer(): void
    {
        $this->mustBePost();
        $this->affectations->terminer((int)$this->post('id_affectation'));
        setFlash('Affectation terminée.', 'success');
        redirect('admin-affectations');
    }

    private function formData(string $mode, array $data, array $errors = [], ?array $plombiers = null, int $idZone = 0): array
    {
        $plombiers = $plombiers ?? $this->affectations->plombiers();
        // Règle avancée : suggestion du plombier le moins chargé (qui n'est pas déjà dans la zone et sous le plafond).
        $suggestion = null;
        foreach ($plombiers as $p) {
            if ((int)$p['charge'] >= MAX_ZONES_PAR_PLOMBIER) { continue; }
            if ($idZone && $this->affectations->dejaAffecte((int)$p['id'], $idZone)) { continue; }
            $suggestion = $p; break;
        }
        return [
            'pageTitle' => $mode === 'create' ? 'Nouvelle affectation' : 'Modifier l\'affectation',
            'active' => 'affectations', 'mode' => $mode, 'data' => $data, 'errors' => $errors,
            'plombiers' => $plombiers, 'zones' => $this->zones->all(), 'suggestion' => $suggestion,
        ];
    }

    private function input(): array
    {
        return [
            'id_zone'        => $this->post('id_zone'),
            'id_utilisateur' => $this->post('id_utilisateur'),
            'date_debut'     => $this->post('date_debut'),
            'date_fin'       => $this->post('date_fin'),
            'statut'         => $this->post('statut'),
            'commentaire'    => $this->post('commentaire'),
        ];
    }

    private function validDate(string $d): bool
    {
        $x = DateTime::createFromFormat('Y-m-d', $d);
        return $x && $x->format('Y-m-d') === $d;
    }

    /** Validation PHP + règles métiers. */
    private function validate(array $d, ?int $id = null): array
    {
        $e = [];
        $zone = ctype_digit((string)$d['id_zone']) ? $this->zones->find((int)$d['id_zone']) : null;
        $idU  = ctype_digit((string)$d['id_utilisateur']) ? (int)$d['id_utilisateur'] : 0;
        $statutOk = in_array($d['statut'], ['active', 'suspendue', 'terminee'], true);

        if (!$zone) { $e['id_zone'] = 'Choisissez une zone.'; }
        if (!$idU)  { $e['id_utilisateur'] = 'Choisissez un plombier.'; }
        elseif (!$this->affectations->estPlombier($idU)) { $e['id_utilisateur'] = 'Ce compte n\'est pas un plombier actif.'; }

        if (!$this->validDate($d['date_debut'])) { $e['date_debut'] = 'Date de début invalide.'; }
        if ($d['date_fin'] !== '') {
            if (!$this->validDate($d['date_fin'])) { $e['date_fin'] = 'Date de fin invalide.'; }
            elseif (!isset($e['date_debut']) && $d['date_fin'] < $d['date_debut']) { $e['date_fin'] = 'La date de fin doit être postérieure ou égale au début.'; }
        }
        if (!$statutOk) { $e['statut'] = 'Statut invalide.'; }
        if (mb_strlen($d['commentaire'], 'UTF-8') > 255) { $e['commentaire'] = '255 caractères maximum.'; }

        // Règles métiers qui dépendent de la base (seulement si les champs de base sont valides)
        if ($zone && $idU && !isset($e['id_utilisateur']) && $statutOk) {
            $idZ = (int)$zone['id_zone'];
            if ($d['statut'] === 'active' && $zone['statut'] !== 'active') {
                $e['id_zone'] = 'Cette zone est inactive : on ne peut pas y affecter de plombier actif.';
            }
            if ($this->affectations->dejaAffecte($idU, $idZ, $id) && in_array($d['statut'], ['active', 'suspendue'], true)) {
                $e['id_utilisateur'] = 'Ce plombier est déjà affecté à cette zone.';
            }
            if ($d['statut'] === 'active' && !isset($e['id_zone'])) {
                if ($this->affectations->countActiveZone($idZ, $id) >= (int)$zone['capacite_max']) {
                    $e['id_zone'] = 'Capacité atteinte (' . (int)$zone['capacite_max'] . ' plombiers maximum dans cette zone).';
                }
            }
            if ($d['statut'] === 'active' && !isset($e['id_utilisateur'])
                && $this->affectations->countActiveUser($idU, $id) >= MAX_ZONES_PAR_PLOMBIER) {
                $e['id_utilisateur'] = 'Ce plombier a déjà ' . MAX_ZONES_PAR_PLOMBIER . ' zones actives (maximum autorisé).';
            }
        }
        return $e;
    }
}

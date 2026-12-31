<?php
namespace App\Controllers;

require_once __DIR__ . '/AdminBaseController.php';

use App\Models\Zone;
use App\Models\AffectationZone;

/** Back Office : CRUD des zones. */
class ZoneController extends AdminBaseController
{
    use ZonesModuleTrait;

    protected string $page = 'admin-zones';
    private Zone $zones;
    private AffectationZone $affectations;

    public function __construct()
    {
        $this->requireAdmin(new UtilisateurC());
        $this->zones = new Zone();
        $this->affectations = new AffectationZone();
    }

    public function index(): void
    {
        $this->affectations->cloturerExpirees();
        $filtres = ['q' => $this->get('q'), 'statut' => $this->get('statut'), 'gouvernorat' => $this->get('gouvernorat')];
        $this->view('zones/index', [
            'pageTitle' => 'Zones d\'intervention',
            'active'    => 'zones',
            'zones'     => $this->zones->all($filtres),
            'stats'     => $this->zones->stats(),
            'alertes'   => $this->zones->zonesNonCouvertes(),
            'filtres'   => $filtres,
        ]);
    }

    /** Détail d'une zone + ses affectations (jointure). */
    public function show(): void
    {
        $zone = $this->zones->find((int)$this->get('id'));
        if (!$zone) { setFlash('Zone introuvable.', 'error'); redirect('admin-zones'); }
        $this->view('zones/show', [
            'pageTitle'    => $zone['nom'],
            'active'       => 'zones',
            'zone'         => $zone,
            'affectations' => $this->affectations->byZone((int)$zone['id_zone']),
        ]);
    }

    public function create(): void
    {
        $this->view('zones/form', [
            'pageTitle' => 'Nouvelle zone', 'active' => 'zones', 'mode' => 'create',
            'data' => ['nom' => '', 'code' => '', 'gouvernorat' => '', 'description' => '',
                       'capacite_max' => 3, 'priorite' => 'normale', 'statut' => 'active'],
            'errors' => [],
        ]);
    }

    public function store(): void
    {
        $this->mustBePost();
        $data = $this->input();
        $errors = $this->validate($data);
        if ($errors) {
            $this->view('zones/form', ['pageTitle' => 'Nouvelle zone', 'active' => 'zones', 'mode' => 'create', 'data' => $data, 'errors' => $errors]);
            return;
        }
        $objet = (new Zone())->hydrate($data);   // setters
        $objet->create();
        setFlash('Zone « ' . $data['nom'] . ' » créée.', 'success');
        redirect('admin-zones');
    }

    public function edit(): void
    {
        $zone = $this->zones->find((int)$this->get('id'));
        if (!$zone) { setFlash('Zone introuvable.', 'error'); redirect('admin-zones'); }
        $this->view('zones/form', [
            'pageTitle' => 'Modifier la zone', 'active' => 'zones', 'mode' => 'edit',
            'data' => $zone + ['description' => $zone['description'] ?? ''], 'errors' => [],
        ]);
    }

    public function update(): void
    {
        $this->mustBePost();
        $id = (int)$this->post('id_zone');
        if (!$this->zones->find($id)) { setFlash('Zone introuvable.', 'error'); redirect('admin-zones'); }
        $data = $this->input() + ['id_zone' => $id];
        $errors = $this->validate($data, $id);
        if ($errors) {
            $this->view('zones/form', ['pageTitle' => 'Modifier la zone', 'active' => 'zones', 'mode' => 'edit', 'data' => $data, 'errors' => $errors]);
            return;
        }
        $objet = (new Zone())->hydrate($data);
        $objet->setIdZone($id);
        $objet->update();
        setFlash('Zone mise à jour.', 'success');
        redirect('admin-zones');
    }

    public function delete(): void
    {
        $this->mustBePost();
        $id = (int)$this->post('id_zone');
        // Règle métier : on ne supprime pas une zone qui a encore des plombiers actifs.
        if ($this->affectations->countActiveZone($id) > 0) {
            setFlash('Suppression refusée : cette zone a encore des plombiers actifs. Terminez ou déplacez leurs affectations d\'abord.', 'error');
            redirect('admin-zones');
        }
        $this->zones->delete($id);
        setFlash('Zone supprimée.', 'success');
        redirect('admin-zones');
    }

    private function input(): array
    {
        return [
            'nom'          => preg_replace('/\s+/', ' ', $this->post('nom')),
            'code'         => strtoupper($this->post('code')),
            'gouvernorat'  => $this->post('gouvernorat'),
            'description'  => $this->post('description'),
            'capacite_max' => $this->post('capacite_max'),
            'priorite'     => $this->post('priorite'),
            'statut'       => $this->post('statut'),
        ];
    }

    /** Validation PHP (miroir de la validation JavaScript) + règles métiers simples. */
    private function validate(array $d, ?int $id = null): array
    {
        $e = [];
        $len = fn(string $s) => mb_strlen($s, 'UTF-8');

        if ($d['nom'] === '')                  { $e['nom'] = 'Le nom est obligatoire.'; }
        elseif ($len($d['nom']) < 3 || $len($d['nom']) > 80) { $e['nom'] = 'Le nom doit contenir entre 3 et 80 caractères.'; }
        elseif ($this->zones->exists('nom', $d['nom'], $id)) { $e['nom'] = 'Une zone porte déjà ce nom.'; }

        if ($d['code'] === '')                 { $e['code'] = 'Le code est obligatoire.'; }
        elseif (!preg_match('/^[A-Z]{2,4}-\d{2,3}$/', $d['code'])) { $e['code'] = 'Format attendu : 2 à 4 lettres, un tiret, 2 à 3 chiffres (ex. TUN-01).'; }
        elseif ($this->zones->exists('code', $d['code'], $id)) { $e['code'] = 'Ce code est déjà utilisé.'; }

        if (!in_array($d['gouvernorat'], gouvernorats(), true)) { $e['gouvernorat'] = 'Choisissez un gouvernorat dans la liste.'; }

        if ($len($d['description']) > 500)     { $e['description'] = 'La description ne doit pas dépasser 500 caractères.'; }

        if (!ctype_digit((string)$d['capacite_max']) || (int)$d['capacite_max'] < 1 || (int)$d['capacite_max'] > 20) {
            $e['capacite_max'] = 'La capacité doit être un entier entre 1 et 20.';
        } elseif ($id) {
            // Règle métier : on ne peut pas réduire la capacité sous le nombre de plombiers déjà actifs.
            $actifs = $this->affectations->countActiveZone($id);
            if ((int)$d['capacite_max'] < $actifs) { $e['capacite_max'] = "Impossible : {$actifs} plombier(s) sont déjà actifs dans cette zone."; }
        }

        if (!in_array($d['priorite'], ['basse', 'normale', 'haute'], true)) { $e['priorite'] = 'Priorité invalide.'; }

        if (!in_array($d['statut'], ['active', 'inactive'], true)) { $e['statut'] = 'Statut invalide.'; }
        elseif ($id && $d['statut'] === 'inactive' && $this->affectations->countActiveZone($id) > 0) {
            // Règle métier : une zone inactive ne peut pas garder des plombiers actifs.
            $e['statut'] = 'Désactivation impossible tant que des plombiers actifs y sont affectés.';
        }
        return $e;
    }
}

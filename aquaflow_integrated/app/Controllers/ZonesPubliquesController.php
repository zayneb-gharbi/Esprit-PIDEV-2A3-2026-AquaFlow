<?php
namespace App\Controllers;

require_once __DIR__ . '/Controller.php';

use App\Models\Zone;
use App\Models\AffectationZone;

/** Front Office : consultation des zones et des plombiers affectés (citoyens). */
class ZonesPubliquesController extends Controller
{
    use ZonesModuleTrait;

    protected string $page = 'zones';

    /** Liste des zones avec les plombiers actifs de chaque zone (jointure). */
    public function index(): void
    {
        requireLogin();
        $this->office = $this->officeForSession();
        $zones = new Zone();
        $aff = new AffectationZone();
        $aff->cloturerExpirees();
        $filtres = ['q' => $this->get('q'), 'gouvernorat' => $this->get('gouvernorat'), 'statut' => 'active'];
        $this->view('zones', [
            'pageTitle' => 'Zones d\'intervention',
            'active'    => 'zones',
            'zones'     => $zones->all($filtres),
            'plombiersParZone' => $aff->activesParZone(),
            'filtres'   => $filtres,
        ]);
    }

    /** Détail d'une zone active + ses plombiers en service. */
    public function show(): void
    {
        requireLogin();
        $this->office = $this->officeForSession();
        $zone = (new Zone())->find((int)$this->get('id'));
        if (!$zone || $zone['statut'] !== 'active') {
            setFlash('Zone introuvable.', 'error');
            redirect('zones');
        }
        $aff = new AffectationZone();
        $aff->cloturerExpirees();
        $this->view('zone_detail', [
            'pageTitle' => $zone['nom'],
            'active'    => 'zones',
            'zone'      => $zone,
            'plombiers' => $aff->activesParZone()[$zone['id_zone']] ?? [],
        ]);
    }
}

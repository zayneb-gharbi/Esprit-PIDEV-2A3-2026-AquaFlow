<?php
/** Front Office : consultation des zones et des plombiers affectés (citoyens). */
class FrontController extends BaseController
{
    protected string $space = 'frontoffice';

    /** Liste des zones avec les plombiers actifs de chaque zone (jointure). */
    public function zones(): void
    {
        $zones = new Zone();
        $aff = new AffectationZone();
        $aff->cloturerExpirees();
        $filtres = ['q' => $this->get('q'), 'gouvernorat' => $this->get('gouvernorat'), 'statut' => 'active'];
        $this->render('zones', [
            'pageTitle' => 'Zones d\'intervention',
            'active'    => 'zones',
            'zones'     => $zones->all($filtres),
            'plombiersParZone' => $aff->activesParZone(),
            'filtres'   => $filtres,
        ]);
    }
}

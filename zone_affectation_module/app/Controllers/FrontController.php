<?php
/** Front Office : consultation des zones (citoyens) et "mes affectations" (plombier connecté). */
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

    /** Un plombier voit ses propres zones. */
    public function mesAffectations(): void
    {
        if (AUTH_ENABLED && (($_SESSION['user']['role'] ?? null) !== ROLE_PLOMBIER)) {
            http_response_code(403);
            exit('Espace réservé aux plombiers.');
        }
        $idUser = (int)($_SESSION['user']['id'] ?? ($_GET['id_utilisateur'] ?? 0)); // ?id_utilisateur=.. pour tester sans login
        $aff = new AffectationZone();
        $aff->cloturerExpirees();
        $this->render('mes_affectations', [
            'pageTitle'    => 'Mes zones',
            'active'       => 'mes-affectations',
            'affectations' => $idUser ? $aff->byUser($idUser) : [],
            'idUser'       => $idUser,
        ]);
    }
}

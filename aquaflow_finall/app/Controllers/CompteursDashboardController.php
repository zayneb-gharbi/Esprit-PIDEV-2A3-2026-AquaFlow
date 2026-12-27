<?php
namespace App\Controllers;

use App\Models\Compteur;
use App\Models\Releve;
use App\Models\CompteursUtilisateurRepository;

class CompteursDashboardController
{
    public function index(): void
    {
        af_compteurs_access_required();
        af_go('statistics');
    }

    public function statistics(): void
    {
        af_compteurs_access_required();
        $citizenId = af_is_admin() ? null : af_current_user_id();
        $compteurs = new Compteur(\App\Models\Model::getConnexion());
        $releves = new Releve(\App\Models\Model::getConnexion());
        $filters = [
            'from'=>trim((string)($_GET['from'] ?? '')),
            'to'=>trim((string)($_GET['to'] ?? '')),
            'ville'=>trim((string)($_GET['ville'] ?? '')),
        ];
        if ($filters['from'] !== '' && !valid_date($filters['from'])) $filters['from'] = '';
        if ($filters['to'] !== '' && !valid_date($filters['to'])) $filters['to'] = '';
        $summary = $releves->summary($citizenId, $filters);
        $monthly = $releves->monthly($citizenId, $filters);
        $byGovernorate = $releves->byGovernorate($citizenId, $filters);
        $governorates = $compteurs->governorates($citizenId);
        $meterGovernorate = $filters['ville'] !== '' ? $filters['ville'] : null;

        af_render('dashboard/statistics', [
            'filters'=>$filters,
            'summary'=>$summary,
            'monthly'=>$monthly,
            'byGovernorate'=>$byGovernorate,
            'statusBreakdown'=>$compteurs->statusBreakdown($citizenId, $meterGovernorate),
            'governorates'=>$governorates,
            'activeCount'=>$compteurs->countByStatus('ACTIF', $citizenId, $meterGovernorate),
            'faultyCount'=>$compteurs->countByStatus('EN_PANNE', $citizenId, $meterGovernorate),
            'citizenCount'=>af_is_admin() ? (new CompteursUtilisateurRepository(\App\Models\Model::getConnexion()))->count($filters['ville'] ?: null) : null,
        ]);
    }
}

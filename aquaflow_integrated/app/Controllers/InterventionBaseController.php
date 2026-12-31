<?php
namespace App\Controllers;

require_once __DIR__ . '/UtilisateurC.php';
require_once __DIR__ . '/InterventionC.php';
require_once __DIR__ . '/RapportInterventionC.php';

// InterventionBaseController.php : outils partages par InterventionController et RapportController
//   Admin (A)    : gere toutes les interventions et tous les rapports
//   Plombier (P) : voit ses interventions et ajoute des rapports
//   Citoyen (C)  : pas d'acces a cette partie
abstract class InterventionBaseController extends Controller
{
    protected string $page = 'interventions';
    protected string $title = 'Interventions | Aqua Flow';

    // utilisateur connecte : on relit son role dans la base (comme requireAdmin)
    protected function me(): array
    {
        requireLogin();

        $u = (new UtilisateurC())->getUtilisateur($_SESSION['id_user']);

        if (!$u || $u['statut'] != 'actif') {
            redirect('logout');
        }
        if ($u['role'] != 'A' && $u['role'] != 'P') {
            redirect('profile');
        }

        // admin : back-office, plombier : front-office
        $this->office = $u['role'] == 'A' ? 'backend' : 'frontend';
        return $u;
    }

    // lit une valeur du formulaire (POST ou GET) sous forme de texte
    protected function in(array $source, string $key): string
    {
        $v = $source[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    // cherche une valeur dans une liste (foreach) : sert a verifier un choix de menu deroulant
    protected function existe(array $liste, string $cle, $valeur): bool
    {
        foreach ($liste as $ligne) {
            if ((int) $ligne[$cle] === (int) $valeur) {
                return true;
            }
        }
        return false;
    }

    // l'utilisateur a-t-il le droit de voir cette intervention ? (admin : toutes, plombier : les siennes)
    protected function peutVoir(array $u, $intervention): bool
    {
        if (!is_array($intervention)) {
            return false;
        }
        return $u['role'] == 'A' || (int) $intervention['id_plombier'] === (int) $u['id_user'];
    }
}

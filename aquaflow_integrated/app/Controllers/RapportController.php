<?php
namespace App\Controllers;

require_once __DIR__ . '/InterventionBaseController.php';

use App\Models\RapportIntervention;

// RapportController.php : ajout (admin + plombier), modification et suppression (admin) des rapports d'intervention
class RapportController extends InterventionBaseController
{
    // ---------- Create : ?page=rapport-new&id=NUMERO_INTERVENTION ----------
    public function nouveau(): void
    {
        $u = $this->me();
        $idIntervention = (int) ($_GET['id'] ?? 0);

        $intervention = (new InterventionC())->getIntervention($idIntervention);
        if (!$this->peutVoir($u, $intervention)) {
            setFlash("Intervention introuvable.", 'error');
            redirect('interventions');
        }
        $this->form($u, $intervention, null);
    }

    // ---------- Update (admin) : ?page=rapport-edit&id=NUMERO_RAPPORT ----------
    public function modifier(): void
    {
        $u = $this->me();
        if ($u['role'] != 'A') {
            redirect('interventions');
        }

        $rapport = (new RapportInterventionC())->getRapport((int) ($_GET['id'] ?? 0));
        if (!$rapport) {
            setFlash("Rapport introuvable.", 'error');
            redirect('interventions');
        }

        $intervention = (new InterventionC())->getIntervention((int) $rapport['id_intervention']);
        $this->form($u, $intervention, $rapport);
    }

    private function form(array $u, $intervention, $rapport): void
    {
        $rc = new RapportInterventionC();
        $idIntervention = (int) $intervention['id_intervention'];

        if ($rapport) {
            $values = [
                'description_travaux' => $rapport['description_travaux'],
                'materiel_utilise'    => (string) ($rapport['materiel_utilise'] ?? ''),
                'duree_minutes'       => (string) $rapport['duree_minutes']
            ];
        } else {
            $values = ['description_travaux' => '', 'materiel_utilise' => '', 'duree_minutes' => ''];
        }
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
                $errors['general'] = "Formulaire expiré. Rechargez la page.";
            } else {
                $values = [
                    'description_travaux' => $this->in($_POST, 'description_travaux'),
                    'materiel_utilise'    => $this->in($_POST, 'materiel_utilise'),
                    'duree_minutes'       => $this->in($_POST, 'duree_minutes')
                ];
                $errors = $this->validate($values);

                if (empty($errors)) {
                    $materiel = $values['materiel_utilise'] === '' ? null : $values['materiel_utilise'];

                    if ($rapport) {
                        $nouveau = new RapportIntervention((int) $rapport['id_rapport'], $idIntervention, (int) $rapport['id_user'],
                                                           $values['description_travaux'], $materiel, (int) $values['duree_minutes']);
                        $ok = $rc->updateRapport($nouveau);
                        $action = 'Rapport modifié';
                    } else {
                        $nouveau = new RapportIntervention(null, $idIntervention, (int) $u['id_user'],
                                                           $values['description_travaux'], $materiel, (int) $values['duree_minutes']);
                        $ok = $rc->addRapport($nouveau) > 0;
                        $action = 'Rapport ajouté';
                    }

                    if ($ok) {
                        logActivity((int) $u['id_user'], $action, 'Intervention #' . $idIntervention);
                        setFlash($action . ".");
                        redirect('intervention&id=' . $idIntervention);
                    }
                    $errors['general'] = "Enregistrement impossible. Réessayez.";
                }
            }
        }

        $this->render('rapport_form', [
            'u'            => $u,
            'intervention' => $intervention,
            'rapport'      => $rapport,
            'values'       => $values,
            'errors'       => $errors
        ]);
    }

    // verification des champs du formulaire : renvoie un tableau d'erreurs (vide si tout est bon)
    private function validate(array $v): array
    {
        $errors = [];

        $n = mb_strlen($v['description_travaux']);
        if ($n < 10 || $n > 2000) {
            $errors['description_travaux'] = "Le compte rendu doit contenir 10 à 2000 caractères.";
        } elseif (af_contains_bad_words($v['description_travaux'])) {
            $errors['description_travaux'] = "Veuillez retirer les mots inappropriés avant l'envoi.";
        }

        if (mb_strlen($v['materiel_utilise']) > 255) {
            $errors['materiel_utilise'] = "Le matériel ne peut pas dépasser 255 caractères.";
        }

        if (!ctype_digit($v['duree_minutes']) || (int) $v['duree_minutes'] < 1 || (int) $v['duree_minutes'] > 1440) {
            $errors['duree_minutes'] = "La durée doit être un nombre de minutes entre 1 et 1440.";
        }

        return $errors;
    }

    // ---------- Delete (admin, POST) ----------
    public function supprimer(): void
    {
        $u = $this->me();
        if ($u['role'] != 'A') {
            redirect('interventions');
        }

        $id = (int) ($_POST['id_rapport'] ?? 0);
        $idIntervention = (int) ($_POST['id_intervention'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
            setFlash("Requête invalide.", 'error');
        } elseif ($id > 0 && (new RapportInterventionC())->deleteRapport($id)) {
            logActivity((int) $u['id_user'], 'Rapport supprimé', 'Intervention #' . $idIntervention);
            setFlash("Rapport supprimé.");
        } else {
            setFlash("Suppression impossible.", 'error');
        }

        redirect($idIntervention > 0 ? 'intervention&id=' . $idIntervention : 'interventions');
    }
}

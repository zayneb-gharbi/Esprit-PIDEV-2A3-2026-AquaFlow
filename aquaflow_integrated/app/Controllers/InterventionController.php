<?php
namespace App\Controllers;

require_once __DIR__ . '/InterventionBaseController.php';

use App\Models\Intervention;

// InterventionController.php : liste, detail, ajout, modification et suppression des interventions
class InterventionController extends InterventionBaseController
{
    // ---------- Liste (Read) ----------
    public function index(): void
    {
        $u = $this->me();
        $ic = new InterventionC();

        if ($u['role'] == 'A') {
            $interventions = $ic->getInterventions();                       // admin : toutes
        } else {
            $interventions = $ic->getInterventions((int) $u['id_user']);    // plombier : les siennes
        }

        $this->render('interventions_list', [
            'u'             => $u,
            'interventions' => $interventions,
            'statuts'       => InterventionC::STATUTS,
            'flash'         => takeFlash()
        ], 'interventions_list_scripts');
    }

    // ---------- Detail (Read) : l'intervention + ses rapports ----------
    public function detail(): void
    {
        $u = $this->me();
        $id = (int) ($_GET['id'] ?? 0);

        $intervention = (new InterventionC())->getIntervention($id);
        if (!$this->peutVoir($u, $intervention)) {
            setFlash("Intervention introuvable.", 'error');
            redirect('interventions');
        }

        $this->render('intervention_detail', [
            'u'            => $u,
            'intervention' => $intervention,
            'rapports'     => (new RapportInterventionC())->getRapportsByIntervention($id),
            'statuts'      => InterventionC::STATUTS,
            'flash'        => takeFlash()
        ]);
    }

    // ---------- Create / Update (admin) ----------
    public function nouveau(): void
    {
        $this->form(null);
    }

    public function modifier(): void
    {
        $this->form((int) ($_GET['id'] ?? 0));
    }

    private function form($id): void
    {
        $u = $this->me();
        if ($u['role'] != 'A') {
            redirect('interventions');
        }
        $ic = new InterventionC();

        // modification : on charge l'intervention existante
        $intervention = null;
        if ($id !== null) {
            $intervention = $ic->getIntervention($id);
            if (!$intervention) {
                setFlash("Intervention introuvable.", 'error');
                redirect('interventions');
            }
        }

        // valeurs affichees dans le formulaire
        if ($intervention) {
            $values = [
                'id_signalement'    => (string) ($intervention['id_signalement'] ?? ''),
                'id_plombier'       => (string) ($intervention['id_plombier'] ?? ''),
                'titre'             => $intervention['titre'],
                'description'       => $intervention['description'],
                'materiel_prevu'    => (string) ($intervention['materiel_prevu'] ?? ''),
                'date_intervention' => $intervention['date_intervention'],
                'statut'            => $intervention['statut']
            ];
        } else {
            $values = ['id_signalement' => '', 'id_plombier' => '', 'titre' => '', 'description' => '', 'materiel_prevu' => '',
                       'date_intervention' => date('Y-m-d'), 'statut' => 'planifiee'];
        }

        $plombiers = $ic->getPlombiers();
        $signalements = $ic->getSignalements();
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
                $errors['general'] = "Formulaire expiré. Rechargez la page.";
            } else {
                $values = [
                    'id_signalement'    => $this->in($_POST, 'id_signalement'),
                    'id_plombier'       => $this->in($_POST, 'id_plombier'),
                    'titre'             => $this->in($_POST, 'titre'),
                    'description'       => $this->editorText($this->in($_POST, 'description')),
                    'materiel_prevu'    => $this->in($_POST, 'materiel_prevu'),
                    'date_intervention' => $this->in($_POST, 'date_intervention'),
                    'statut'            => $this->in($_POST, 'statut')
                ];
                $errors = $this->validate($values, $plombiers, $signalements);

                if (empty($errors)) {
                    // un menu deroulant vide devient NULL en base
                    $idSignalement = $values['id_signalement'] === '' ? null : (int) $values['id_signalement'];
                    $idPlombier = $values['id_plombier'] === '' ? null : (int) $values['id_plombier'];

                    $nouvelle = new Intervention($id, $idSignalement, $idPlombier, $values['titre'],
                                                 $values['description'], $values['date_intervention'], $values['statut'], null, ($values['materiel_prevu'] === '' ? null : $values['materiel_prevu']));

                    if ($intervention) {
                        if ($ic->updateIntervention($nouvelle)) {
                            logActivity((int) $u['id_user'], 'Intervention modifiée', 'Intervention #' . $id);
                            setFlash("Intervention #" . $id . " modifiée.");
                            redirect('interventions');
                        }
                    } else {
                        $newId = $ic->addIntervention($nouvelle);
                        if ($newId > 0) {
                            logActivity((int) $u['id_user'], 'Intervention créée', 'Intervention #' . $newId);
                            setFlash("Intervention #" . $newId . " créée.");
                            redirect('interventions');
                        }
                    }
                    $errors['general'] = "Enregistrement impossible. Réessayez.";
                }
            }
        }

        $this->render('intervention_form', [
            'u'            => $u,
            'intervention' => $intervention,
            'values'       => $values,
            'errors'       => $errors,
            'plombiers'    => $plombiers,
            'signalements' => $signalements,
            'statuts'      => InterventionC::STATUTS
        ]);
    }

    // Editor.js envoie du JSON : on conserve le texte simple dans la base existante.
    private function editorText(string $value): string
    {
        $data = json_decode($value, true);
        if (!is_array($data) || empty($data['blocks']) || !is_array($data['blocks'])) return trim(strip_tags($value));
        $parts = [];
        foreach ($data['blocks'] as $block) {
            $text = $block['data']['text'] ?? '';
            if (is_string($text)) $parts[] = trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        return trim(implode("\n", array_filter($parts, 'strlen')));
    }

    // verification des champs du formulaire : renvoie un tableau d'erreurs (vide si tout est bon)
    private function validate(array $v, array $plombiers, array $signalements): array
    {
        $errors = [];

        $n = mb_strlen($v['titre']);
        if ($n < 3 || $n > 150) {
            $errors['titre'] = "Le titre doit contenir 3 à 150 caractères.";
        }

        $n = mb_strlen($v['description']);
        if ($n < 10 || $n > 1000) {
            $errors['description'] = "La description doit contenir 10 à 1000 caractères.";
        } elseif (af_contains_bad_words($v['description'])) {
            $errors['description'] = "Veuillez retirer les mots inappropriés avant l'envoi.";
        }

        $date = explode('-', $v['date_intervention']);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v['date_intervention']) || !checkdate((int) $date[1], (int) $date[2], (int) $date[0])) {
            $errors['date_intervention'] = "Date invalide.";
        }

        if (mb_strlen($v['materiel_prevu']) > 255) {
            $errors['materiel_prevu'] = "Le matériel prévu ne peut pas dépasser 255 caractères.";
        }

        if (!isset(InterventionC::STATUTS[$v['statut']])) {
            $errors['statut'] = "Statut invalide.";
        }

        if ($v['id_plombier'] !== '' && !$this->existe($plombiers, 'id_user', $v['id_plombier'])) {
            $errors['id_plombier'] = "Plombier invalide.";
        }

        if ($v['id_signalement'] !== '' && !$this->existe($signalements, 'id_signalement', $v['id_signalement'])) {
            $errors['id_signalement'] = "Signalement invalide.";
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

        $id = (int) ($_POST['id_intervention'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
            setFlash("Requête invalide.", 'error');
        } elseif ($id > 0 && (new InterventionC())->deleteIntervention($id)) {
            logActivity((int) $u['id_user'], 'Intervention supprimée', 'Intervention #' . $id);
            setFlash("Intervention #" . $id . " supprimée.");
        } else {
            setFlash("Suppression impossible.", 'error');
        }

        redirect('interventions');
    }
}

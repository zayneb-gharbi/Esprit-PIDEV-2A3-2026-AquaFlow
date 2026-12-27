<?php
namespace App\Controllers;

require_once __DIR__ . '/AdminBaseController.php';
require_once __DIR__ . '/TypeSignalementC.php';
require_once __DIR__ . '/../Models/TypeSignalement.php';

use App\Models\TypeSignalement;

class TypeSignalementController extends AdminBaseController
{
    protected string $page = 'types-signalement';
    protected string $title = 'Types de signalement | AquaFlow';

    private function champ(array $source, string $nom): string
    {
        return is_string($source[$nom] ?? null) ? trim($source[$nom]) : '';
    }

    public function index(): void
    {
        $admin = $this->requireAdmin(new UtilisateurC());
        $tc = new TypeSignalementC();
        $editing = false;
        $errors = [];
        $values = ['libelle' => '', 'description' => ''];
        $id = (int) $this->champ($_GET, 'id_type');
        if ($id > 0) {
            $editing = $tc->getType($id);
            if (!$editing) {
                setFlash('Type introuvable.', 'error');
                redirect('types-signalement');
            }
            $values = ['libelle' => $editing['libelle'], 'description' => $editing['description'] ?? ''];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
                setFlash('Requête invalide.', 'error');
                redirect('types-signalement');
            }
            $action = $this->champ($_POST, 'action');
            $id = (int) $this->champ($_POST, 'id_type');
            if ($action === 'delete') {
                $type = $tc->getType($id);
                if (!$type) {
                    setFlash('Type introuvable.', 'error');
                } elseif ($tc->deleteType($id)) {
                    logActivity($admin['id_user'], 'Suppression type de signalement', $type['libelle']);
                    setFlash('Le type a été supprimé.');
                } else {
                    setFlash('Ce type est utilisé par des signalements ou sa suppression est impossible.', 'error');
                }
                redirect('types-signalement');
            }

            $editing = $action === 'update' ? $tc->getType($id) : false;
            $values = ['libelle' => $this->champ($_POST, 'libelle'), 'description' => $this->champ($_POST, 'description')];
            if (!in_array($action, ['create', 'update'], true) || ($action === 'update' && !$editing)) {
                $errors['general'] = 'Action ou type invalide.';
            }
            $n = mb_strlen($values['libelle']);
            if ($n < 3 || $n > 100) {
                $errors['libelle'] = 'Le nom doit contenir entre 3 et 100 caractères.';
            } elseif ($tc->libelleExiste($values['libelle'], $editing ? $id : null)) {
                $errors['libelle'] = 'Ce type existe déjà.';
            }
            if (mb_strlen($values['description']) > 255) {
                $errors['description'] = 'La description ne doit pas dépasser 255 caractères.';
            }
            if (!$errors) {
                $type = new TypeSignalement($editing ? $id : null, $values['libelle'], $values['description']);
                $ok = $editing ? $tc->updateType($type) : $tc->addType($type) > 0;
                if ($ok) {
                    logActivity($admin['id_user'], $editing ? 'Modification type de signalement' : 'Ajout type de signalement', $values['libelle']);
                    setFlash($editing ? 'Le type a été modifié.' : 'Le type a été ajouté.');
                    redirect('types-signalement');
                }
                $errors['general'] = 'Enregistrement impossible. Vérifiez que ce nom n’existe pas déjà.';
            }
        }

        $this->render('types_signalement', [
            'types' => $tc->getTypesAvecNombre(), 'values' => $values,
            'errors' => $errors, 'editing' => $editing, 'flash' => takeFlash(),
        ]);
    }
}

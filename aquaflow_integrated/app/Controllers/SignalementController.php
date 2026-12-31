<?php
namespace App\Controllers;

require_once __DIR__ . '/UtilisateurC.php';
require_once __DIR__ . '/SignalementC.php';
require_once __DIR__ . '/TypeSignalementC.php';

use App\Models\Signalement;

// SignalementController.php : gestion des signalements pour les 3 roles.
//   Admin (A)   : tout voir, assigner un plombier, changer le statut, supprimer, statistiques, historique
//   Plombier (P): ses interventions : accepter -> demarrer -> resoudre, statistiques, historique
//   Citoyen (C) : creer / modifier / supprimer ses signalements (tant qu'ils sont "A traiter"), suivi, historique
// Les droits sont verifies ICI (cote serveur) a chaque action, pas seulement en masquant des boutons.
class SignalementController extends Controller
{
    protected string $page = 'signalements';
    protected string $title = 'Signalements | Aqua Flow';

    private SignalementC $sc;
    private TypeSignalementC $tc;

    public function __construct()
    {
        $this->sc = new SignalementC();
        $this->tc = new TypeSignalementC();
    }

    // ---------- outils ----------
    private function me(): array
    {
        requireLogin();
        $u = (new UtilisateurC())->getUtilisateur($_SESSION['id_user']);
        if (!$u || $u['statut'] !== 'actif' || !in_array($u['role'], ['A', 'P', 'C'], true)) {
            redirect('logout');
        }
        $this->office = $u['role'] === 'A' ? 'backend' : 'frontend';
        return $u;
    }

    private function scope(array $u): array
    {
        return ['role' => $u['role'], 'id' => (int) $u['id_user']];
    }

    // le signalement existe ET ce role a le droit de le voir
    private function visible(array $u, $s): bool
    {
        return is_array($s) && ($u['role'] === 'A'
            || ($u['role'] === 'P' && (int) $s['id_plombier'] === (int) $u['id_user'])
            || ($u['role'] === 'C' && (int) $s['id_user'] === (int) $u['id_user']));
    }

    private function in(array $src, string $key): string
    {
        $v = $src[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    }

    // ---------- Liste (Read) ----------
    public function index(): void
    {
        $u = $this->me();
        $statut = $this->in($_GET, 'statut');
        $tab = $this->in($_GET, 'tab');
        $filters = [
            'q'      => ltrim($this->in($_GET, 'q'), '#'),
            'statut' => isset(SignalementC::STATUTS[$statut]) ? $statut : '',
            'type'   => (int) $this->in($_GET, 'type'),
            'tab'    => in_array($tab, ['open', 'done'], true) ? $tab : 'all',
        ];
        $sc = $this->scope($u);
        $allList = $this->sc->getSignalements($sc, $filters);
        $perPage = 8;
        $currentPage = max(1, (int) ($_GET['p'] ?? 1));
        $totalItems = count($allList);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        if ($currentPage > $totalPages) $currentPage = $totalPages;
        $list = array_slice($allList, ($currentPage - 1) * $perPage, $perPage);
        $this->render('signalements_list', [
            'u' => $u, 'filters' => $filters, 'flash' => takeFlash(),
            'list' => $list, 'totalItems' => $totalItems, 'currentPage' => $currentPage,
            'totalPages' => $totalPages, 'perPage' => $perPage,
            'types' => $this->tc->getTypes(),
            'stats' => $this->sc->getStats($sc),
        ]);
    }

    // ---------- Detail (Read) ----------
    public function detail(): void
    {
        $u = $this->me();
        $id = (int) $this->in($_GET, 'id');
        $s = $this->sc->getSignalement($id);
        if (!$this->visible($u, $s)) {
            setFlash('Signalement introuvable.', 'error');
            redirect('signalements');
        }
        $plombiers = [];
        if ($u['role'] === 'A') {
            $utilisateurC = new UtilisateurC();
            $tousLesPlombiers = $utilisateurC->getUtilisateursByRole('P');
            foreach ($tousLesPlombiers as $plombier) {
                if ($plombier['statut'] === 'actif') {
                    $plombiers[] = $plombier;
                }
            }
        }
        $this->title = 'Signalement #' . $id . ' | Aqua Flow';
        $linkedInterventions = (new InterventionC())->getInterventionsBySignalement($id);
        $this->render('signalement_detail', [
            'u' => $u, 's' => $s, 'plombiers' => $plombiers, 'events' => $this->sc->getEvents($id),
            'linkedInterventions' => $linkedInterventions, 'flash' => takeFlash(),
        ]);
    }

    // ---------- Create / Update (citoyen) ----------
    public function nouveau(): void { $this->page = 'signalement-new'; $this->form(null); }

    public function modifier(): void { $this->form((int) $this->in($_GET, 'id')); }

    private function form(?int $id): void
    {
        $u = $this->me();
        if ($u['role'] !== 'C') redirect('signalements');
        $uid = (int) $u['id_user'];

        $s = null;
        if ($id !== null) {
            $s = $this->sc->getSignalement($id);
            if (!$s || (int) $s['id_user'] !== $uid || $s['statut'] !== 'a_traiter') {
                setFlash('Ce signalement ne peut plus être modifié.', 'error');
                redirect('signalements');
            }
        }
        $old = $s ?: ['id_type' => '', 'ville' => '', 'adresse' => '', 'description' => ''];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
                $errors['global'] = 'Formulaire expiré. Rechargez la page.';
            } else {
                $old = [
                    'id_type' => $this->in($_POST, 'id_type'), 'ville' => $this->in($_POST, 'ville'),
                    'adresse' => $this->in($_POST, 'adresse'), 'description' => $this->in($_POST, 'description'),
                    'remove_photo' => $this->in($_POST, 'remove_photo') === '1' ? '1' : '',
                ];
                $file = $_FILES['photo'] ?? null;
                $hasFile = is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                $errors = $this->validate($old, $hasFile ? $file : null);

                if (!$errors) {
                    $newPhoto = $hasFile ? $this->savePhoto($file) : null;
                    if ($hasFile && $newPhoto === null) {
                        $errors['photo'] = 'La photo n’a pas pu être enregistrée. Réessayez ou contactez l’administrateur.';
                    } else {
                        $photo = $newPhoto ?? ($this->in($_POST, 'remove_photo') === '1' ? null : ($s['photo'] ?? null));
                        $sig = new Signalement($id, $uid, (int) $old['id_type'], $old['ville'], $old['adresse'], $old['description'], $photo);
                        if ($s) {
                            $ok = $this->sc->updateSignalement($sig, $uid);
                            if ($ok) {
                                if ($photo !== $s['photo']) $this->dropPhoto($s['photo']);
                                logActivity($uid, 'Signalement modifié', 'Signalement #' . $id);
                                setFlash('Signalement #' . $id . ' modifié.');
                            }
                        } else {
                            $newId = $this->sc->addSignalement($sig, $uid);
                            $ok = $newId > 0;
                            if ($ok) {
                                logActivity($uid, 'Signalement créé', 'Signalement #' . $newId);
                                setFlash('Signalement #' . $newId . ' enregistré.');
                            }
                        }
                        if ($ok) redirect('signalements');
                        $this->dropPhoto($newPhoto);
                        $errors['global'] = 'Enregistrement impossible. Réessayez.';
                    }
                }
            }
        }
        $this->title = ($s ? 'Modifier le signalement' : 'Nouveau signalement') . ' | Aqua Flow';
        $this->render('signalement_form', ['u' => $u, 's' => $s, 'old' => $old, 'errors' => $errors, 'types' => $this->tc->getTypes()]);
    }

    private function validate(array $d, ?array $file): array
    {
        $e = [];
        if (!$this->tc->getType((int) $d['id_type'])) $e['id_type'] = 'Choisissez le type de problème.';
        $n = mb_strlen($d['ville']);       if ($n < 2 || $n > 100)   $e['ville'] = 'La ville doit contenir 2 à 100 caractères.';
        $n = mb_strlen($d['adresse']);     if ($n < 5 || $n > 255)   $e['adresse'] = "L'adresse doit contenir 5 à 255 caractères.";
        $n = mb_strlen($d['description']); if ($n < 10 || $n > 1000) $e['description'] = 'La description doit contenir 10 à 1000 caractères.'; elseif (af_contains_bad_words($d['description'])) $e['description'] = "Veuillez retirer les mots inappropriés avant l'envoi.";
        if ($file) {
            if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_int($file['size'] ?? null) || $file['size'] > 2097152) $e['photo'] = 'Photo invalide (2 Mo maximum).';
            elseif (!$this->photoExt($file)) $e['photo'] = 'La photo doit être au format JPG, PNG ou WebP.';
        }
        return $e;
    }

    // ---------- Photos : verifiees par le contenu reel du fichier (pas par son nom) ----------
    public function photo(): void
    {
        $u = $this->me();
        $id = $this->in($_GET, 'id');
        if (!preg_match('/^[1-9][0-9]*$/', $id)) {
            http_response_code(404);
            exit;
        }
        $s = $this->sc->getSignalement((int) $id);
        if (!$this->visible($u, $s)) {
            http_response_code(404);
            exit;
        }
        $path = $s['photo'] ?? '';
        if (!is_string($path) || !preg_match('#^storage/signalements/[a-f0-9]+\.(jpg|png|webp)\z#', $path, $matches)) {
            http_response_code(404);
            exit;
        }
        $file = dirname(__DIR__, 2) . '/' . $path;
        if (!is_file($file) || !is_readable($file)) {
            http_response_code(404);
            exit;
        }
        $types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        header('Content-Type: ' . $types[$matches[1]]);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($file);
        exit;
    }

    private function photoExt(array $file): ?string
    {
        $tmp = $file['tmp_name'] ?? null;
        if (!is_string($tmp) || !is_uploaded_file($tmp) || filesize($tmp) > 2097152 || !class_exists('finfo')) return null;
        $info = @getimagesize($tmp);
        if (!$info) return null;
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if ($mime !== ($info['mime'] ?? '')) return null;
        return ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    }

    private function savePhoto(array $file): ?string
    {
        $ext = $this->photoExt($file);
        $dir = dirname(__DIR__, 2) . '/storage/signalements';
        if (!$ext || (!is_dir($dir) && !@mkdir($dir, 0755, true))) return null;
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        return @move_uploaded_file($file['tmp_name'], $dir . '/' . $name) ? 'storage/signalements/' . $name : null;
    }

    private function dropPhoto(?string $path): void
    {
        if ($path && preg_match('#^storage/signalements/[a-f0-9]+\.(jpg|png|webp)$#', $path)) {
            @unlink(dirname(__DIR__, 2) . '/' . $path);
        }
    }

    // ---------- Actions POST : assign / status / delete (admin), accept / start / resolve (plombier), delete (citoyen) ----------
    public function action(): void
    {
        $u = $this->me();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? '')) {
            setFlash('Requête invalide.', 'error');
            redirect('signalements');
        }
        $id = (int) $this->in($_POST, 'id');
        $op = $this->in($_POST, 'op');
        $s = $this->sc->getSignalement($id);
        if (!$this->visible($u, $s)) {
            setFlash('Signalement introuvable.', 'error');
            redirect('signalements');
        }
        $role = $u['role'];
        $uid = (int) $u['id_user'];
        $msg = null;

        if ($role === 'A' && $op === 'assign') {
            $p = (new UtilisateurC())->getUtilisateur((int) $this->in($_POST, 'plombier'));
            if ($p && $p['role'] === 'P' && $p['statut'] === 'actif' && $this->sc->assignerPlombier($id, (int) $p['id_user'], $uid)) {
                $msg = 'Plombier assigné : ' . $p['prenom'] . ' ' . $p['nom'];
            }
        } elseif ($role === 'A' && $op === 'status') {
            $n = $this->in($_POST, 'statut');
            if (isset(SignalementC::STATUTS[$n]) && ($n === 'a_traiter' || $s['id_plombier']) && $this->sc->setStatut($id, $n, $uid)) {
                $msg = 'Statut modifié : ' . SignalementC::STATUTS[$n];
            }
        } elseif ($role === 'P' && in_array($op, ['accept', 'start', 'resolve'], true) && $this->sc->etatPlombier($id, $uid, $op, $uid)) {
            $msg = ['accept' => 'Intervention acceptée', 'start' => 'Intervention en cours', 'resolve' => 'Signalement marqué comme résolu'][$op];
        } elseif ($op === 'delete' && in_array($role, ['A', 'C'], true) && $this->sc->deleteSignalement($id, $role === 'C' ? $uid : null)) {
            $this->dropPhoto($s['photo']);
            logActivity($uid, 'Signalement supprimé', 'Signalement #' . $id);
            setFlash('Signalement #' . $id . ' supprimé.');
            redirect('signalements');
        }

        if ($msg) {
            logActivity($uid, $msg, 'Signalement #' . $id);
            setFlash($msg . '.');
        } else {
            setFlash("Action impossible dans l'état actuel du signalement.", 'error');
        }
        redirect('signalement&id=' . $id);
    }

    // ---------- Statistiques (admin + plombier) ----------
    public function stats(): void
    {
        $u = $this->me();
        if ($u['role'] === 'C') redirect('signalements');
        $this->page = 'signalement-stats';
        $this->title = 'Statistiques des signalements | Aqua Flow';
        $this->render('signalements_stats', ['u' => $u, 'stats' => $this->sc->getStats($this->scope($u))]);
    }

    // ---------- Historique (3 roles) ----------
    public function historique(): void
    {
        $u = $this->me();
        $this->page = 'signalement-history';
        $this->title = 'Historique des signalements | Aqua Flow';
        $this->render('signalements_history', ['u' => $u, 'items' => $this->sc->getHistorique($this->scope($u))]);
    }
}

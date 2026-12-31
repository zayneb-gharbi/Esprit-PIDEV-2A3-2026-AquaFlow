<?php
namespace App\Controllers;

use App\Models\Compteur;
use App\Models\CompteursUtilisateurRepository;
use App\Helpers\XlsxExporter;

class CompteurController
{
    private function model(): Compteur { return new Compteur(\App\Models\Model::getConnexion()); }

    private function filtersFromRequest(): array
    {
        return [
            'numero' => trim((string)($_GET['numero'] ?? '')),
            'utilisateur' => af_is_admin() ? (int)($_GET['utilisateur'] ?? 0) : 0,
            'ville' => trim((string)($_GET['ville'] ?? '')),
            'statut' => trim((string)($_GET['statut'] ?? '')),
        ];
    }

    private function pageSize(): int
    {
        $size = (int)($_GET['per_page'] ?? 5);
        return in_array($size, [5, 10, 15, 20], true) ? $size : 5;
    }

    public function index(): void
    {
        af_compteurs_access_required();
        $citizenId = af_is_admin() ? null : af_current_user_id();
        $filters = $this->filtersFromRequest();
        $page = max(1, (int)($_GET['p'] ?? 1));
        $size = $this->pageSize();
        $sort = (string)($_GET['sort'] ?? 'installation');
        $dir = strtolower((string)($_GET['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $result = $this->model()->paginate($filters, $citizenId, $page, $size, $sort, $dir);
        $pages = max(1, (int)ceil($result['total'] / $size));
        if ($page > $pages) {
            $page = $pages;
            $result = $this->model()->paginate($filters, $citizenId, $page, $size, $sort, $dir);
        }
        af_render('compteurs/index', [
            'items'=>$result['items'], 'page'=>$page, 'pages'=>$pages, 'total'=>$result['total'],
            'perPage'=>$size, 'filters'=>$filters, 'sort'=>$sort, 'dir'=>$dir,
            'citizens'=>af_is_admin() ? (new CompteursUtilisateurRepository(\App\Models\Model::getConnexion()))->all() : [],
            'governorates'=>$this->model()->governorates($citizenId),
        ]);
    }

    public function form(): void
    {
        af_compteurs_access_required();
        $id = (int)($_GET['id'] ?? 0);
        $citizenId = af_is_admin() ? null : af_current_user_id();
        $item = $id ? $this->model()->find($id, $citizenId) : null;
        if ($id && !$item) { http_response_code(404); af_go('compteurs'); }
        af_render('compteurs/form', ['item'=>$item, 'citizens'=>af_is_admin() ? (new CompteursUtilisateurRepository(\App\Models\Model::getConnexion()))->all() : []]);
    }

    public function save(): void
    {
        af_compteurs_access_required();
        af_check_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $data = $_POST;
        $citizenId = af_is_admin() ? null : af_current_user_id();
        $citizenModel = new CompteursUtilisateurRepository(\App\Models\Model::getConnexion());

        if ($id && !$this->model()->find($id, $citizenId)) {
            http_response_code(403); af_flash('error', 'Vous ne pouvez modifier que vos propres compteurs.'); af_go('compteurs');
        }
        if (!af_is_admin()) {
            if (!$citizenId) { http_response_code(403); exit('Profil citoyen invalide.'); }
            $data['id_user'] = $citizenId;
        }

        $serial = trim((string)($data['numero_serie'] ?? ''));
        $address = trim((string)($data['adresse'] ?? ''));
        $city = trim((string)($data['ville'] ?? ''));
        $reason = trim((string)($data['motif'] ?? ''));
        $installDate = (string)($data['date_installation'] ?? '');
        $status = (string)($data['statut'] ?? '');
        $validCitizen = !empty($data['id_user']) && $citizenModel->find((int)$data['id_user']);
        $allowedGovernorates = ['Tunis','Ariana','Ben Arous','Manouba','Nabeul','Bizerte','Béja','Jendouba','Le Kef','Siliana','Sousse','Monastir','Mahdia','Sfax','Kairouan','Kasserine','Sidi Bouzid','Gabès','Médenine','Tataouine','Gafsa','Tozeur','Kébili','Zaghouan'];
        $error = null;
        $fieldErrors = [];

        if (!preg_match('/^[A-Za-z0-9-]{3,30}$/', $serial)) {
            $fieldErrors['numero_serie'] = 'Le numéro de série doit contenir entre 3 et 30 caractères (lettres, chiffres ou tirets).';
        } elseif ($address === '' || strlen($address) > 200) {
            $fieldErrors['adresse'] = 'Veuillez saisir une adresse (200 caractères maximum).';
        } elseif (!in_array($city, $allowedGovernorates, true)) {
            $fieldErrors['ville'] = 'Veuillez choisir un gouvernorat valide.';
        } elseif (!valid_date($installDate)) {
            $fieldErrors['date_installation'] = 'Veuillez saisir une date d’installation valide.';
        } elseif ($installDate > date('Y-m-d')) {
            $fieldErrors['date_installation'] = 'La date d’installation ne peut pas être dans le futur.';
        } elseif (!in_array($status, ['ACTIF', 'EN_PANNE', 'REMPLACE'], true)) {
            $fieldErrors['statut'] = 'Veuillez choisir un statut valide.';
        } elseif ($reason === '' || strlen($reason) > 250) {
            $fieldErrors['motif'] = 'Veuillez saisir un motif de 250 caractères maximum.';
        } elseif (!$validCitizen) {
            $fieldErrors['id_user'] = 'Veuillez choisir un citoyen valide.';
        }

        if (!$fieldErrors) {
            try {
                $this->model()->save($data, $id ?: null);
                af_flash('success', $id ? 'Compteur modifié avec succès.' : 'Compteur ajouté avec succès.');
                af_go('compteurs');
            } catch (\Throwable $exception) {
                $error = 'Impossible d’enregistrer ce compteur. Le numéro de série est peut-être déjà utilisé. Vérifiez les informations saisies.';
            }
        }

        $item = [
            'ID_COMPTEUR'=>$id, 'NUMERO_SERIE'=>$serial, 'ID_USER'=>$data['id_user'] ?? '',
            'ADRESSE'=>$address, 'VILLE'=>$city, 'DATE_INSTALLATION'=>$installDate,
            'STATUT'=>$status ?: 'ACTIF', 'MOTIF'=>$reason,
        ];
        af_render('compteurs/form', ['item'=>$item, 'citizens'=>af_is_admin() ? $citizenModel->all() : [], 'formError'=>$error, 'fieldErrors'=>$fieldErrors]);
    }

    public function delete(): void
    {
        af_compteurs_access_required();
        af_check_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $citizenId = af_is_admin() ? null : af_current_user_id();
        if (!$this->model()->find($id, $citizenId)) {
            http_response_code(403); af_flash('error', 'Vous ne pouvez supprimer que vos propres compteurs.'); af_go('compteurs');
        }
        try {
            $this->model()->delete($id);
            af_flash('success', 'Compteur et relevés associés supprimés avec succès.');
        } catch (\Throwable $exception) {
            af_flash('error', 'Impossible de supprimer ce compteur. Veuillez réessayer.');
        }
        af_go('compteurs');
    }

    public function export(): void
    {
        af_compteurs_access_required();
        $citizenId = af_is_admin() ? null : af_current_user_id();
        $filters = $this->filtersFromRequest();
        $sort = (string)($_GET['sort'] ?? 'installation');
        $dir = strtolower((string)($_GET['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $items = $this->model()->allFiltered($filters, $citizenId, $sort, $dir);
        $rows = [];
        foreach ($items as $item) {
            $rows[] = [
                $item['NUMERO_SERIE'], $item['CITOYEN'], $item['ADRESSE'], $item['VILLE'],
                date('d/m/Y', strtotime($item['DATE_INSTALLATION'])), $item['MOTIF'], $item['STATUT'],
            ];
        }
        XlsxExporter::send('compteurs_' . date('Ymd_His') . '.xlsx', 'Compteurs', ['Numéro de série','Citoyen','Adresse','Gouvernorat','Date d’installation','Motif','Statut'], $rows);
    }
}

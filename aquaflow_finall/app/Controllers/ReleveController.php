<?php
namespace App\Controllers;

use App\Models\Releve;
use App\Models\Compteur;
use App\Models\CompteursUtilisateurRepository;
use App\Helpers\XlsxExporter;

class ReleveController
{
    private function model(): Releve { return new Releve(\App\Models\Model::getConnexion()); }

    private function filtersFromRequest(): array
    {
        return [
            'compteur' => (int)($_GET['compteur'] ?? 0),
            'utilisateur' => af_is_admin() ? (int)($_GET['utilisateur'] ?? 0) : 0,
            'from' => trim((string)($_GET['from'] ?? '')),
            'to' => trim((string)($_GET['to'] ?? '')),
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
        $sort = (string)($_GET['sort'] ?? 'date');
        $dir = strtolower((string)($_GET['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $result = $this->model()->paginate($filters, $citizenId, $page, $size, $sort, $dir);
        $pages = max(1, (int)ceil($result['total'] / $size));
        if ($page > $pages) {
            $page = $pages;
            $result = $this->model()->paginate($filters, $citizenId, $page, $size, $sort, $dir);
        }
        $thresholds = $this->model()->consumptionThresholds($citizenId);
        af_render('releves/index', [
            'items'=>$result['items'], 'page'=>$page, 'pages'=>$pages, 'total'=>$result['total'], 'perPage'=>$size,
            'filters'=>$filters, 'sort'=>$sort, 'dir'=>$dir,
            'compteurs'=>(new Compteur(\App\Models\Model::getConnexion()))->all('', '', $citizenId),
            'citizens'=>af_is_admin() ? (new CompteursUtilisateurRepository(\App\Models\Model::getConnexion()))->all() : [],
            'thresholds'=>$thresholds,
        ]);
    }

    public function form(): void
    {
        af_compteurs_access_required();
        $id = (int)($_GET['id'] ?? 0);
        $citizenId = af_is_admin() ? null : af_current_user_id();
        $item = $id ? $this->model()->find($id, $citizenId) : null;
        if ($id && !$item) { http_response_code(404); af_go('releves'); }
        $compteurs = (new Compteur(\App\Models\Model::getConnexion()))->all('', '', $citizenId);
        $latestIndexes = $this->model()->latestIndexByMeter($citizenId, $id ?: null);
        af_render('releves/form', ['item'=>$item, 'compteurs'=>$compteurs, 'latestIndexes'=>$latestIndexes]);
    }

    public function save(): void
    {
        af_compteurs_access_required();
        af_check_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $data = $_POST;
        $citizenId = af_is_admin() ? null : af_current_user_id();
        $compteurModel = new Compteur(\App\Models\Model::getConnexion());
        $compteurs = $compteurModel->all('', '', $citizenId);

        if ($id && !$this->model()->find($id, $citizenId)) {
            http_response_code(403); af_flash('error', 'Vous ne pouvez modifier que vos propres relevés.'); af_go('releves');
        }

        $meterId = (int)($data['id_compteur'] ?? 0);
        if ($meterId > 0 && !$compteurModel->find($meterId, $citizenId)) {
            http_response_code(403); af_flash('error', 'Vous ne pouvez sélectionner que vos propres compteurs.'); af_go('releves');
        }

        $error = null;
        $fieldErrors = [];
        $date = (string)($data['date_releve'] ?? '');
        $indexValue = $data['valeur_index'] ?? '';
        if ($meterId <= 0) {
            $fieldErrors['id_compteur'] = 'Veuillez choisir un compteur.';
        } elseif (!valid_date($date)) {
            $fieldErrors['date_releve'] = 'Veuillez saisir une date de relevé valide.';
        } elseif (!is_numeric($indexValue) || (float)$indexValue < 0) {
            $fieldErrors['valeur_index'] = 'L’index relevé doit être un nombre supérieur ou égal à zéro.';
        } elseif (strlen(trim((string)($data['observation'] ?? ''))) > 250) {
            $fieldErrors['observation'] = 'L’observation ne doit pas dépasser 250 caractères.';
        }

        if (!$fieldErrors) {
            try {
                $this->model()->save($data, $id ?: null);
                af_flash('success', $id ? 'Relevé modifié avec succès.' : 'Relevé enregistré avec succès.');
                af_go('releves');
            } catch (\PDOException $exception) {
                if ((string)$exception->getCode() === '23000') {
                    $fieldErrors['date_releve'] = 'Un relevé existe déjà pour ce compteur à cette date. Veuillez choisir une autre date.';
                } else {
                    $error = 'Impossible d’enregistrer ce relevé. Veuillez vérifier les informations saisies.';
                }
            } catch (\Throwable $exception) {
                if ($exception instanceof \RuntimeException) { $message = $exception->getMessage(); if (str_contains($message, 'existe déjà')) $fieldErrors['date_releve'] = $message; else $fieldErrors['valeur_index'] = $message; }
                else { $error = 'Impossible d’enregistrer ce relevé. Veuillez vérifier les informations saisies.'; }
            }
        }

        $item = ['ID_RELEVE'=>$id, 'ID_COMPTEUR'=>$meterId, 'DATE_RELEVE'=>$date, 'VALEUR_INDEX'=>$indexValue, 'OBSERVATION'=>$data['observation'] ?? ''];
        $latestIndexes = $this->model()->latestIndexByMeter($citizenId, $id ?: null);
        af_render('releves/form', ['item'=>$item, 'compteurs'=>$compteurs, 'latestIndexes'=>$latestIndexes, 'formError'=>$error, 'fieldErrors'=>$fieldErrors]);
    }

    public function delete(): void
    {
        af_compteurs_access_required();
        af_check_csrf();
        $id = (int)($_POST['id'] ?? 0);
        $citizenId = af_is_admin() ? null : af_current_user_id();
        if (!$this->model()->find($id, $citizenId)) {
            http_response_code(403); af_flash('error', 'Vous ne pouvez supprimer que vos propres relevés.'); af_go('releves');
        }
        try {
            $this->model()->delete($id);
            af_flash('success', 'Relevé supprimé avec succès.');
        } catch (\Throwable $exception) {
            af_flash('error', 'Impossible de supprimer ce relevé. Veuillez réessayer.');
        }
        af_go('releves');
    }

    public function export(): void
    {
        af_compteurs_access_required();
        $citizenId = af_is_admin() ? null : af_current_user_id();
        $filters = $this->filtersFromRequest();
        $sort = (string)($_GET['sort'] ?? 'date');
        $dir = strtolower((string)($_GET['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $items = $this->model()->allFiltered($filters, $citizenId, $sort, $dir);
        $rows = [];
        foreach ($items as $item) {
            $rows[] = [
                $item['CITOYEN'], $item['NUMERO_SERIE'], date('d/m/Y', strtotime($item['DATE_RELEVE'])),
                (float)$item['VALEUR_INDEX'], (float)$item['CONSOMMATION'], $item['OBSERVATION'] ?? '',
            ];
        }
        XlsxExporter::send('releves_' . date('Ymd_His') . '.xlsx', 'Relevés', ['Citoyen','Compteur','Date du relevé','Index (m³)','Consommation (m³)','Observation'], $rows);
    }
}

<?php
namespace App\Controllers;

require_once __DIR__ . '/../Models/Model.php';
require_once __DIR__ . '/../Models/Historique.php';

use App\Models\Model;
use PDO;
use PDOException;

// HistoriqueC.php : le CRUD de l'historique (comme UtilisateurC pour Utilisateur)
class HistoriqueC
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Model::getConnexion();
    }

    // ---------- Create (INSERT INTO) ----------
    // id_historique est NULL : AUTO_INCREMENT genere le numero automatiquement.
    // Si l'entite n'a pas de date, la base met l'heure courante.
    // renvoie true si l'insertion a reussi, false sinon
    public function addHistorique($historique)
    {
        $sql = "INSERT INTO historique (id_historique, id_user, action, description, date_action)
                VALUES (NULL, :id_user, :action, :description,
                        COALESCE(:date_action, CURRENT_TIMESTAMP))";
        try {
            $query = $this->db->prepare($sql);
            $query->execute([
                'id_user'     => $historique->getIdUser(),
                'action'      => $historique->getAction(),
                'description' => $historique->getDescription(),
                'date_action' => $historique->getDateAction() ?: null
            ]);
            return $query->rowCount() == 1;
        } catch (PDOException $e) {
            error_log('Historique: ' . $e->getMessage());
            return false;
        }
    }

    // ---------- Read (SELECT) ----------
    public function getActions(): array
    {
        $stmt = $this->db->query('SELECT DISTINCT action FROM historique ORDER BY action');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getPersonnel(int $idUser, array $f, int $limit, int $offset): array
    {
        $where = ' WHERE h.id_user = :id_user';
        $params = ['id_user' => $idUser];
        $this->filters($where, $params, $f, 'h.');
        $count = $this->db->prepare('SELECT COUNT(*) FROM historique h' . $where);
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $sql = "SELECT h.action, h.description,
                       DATE_FORMAT(h.date_action, '%Y-%m-%d %H:%i:%s') AS date_action
                FROM historique h{$where}
                ORDER BY h.date_action DESC, h.id_historique DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue(':' . ltrim($k, ':'), $v);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function getGlobal(array $f, int $limit, int $offset): array
    {
        $where = ' WHERE 1=1';
        $params = [];
        $fNoSearch = $f; $fNoSearch['q'] = '';
        $this->filters($where, $params, $fNoSearch, 'h.');
        if ($f['role'] !== '') {
            $where .= ' AND u.role = :role';
            $params['role'] = $f['role'];
        }
        if ($f['q'] !== '') {
            $where .= ' AND (UPPER(u.nom) LIKE UPPER(:q1) OR UPPER(u.prenom) LIKE UPPER(:q2) OR UPPER(u.email) LIKE UPPER(:q3) OR UPPER(h.action) LIKE UPPER(:q4) OR UPPER(h.description) LIKE UPPER(:q5))';
            $term = '%' . $f['q'] . '%';
            foreach (['q1','q2','q3','q4','q5'] as $key) $params[$key] = $term;
        }

        $base = ' FROM historique h INNER JOIN utilisateur u ON u.id_user = h.id_user' . $where;
        $count = $this->db->prepare('SELECT COUNT(*)' . $base);
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $sql = "SELECT h.action, h.description,
                       DATE_FORMAT(h.date_action, '%Y-%m-%d %H:%i:%s') AS date_action,
                       u.id_user, u.nom, u.prenom, u.email, u.role" . $base . "
                ORDER BY h.date_action DESC, h.id_historique DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue(':' . ltrim($k, ':'), $v);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    private function filters(string &$where, array &$params, array $f, string $prefix): void
    {
        if ($f['q'] !== '' && $prefix === 'h.') {
            // Global search is handled in getGlobal; personal search is limited to activity text.
            if (!isset($params['q1'])) {
                $where .= ' AND (UPPER(h.action) LIKE UPPER(:q1) OR UPPER(h.description) LIKE UPPER(:q2))';
                $term = '%' . $f['q'] . '%';
                $params['q1'] = $term;
                $params['q2'] = $term;
            }
        }
        if ($f['action'] !== '') {
            $where .= ' AND h.action = :action';
            $params['action'] = $f['action'];
        }
        if ($f['date'] !== '') {
            if ($f['date_mode'] === 'before') {
                $where .= " AND h.date_action < CAST(:date_before AS DATE)";
                $params['date_before'] = $f['date'];
            } elseif ($f['date_mode'] === 'after') {
                $where .= " AND h.date_action >= DATE_ADD(CAST(:date_after AS DATE), INTERVAL 1 DAY)";
                $params['date_after'] = $f['date'];
            } else {
                $where .= " AND h.date_action >= CAST(:date_start AS DATE)
                            AND h.date_action < DATE_ADD(CAST(:date_end AS DATE), INTERVAL 1 DAY)";
                $params['date_start'] = $f['date'];
                $params['date_end'] = $f['date'];
            }
        }
    }

    public function getStats(): array
    {
        $total = (int)$this->db->query('SELECT COUNT(*) FROM historique')->fetchColumn();
        $today = (int)$this->db->query(
            "SELECT COUNT(*) FROM historique WHERE DATE(date_action) = CURRENT_DATE"
        )->fetchColumn();
        $users = (int)$this->db->query(
            'SELECT COUNT(DISTINCT id_user) FROM historique'
        )->fetchColumn();
        return ['total' => $total, 'today' => $today, 'users' => $users];
    }
}

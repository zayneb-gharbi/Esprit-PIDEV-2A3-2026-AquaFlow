<?php
namespace App\Controllers;

require_once __DIR__ . '/../Models/Model.php';
require_once __DIR__ . '/../Models/Signalement.php';

use App\Models\Model;
use App\Models\Signalement;
use PDO;
use PDOException;

// SignalementC.php : le CRUD des signalements (comme HistoriqueC pour Historique)
class SignalementC
{
    // valeur stockee en base => libelle affiche
    public const STATUTS = ['a_traiter' => 'A traiter', 'attribue' => 'Attribué', 'en_cours' => 'En cours', 'resolu' => 'Résolu'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Model::getConnexion();
    }

    private const SELECT = "SELECT s.id_signalement, s.id_user, s.id_type, s.id_plombier, s.ville, s.adresse, s.description,
            s.photo, s.statut, s.acceptee, DATE_FORMAT(s.date_signalement, '%Y-%m-%d') AS date_signalement,
            t.libelle AS type_libelle, t.description AS type_description,
            u.nom, u.prenom, u.email, u.telephone, p.nom AS plombier_nom, p.prenom AS plombier_prenom, p.telephone AS plombier_telephone
        FROM signalement s
        JOIN type_signalement t ON t.id_type = s.id_type
        JOIN utilisateur u ON u.id_user = s.id_user
        LEFT JOIN utilisateur p ON p.id_user = s.id_plombier";

    // Ce que chaque role a le droit de voir : admin = tout, plombier = ses interventions, citoyen = ses signalements
    private function scope(array $sc, array &$params): string
    {
        if (($sc['role'] ?? '') === 'P' || ($sc['role'] ?? '') === 'C') {
            $params['scope_id'] = (int) ($sc['id'] ?? 0);
            return $sc['role'] === 'P' ? ' AND s.id_plombier = :scope_id' : ' AND s.id_user = :scope_id';
        }
        return ($sc['role'] ?? '') === 'A' ? '' : ' AND 1=0';
    }

    // ---------- Create (INSERT INTO) ----------
    // id_signalement est NULL : AUTO_INCREMENT genere le numero. Renvoie le nouvel id (0 si echec).
    public function addSignalement(Signalement $s, ?int $actor = null): int
    {
        if ($actor !== null && $actor !== (int) $s->getIdUser()) return 0;
        if ($actor !== null && $this->db->inTransaction()) return 0;
        $sql = "INSERT INTO signalement (id_user, id_type, ville, adresse, description, photo)
                SELECT u.id_user, :id_type, :ville, :adresse, :description, :photo
                FROM utilisateur u WHERE u.id_user = :id_user AND u.role = 'C' AND u.statut = 'actif'";
        try {
            if ($actor !== null) $this->db->beginTransaction();
            $q = $this->db->prepare($sql);
            $q->execute([
                'id_user' => $s->getIdUser(), 'id_type' => $s->getIdType(), 'ville' => $s->getVille(),
                'adresse' => $s->getAdresse(), 'description' => $s->getDescription(), 'photo' => $s->getPhoto(),
            ]);
            if ($q->rowCount() !== 1) {
                if ($actor !== null) $this->db->rollBack();
                return 0;
            }
            $id = (int) $this->db->lastInsertId();
            if ($actor !== null) {
                $this->writeEvent($id, $actor, 'Signalement créé');
                $this->db->commit();
            }
            return $id;
        } catch (\Exception $e) {
            if ($actor !== null && $this->db->inTransaction()) $this->db->rollBack();
            error_log('Signalement: ' . $e->getMessage());
            return 0;
        }
    }

    // ---------- Read (SELECT) ----------
    public function getSignalements(array $sc, array $f): array
    {
        $params = [];
        $where = ' WHERE 1=1' . $this->scope($sc, $params);
        $f += ['q' => '', 'statut' => '', 'type' => 0, 'tab' => 'all'];
        if ($f['q'] !== '') {
            $where .= ' AND (UPPER(s.ville) LIKE UPPER(:q1) OR UPPER(s.adresse) LIKE UPPER(:q2)';
            $params['q1'] = '%' . $f['q'] . '%';
            $params['q2'] = '%' . $f['q'] . '%';
            if (ctype_digit($f['q'])) { $where .= ' OR s.id_signalement = :qid'; $params['qid'] = (int) $f['q']; }
            $where .= ')';
        }
        if ($f['statut'] !== '') { $where .= ' AND s.statut = :statut'; $params['statut'] = $f['statut']; }
        if ($f['type'] > 0) { $where .= ' AND s.id_type = :type'; $params['type'] = $f['type']; }
        if ($f['tab'] === 'open') $where .= " AND s.statut <> 'resolu'";
        if ($f['tab'] === 'done') $where .= " AND s.statut = 'resolu'";
        try {
            $q = $this->db->prepare(self::SELECT . $where . ' ORDER BY s.id_signalement DESC');
            $q->execute($params);
            return $q->fetchAll();
        } catch (PDOException $e) {
            error_log('Signalement: ' . $e->getMessage());
            return [];
        }
    }

    public function getSignalement(int $id)
    {
        try {
            $q = $this->db->prepare(self::SELECT . ' WHERE s.id_signalement = :id');
            $q->execute(['id' => $id]);
            return $q->fetch();
        } catch (PDOException $e) {
            error_log('Signalement: ' . $e->getMessage());
            return false;
        }
    }

    // ---------- Update ----------
    // Citoyen : seulement ses signalements encore "A traiter"
    public function updateSignalement(Signalement $s, ?int $actor = null): bool
    {
        if ($actor !== null && $actor !== (int) $s->getIdUser()) return false;
        $sql = "UPDATE signalement SET id_type = :id_type, ville = :ville, adresse = :adresse, description = :description, photo = :photo
                WHERE id_signalement = :id AND id_user = :id_user AND statut = 'a_traiter'
                  AND EXISTS (SELECT 1 FROM utilisateur u WHERE u.id_user = signalement.id_user AND u.role = 'C' AND u.statut = 'actif')";
        return $this->run($sql, [
            'id_type' => $s->getIdType(), 'ville' => $s->getVille(), 'adresse' => $s->getAdresse(), 'description' => $s->getDescription(),
            'photo' => $s->getPhoto(), 'id' => $s->getIdSignalement(), 'id_user' => $s->getIdUser(),
        ], (int) $s->getIdSignalement(), $actor, 'Signalement modifié');
    }

    public function assignerPlombier(int $id, int $plombier, ?int $actor = null): bool
    {
        $sql = "UPDATE signalement SET statut = 'attribue', acceptee = 0, id_plombier = :plombier
                WHERE id_signalement = :id AND statut <> 'resolu'
                  AND (id_plombier IS NULL OR id_plombier <> :autre_plombier)
                  AND EXISTS (SELECT 1 FROM utilisateur u WHERE u.id_user = :plombier_actif AND u.role = 'P' AND u.statut = 'actif')";
        $params = ['id' => $id, 'plombier' => $plombier, 'autre_plombier' => $plombier, 'plombier_actif' => $plombier];
        if ($actor !== null) {
            $sql .= " AND EXISTS (SELECT 1 FROM utilisateur a WHERE a.id_user = :actor AND a.role = 'A' AND a.statut = 'actif')";
            $params['actor'] = $actor;
        }
        return $this->run($sql, $params, $id, $actor, 'Plombier #' . $plombier . ' attribué');
    }

    public function setStatut(int $id, string $statut, ?int $actor = null): bool
    {
        if (!isset(self::STATUTS[$statut])) return false;
        $params = ['id' => $id, 'statut' => $statut, 'different' => $statut];
        if ($statut === 'a_traiter') {
            $sql = "UPDATE signalement SET statut = :statut, id_plombier = NULL, acceptee = 0
                    WHERE id_signalement = :id AND statut <> :different";
        } else {
            $sql = "UPDATE signalement SET statut = :statut, acceptee = :acceptee
                    WHERE id_signalement = :id AND statut <> :different
                      AND EXISTS (SELECT 1 FROM utilisateur p WHERE p.id_user = signalement.id_plombier AND p.role = 'P' AND p.statut = 'actif')";
            $params['acceptee'] = $statut === 'attribue' ? 0 : 1;
        }
        if ($actor !== null) {
            $sql .= " AND EXISTS (SELECT 1 FROM utilisateur a WHERE a.id_user = :actor AND a.role = 'A' AND a.statut = 'actif')";
            $params['actor'] = $actor;
        }
        return $this->run($sql, $params, $id, $actor, 'Statut : ' . self::STATUTS[$statut]);
    }

    public function etatPlombier(int $id, int $plombier, string $op, ?int $actor = null): bool
    {
        if ($actor !== null && $actor !== $plombier) return false;
        $set = [
            'accept'  => "acceptee = 1 WHERE statut = 'attribue' AND acceptee = 0",
            'start'   => "statut = 'en_cours' WHERE statut = 'attribue' AND acceptee = 1",
            'resolve' => "statut = 'resolu' WHERE statut = 'en_cours' AND acceptee = 1",
        ];
        $labels = ['accept' => 'Intervention acceptée', 'start' => 'Intervention démarrée', 'resolve' => 'Signalement résolu'];
        if (!isset($set[$op])) return false;
        $sql = 'UPDATE signalement SET ' . $set[$op] . " AND id_signalement = :id AND id_plombier = :plombier
                AND EXISTS (SELECT 1 FROM utilisateur u WHERE u.id_user = :plombier_actif AND u.role = 'P' AND u.statut = 'actif')";
        return $this->run($sql, ['id' => $id, 'plombier' => $plombier, 'plombier_actif' => $plombier], $id, $actor, $labels[$op]);
    }

    // ---------- Delete ----------
    // $owner = id du citoyen : il ne peut supprimer que ses signalements "A traiter". null = admin.
    public function deleteSignalement(int $id, ?int $owner = null): bool
    {
        $sql = 'DELETE FROM signalement WHERE id_signalement = :id';
        $params = ['id' => $id];
        if ($owner !== null) {
            $sql .= " AND id_user = :id_user AND statut = 'a_traiter'
                      AND EXISTS (SELECT 1 FROM utilisateur u WHERE u.id_user = signalement.id_user AND u.role = 'C' AND u.statut = 'actif')";
            $params['id_user'] = $owner;
        }
        return $this->run($sql, $params);
    }

    private function run(string $sql, array $params, ?int $report = null, ?int $actor = null, string $action = ''): bool
    {
        if ($actor !== null && $this->db->inTransaction()) return false;
        try {
            if ($actor !== null) $this->db->beginTransaction();
            $q = $this->db->prepare($sql);
            $q->execute($params);
            if ($q->rowCount() !== 1) {
                if ($actor !== null) $this->db->rollBack();
                return false;
            }
            if ($actor !== null) {
                $this->writeEvent($report, $actor, $action);
                $this->db->commit();
            }
            return true;
        } catch (\Exception $e) {
            if ($actor !== null && $this->db->inTransaction()) $this->db->rollBack();
            error_log('Signalement: ' . $e->getMessage());
            return false;
        }
    }

    private function writeEvent(int $report, int $actor, string $action): void
    {
        $q = $this->db->prepare('INSERT INTO signalement_historique (id_signalement, id_user, action) VALUES (:report, :actor, :action)');
        $q->execute(['report' => $report, 'actor' => $actor, 'action' => $action]);
        if ($q->rowCount() !== 1) throw new \RuntimeException('Historique non enregistré.');
    }

    public function getCompteurs(array $sc): array
    {
        $counts = array_fill_keys(array_keys(self::STATUTS), 0);
        $params = [];
        $sql = 'SELECT s.statut, COUNT(*) AS nb FROM signalement s WHERE 1=1' . $this->scope($sc, $params) . ' GROUP BY s.statut';
        try {
            $q = $this->db->prepare($sql);
            $q->execute($params);
            foreach ($q->fetchAll() as $row) {
                if (isset($counts[$row['statut']])) $counts[$row['statut']] = (int) $row['nb'];
            }
        } catch (PDOException $e) { error_log('Signalement: ' . $e->getMessage()); }
        return $counts;
    }

    // ---------- Statistiques : [libelle => nombre] par statut / type / ville ----------
    public function getStats(array $sc): array
    {
        $p = [];
        $w = ' WHERE 1=1' . $this->scope($sc, $p);
        $queries = [
            'statuts' => "SELECT s.statut, COUNT(*) FROM signalement s$w GROUP BY s.statut",
            'types'   => "SELECT t.libelle, COUNT(*) FROM signalement s JOIN type_signalement t ON t.id_type = s.id_type$w GROUP BY t.libelle ORDER BY COUNT(*) DESC",
            'villes'  => "SELECT s.ville, COUNT(*) FROM signalement s$w GROUP BY s.ville ORDER BY COUNT(*) DESC",
        ];
        $out = [];
        try {
            foreach ($queries as $key => $sql) {
                $q = $this->db->prepare($sql);
                $q->execute($p);
                $out[$key] = $q->fetchAll(PDO::FETCH_KEY_PAIR);
            }
        } catch (PDOException $e) {
            error_log('Signalement: ' . $e->getMessage());
        }
        return $out + ['statuts' => [], 'types' => [], 'villes' => []];
    }

    // ---------- Historique des signalements ----------
    public function addEvent(int $idSignalement, int $idUser, string $action): bool
    {
        return $this->run('INSERT INTO signalement_historique (id_event, id_signalement, id_user, action) VALUES (NULL, :s, :u, :a)',
            ['s' => $idSignalement, 'u' => $idUser, 'a' => $action]);
    }

    public function getEvents(int $idSignalement): array
    {
        $sql = "SELECT h.action, DATE_FORMAT(h.date_action, '%Y-%m-%d %H:%i') AS date_action, u.nom, u.prenom, u.role
                FROM signalement_historique h JOIN utilisateur u ON u.id_user = h.id_user
                WHERE h.id_signalement = :id ORDER BY h.date_action DESC, h.id_event DESC";
        try {
            $q = $this->db->prepare($sql);
            $q->execute(['id' => $idSignalement]);
            return $q->fetchAll();
        } catch (PDOException $e) {
            error_log('Signalement: ' . $e->getMessage());
            return [];
        }
    }

    public function getHistorique(array $sc): array
    {
        $p = [];
        $sql = "SELECT h.id_signalement, h.action, DATE_FORMAT(h.date_action, '%Y-%m-%d %H:%i') AS date_action, u.nom, u.prenom, u.role, t.libelle AS type_libelle, s.ville
                    FROM signalement_historique h
                    JOIN signalement s ON s.id_signalement = h.id_signalement
                    JOIN type_signalement t ON t.id_type = s.id_type
                    JOIN utilisateur u ON u.id_user = h.id_user
                    WHERE 1=1" . $this->scope($sc, $p) . "
                    ORDER BY h.date_action DESC, h.id_event DESC
                    LIMIT 200";
        try {
            $q = $this->db->prepare($sql);
            $q->execute($p);
            return $q->fetchAll();
        } catch (PDOException $e) {
            error_log('Signalement: ' . $e->getMessage());
            return [];
        }
    }
}

<?php
namespace App\Controllers;

require_once __DIR__ . '/../Models/Model.php';
require_once __DIR__ . '/../Models/TypeSignalement.php';

use App\Models\Model;
use App\Models\TypeSignalement;
use PDO;
use PDOException;

// TypeSignalementC.php : lecture des categories de problemes (table type_signalement)
class TypeSignalementC
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Model::getConnexion();
    }

    public function getTypes(): array
    {
        try {
            return $this->db->query('SELECT id_type, libelle, description FROM type_signalement ORDER BY id_type')->fetchAll();
        } catch (PDOException $e) {
            error_log('TypeSignalement: ' . $e->getMessage());
            return [];
        }
    }

    public function getType(int $id)
    {
        try {
            $q = $this->db->prepare('SELECT id_type, libelle, description FROM type_signalement WHERE id_type = :id');
            $q->execute(['id' => $id]);
            return $q->fetch();
        } catch (PDOException $e) {
            error_log('TypeSignalement: ' . $e->getMessage());
            return false;
        }
    }

    public function getTypesAvecNombre(): array
    {
        $sql = 'SELECT t.id_type, t.libelle, t.description, COUNT(s.id_signalement) AS nb
                FROM type_signalement t LEFT JOIN signalement s ON s.id_type = t.id_type
                GROUP BY t.id_type, t.libelle, t.description ORDER BY t.id_type';
        try { return $this->db->query($sql)->fetchAll(); }
        catch (PDOException $e) { error_log('TypeSignalement: ' . $e->getMessage()); return []; }
    }

    public function libelleExiste(string $libelle, ?int $exclude = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM type_signalement WHERE libelle = :libelle';
        $params = ['libelle' => trim($libelle)];
        if ($exclude !== null) { $sql .= ' AND id_type <> :id'; $params['id'] = $exclude; }
        try {
            $q = $this->db->prepare($sql); $q->execute($params);
            return (int) $q->fetchColumn() > 0;
        } catch (PDOException $e) { error_log('TypeSignalement: ' . $e->getMessage()); return true; }
    }

    public function typeUtilise(int $id): bool
    {
        try {
            $q = $this->db->prepare('SELECT COUNT(*) FROM signalement WHERE id_type = :id');
            $q->execute(['id' => $id]);
            return (int) $q->fetchColumn() > 0;
        } catch (PDOException $e) { error_log('TypeSignalement: ' . $e->getMessage()); return true; }
    }

    private function valide(TypeSignalement $type): bool
    {
        $size = mb_strlen(trim((string) $type->getLibelle()));
        return $size >= 3 && $size <= 100 && mb_strlen((string) $type->getDescription()) <= 255;
    }

    public function addType(TypeSignalement $type): int
    {
        if (!$this->valide($type) || $this->libelleExiste($type->getLibelle())) return 0;
        try {
            $q = $this->db->prepare('INSERT INTO type_signalement (libelle, description) VALUES (:libelle, :description)');
            $q->execute(['libelle' => trim($type->getLibelle()), 'description' => $type->getDescription() === '' ? null : $type->getDescription()]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) { error_log('TypeSignalement: ' . $e->getMessage()); return 0; }
    }

    public function updateType(TypeSignalement $type): bool
    {
        $id = (int) $type->getIdType();
        if ($id < 1 || !$this->valide($type) || $this->libelleExiste($type->getLibelle(), $id)) return false;
        try {
            $q = $this->db->prepare('UPDATE type_signalement SET libelle = :libelle, description = :description WHERE id_type = :id');
            $q->execute(['id' => $id, 'libelle' => trim($type->getLibelle()), 'description' => $type->getDescription() === '' ? null : $type->getDescription()]);
            return $q->rowCount() === 1;
        } catch (PDOException $e) { error_log('TypeSignalement: ' . $e->getMessage()); return false; }
    }

    public function deleteType(int $id): bool
    {
        try {
            $q = $this->db->prepare('DELETE FROM type_signalement WHERE id_type = :id AND NOT EXISTS (SELECT 1 FROM signalement s WHERE s.id_type = :used_id)');
            $q->execute(['id' => $id, 'used_id' => $id]);
            return $q->rowCount() === 1;
        } catch (PDOException $e) { error_log('TypeSignalement: ' . $e->getMessage()); return false; }
    }
}

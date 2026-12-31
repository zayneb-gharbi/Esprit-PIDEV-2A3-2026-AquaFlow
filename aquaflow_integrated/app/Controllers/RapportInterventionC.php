<?php
namespace App\Controllers;

require_once __DIR__ . '/../Models/Model.php';
require_once __DIR__ . '/../Models/RapportIntervention.php';

use App\Models\Model;
use PDOException;

// RapportInterventionC.php : le CRUD des rapports d'intervention (comme UtilisateurC pour Utilisateur)
class RapportInterventionC
{
    // requete de lecture commune : le rapport + son auteur
    private $select = "SELECT r.id_rapport, r.id_intervention, r.id_user, r.description_travaux, r.materiel_utilise,
                              r.duree_minutes, r.date_rapport, u.nom AS auteur_nom, u.prenom AS auteur_prenom
                       FROM rapport_intervention r
                       LEFT JOIN utilisateur u ON u.id_user = r.id_user";

    // ---------- Create (INSERT INTO) ----------
    public function addRapport($rapport)
    {
        $sql = "INSERT INTO rapport_intervention (id_rapport, id_intervention, id_user, description_travaux, materiel_utilise, duree_minutes)
                VALUES (NULL, :id_intervention, :id_user, :description_travaux, :materiel_utilise, :duree_minutes)";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id_intervention'     => $rapport->getIdIntervention(),
                'id_user'             => $rapport->getIdUser(),
                'description_travaux' => $rapport->getDescriptionTravaux(),
                'materiel_utilise'    => $rapport->getMaterielUtilise(),
                'duree_minutes'       => $rapport->getDureeMinutes()
            ]);
            return (int) $db->lastInsertId();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    // ---------- Read (SELECT) : les rapports d'une intervention (relation 1-N) ----------
    public function getRapportsByIntervention($idIntervention)
    {
        $sql = $this->select . " WHERE r.id_intervention = :id ORDER BY r.date_rapport DESC, r.id_rapport DESC";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $idIntervention]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    // ---------- Read (SELECT) : un seul rapport (fetch) ----------
    public function getRapport($id)
    {
        $sql = $this->select . " WHERE r.id_rapport = :id";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    // ---------- Update ----------
    public function updateRapport($rapport)
    {
        $sql = "UPDATE rapport_intervention SET description_travaux = :description_travaux,
                       materiel_utilise = :materiel_utilise, duree_minutes = :duree_minutes
                WHERE id_rapport = :id";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'description_travaux' => $rapport->getDescriptionTravaux(),
                'materiel_utilise'    => $rapport->getMaterielUtilise(),
                'duree_minutes'       => $rapport->getDureeMinutes(),
                'id'                  => $rapport->getIdRapport()
            ]);
            return $query->rowCount() == 1;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    // ---------- Delete ----------
    public function deleteRapport($id)
    {
        $sql = "DELETE FROM rapport_intervention WHERE id_rapport = :id";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->rowCount() == 1;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }
}

<?php
namespace App\Controllers;

require_once __DIR__ . '/../Models/Model.php';
require_once __DIR__ . '/../Models/Intervention.php';

use App\Models\Model;
use PDOException;

// InterventionC.php : le CRUD des interventions (comme UtilisateurC pour Utilisateur)
class InterventionC
{
    // valeur stockee en base => libelle affiche
    const STATUTS = ['planifiee' => 'Planifiée', 'en_cours' => 'En cours', 'terminee' => 'Terminée'];

    // requete de lecture commune : l'intervention + le plombier + le signalement + le nombre de rapports
    private $select = "SELECT i.id_intervention, i.id_signalement, i.id_plombier, i.titre, i.description,
                              i.date_intervention, i.statut, i.date_creation, i.materiel_prevu,
                              p.nom AS plombier_nom, p.prenom AS plombier_prenom,
                              s.ville AS signalement_ville,
                              (SELECT COUNT(*) FROM rapport_intervention r WHERE r.id_intervention = i.id_intervention) AS nb_rapports
                       FROM intervention i
                       LEFT JOIN utilisateur p ON p.id_user = i.id_plombier
                       LEFT JOIN signalement s ON s.id_signalement = i.id_signalement";

    // ---------- Create (INSERT INTO) ----------
    // id_intervention est NULL : AUTO_INCREMENT genere le numero. Renvoie le nouvel id (0 si echec).
    public function addIntervention($intervention)
    {
        $sql = "INSERT INTO intervention (id_intervention, id_signalement, id_plombier, titre, description, date_intervention, statut, materiel_prevu)
                VALUES (NULL, :id_signalement, :id_plombier, :titre, :description, :date_intervention, :statut, :materiel_prevu)";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id_signalement'    => $intervention->getIdSignalement(),
                'id_plombier'       => $intervention->getIdPlombier(),
                'titre'             => $intervention->getTitre(),
                'description'       => $intervention->getDescription(),
                'date_intervention' => $intervention->getDateIntervention(),
                'statut'            => $intervention->getStatut(),
                'materiel_prevu'    => $intervention->getMaterielPrevu()
            ]);
            return (int) $db->lastInsertId();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    // ---------- Read (SELECT) : toutes les interventions, ou celles d'un plombier ----------
    public function getInterventions($idPlombier = null)
    {
        $sql = $this->select;
        $params = [];
        if ($idPlombier !== null) {
            $sql .= " WHERE i.id_plombier = :id_plombier";
            $params['id_plombier'] = $idPlombier;
        }
        $sql .= " ORDER BY i.date_intervention DESC, i.id_intervention DESC";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    // ---------- Read : toutes les tâches liées à un signalement ----------
    public function getInterventionsBySignalement($idSignalement)
    {
        $sql = $this->select . " WHERE i.id_signalement = :id_signalement ORDER BY i.date_intervention DESC";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id_signalement' => $idSignalement]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    // ---------- Read (SELECT) : une seule intervention (fetch) ----------
    public function getIntervention($id)
    {
        $sql = $this->select . " WHERE i.id_intervention = :id";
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
    public function updateIntervention($intervention)
    {
        $sql = "UPDATE intervention SET id_signalement = :id_signalement, id_plombier = :id_plombier, titre = :titre,
                       description = :description, date_intervention = :date_intervention, statut = :statut, materiel_prevu = :materiel_prevu
                WHERE id_intervention = :id";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id_signalement'    => $intervention->getIdSignalement(),
                'id_plombier'       => $intervention->getIdPlombier(),
                'titre'             => $intervention->getTitre(),
                'description'       => $intervention->getDescription(),
                'date_intervention' => $intervention->getDateIntervention(),
                'statut'            => $intervention->getStatut(),
                'materiel_prevu'    => $intervention->getMaterielPrevu(),
                'id'                => $intervention->getIdIntervention()
            ]);
            return $query->rowCount() == 1;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    // ---------- Delete (les rapports de l'intervention sont supprimes avec elle : ON DELETE CASCADE) ----------
    public function deleteIntervention($id)
    {
        $sql = "DELETE FROM intervention WHERE id_intervention = :id";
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

    // ---------- Listes pour les menus deroulants du formulaire ----------
    public function getPlombiers()
    {
        $sql = "SELECT id_user, nom, prenom FROM utilisateur WHERE role = 'P' AND statut = 'actif' ORDER BY nom";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function getSignalements()
    {
        $sql = "SELECT id_signalement, ville, adresse FROM signalement ORDER BY id_signalement DESC";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}

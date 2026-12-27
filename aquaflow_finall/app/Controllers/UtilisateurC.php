<?php
namespace App\Controllers;

require_once __DIR__ . '/../Models/Model.php';
require_once __DIR__ . '/../Models/Utilisateur.php';

use App\Models\Model;
use PDOException;

// UtilisateurC.php : le CRUD (comme PersonneC du Chapitre 6)
class UtilisateurC
{
    // ---------- Create (INSERT INTO) ----------
    // id_user est NULL : AUTO_INCREMENT genere le numero automatiquement
    // renvoie true si l'insertion a reussi, false sinon
    public function addUtilisateur($utilisateur)
    {
        $sql = "INSERT INTO utilisateur (id_user, nom, prenom, email, telephone, mot_de_passe, role, statut, zone_service, experience)
                VALUES (NULL, :nom, :prenom, :email, :telephone, :mot_de_passe, :role, :statut, :zone_service, :experience)";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'nom'          => $utilisateur->getNom(),
                'prenom'       => $utilisateur->getPrenom(),
                'email'        => $utilisateur->getEmail(),
                'telephone'    => $utilisateur->getTelephone(),
                'mot_de_passe' => $utilisateur->getMotDePasse(),
                'role'         => $utilisateur->getRole(),
                'statut'       => $utilisateur->getStatut(),
                'zone_service' => $utilisateur->getZoneService(),
                'experience'   => $utilisateur->getExperience()
            ]);
            return $query->rowCount() == 1;
        } catch (PDOException $e) {
            error_log($e->getMessage());   // journal (Chapitre 6 : bonnes pratiques)
            return false;
        }
    }

    // ---------- Read (SELECT) : tous les utilisateurs ----------
    public function getUtilisateurs()
    {
        $sql = "SELECT * FROM utilisateur";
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

    // ---------- Read (SELECT) : un seul utilisateur (fetch) ----------
    public function getUtilisateur($id)
    {
        $sql = "SELECT * FROM utilisateur WHERE id_user = :id";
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

    // ---------- Read : un utilisateur par email OU telephone (pour le login) ----------
    public function getUtilisateurByIdentifiant($identifiant)
    {
        $sql = "SELECT * FROM utilisateur WHERE email = :email OR telephone = :telephone";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['email' => $identifiant, 'telephone' => $identifiant]);
            return $query->fetch();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    // ---------- Mot de passe (partie Yasmine) : reinitialisation par lien + changement ----------
    public function getActiveUtilisateurByEmail($email)
    {
        try {
            $query = Model::getConnexion()->prepare(
                "SELECT id_user, email, nom, prenom FROM utilisateur
                 WHERE LOWER(email) = LOWER(:email) AND statut = 'actif'"
            );
            $query->execute(['email' => $email]);
            return $query->fetch();
        } catch (PDOException $e) {
            error_log('Password reset account lookup failed (SQLSTATE ' . $e->getCode() . ').');
            return false;
        }
    }

    public function createPasswordResetToken($id, $tokenHash)
    {
        $db = Model::getConnexion();
        try {
            $db->beginTransaction();
            $cleanup = $db->prepare(
                'DELETE FROM password_reset_token
                 WHERE id_user = :id AND (used_at IS NOT NULL OR expires_at <= CURRENT_TIMESTAMP)'
            );
            $cleanup->execute(['id' => $id]);
            $revoke = $db->prepare(
                'UPDATE password_reset_token SET used_at = CURRENT_TIMESTAMP
                 WHERE id_user = :id AND used_at IS NULL'
            );
            $revoke->execute(['id' => $id]);
            $insert = $db->prepare(
                "INSERT INTO password_reset_token (token_hash, id_user, expires_at)
                 VALUES (:token_hash, :id, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 1 HOUR))"
            );
            $insert->execute(['token_hash' => $tokenHash, 'id' => $id]);
            $db->commit();
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Password reset token creation failed (SQLSTATE ' . $e->getCode() . ').');
            return false;
        }
    }

    public function invalidatePasswordResetToken($tokenHash)
    {
        try {
            $query = Model::getConnexion()->prepare(
                'UPDATE password_reset_token SET used_at = CURRENT_TIMESTAMP
                 WHERE token_hash = :token_hash AND used_at IS NULL'
            );
            $query->execute(['token_hash' => $tokenHash]);
            return $query->rowCount() === 1;
        } catch (PDOException $e) {
            error_log('Password reset token invalidation failed (SQLSTATE ' . $e->getCode() . ').');
            return false;
        }
    }

    public function isPasswordResetTokenValid($tokenHash)
    {
        try {
            $query = Model::getConnexion()->prepare(
                "SELECT COUNT(*) FROM password_reset_token t
                 JOIN utilisateur u ON u.id_user = t.id_user
                 WHERE t.token_hash = :token_hash AND t.used_at IS NULL
                   AND t.expires_at > CURRENT_TIMESTAMP AND u.statut = 'actif'"
            );
            $query->execute(['token_hash' => $tokenHash]);
            return (int) $query->fetchColumn() === 1;
        } catch (PDOException $e) {
            error_log('Password reset token validation failed (SQLSTATE ' . $e->getCode() . ').');
            return null;
        }
    }

    // ---------- Read : le titulaire d'un jeton de reinitialisation (pour la notification e-mail) ----------
    // renvoie la ligne utilisateur (email, nom, prenom) ou null si le jeton est inconnu
    public function getUtilisateurByResetToken($tokenHash)
    {
        try {
            $query = Model::getConnexion()->prepare(
                'SELECT u.id_user, u.email, u.nom, u.prenom
                 FROM password_reset_token t
                 JOIN utilisateur u ON u.id_user = t.id_user
                 WHERE t.token_hash = :token_hash'
            );
            $query->execute(['token_hash' => $tokenHash]);
            $user = $query->fetch();
            return $user ?: null;
        } catch (PDOException $e) {
            error_log('Reset token owner lookup failed (SQLSTATE ' . $e->getCode() . ').');
            return null;
        }
    }

    public function consumePasswordResetToken($tokenHash, $passwordHash)
    {
        $db = Model::getConnexion();
        try {
            $db->beginTransaction();
            $select = $db->prepare(
                'SELECT id_user FROM password_reset_token
                 WHERE token_hash = :token_hash AND used_at IS NULL
                   AND expires_at > CURRENT_TIMESTAMP FOR UPDATE'
            );
            $select->execute(['token_hash' => $tokenHash]);
            $id = $select->fetchColumn();
            if ($id === false) {
                $db->rollBack();
                return false;
            }

            $consume = $db->prepare(
                'UPDATE password_reset_token SET used_at = CURRENT_TIMESTAMP
                 WHERE token_hash = :token_hash AND used_at IS NULL'
            );
            $consume->execute(['token_hash' => $tokenHash]);
            if ($consume->rowCount() !== 1) {
                $db->rollBack();
                return false;
            }

            $update = $db->prepare(
                "UPDATE utilisateur SET mot_de_passe = :password_hash
                 WHERE id_user = :id AND statut = 'actif'"
            );
            $update->execute(['password_hash' => $passwordHash, 'id' => $id]);
            if ($update->rowCount() !== 1) {
                $db->rollBack();
                return false;
            }

            $revoke = $db->prepare(
                'UPDATE password_reset_token SET used_at = CURRENT_TIMESTAMP
                 WHERE id_user = :id AND used_at IS NULL'
            );
            $revoke->execute(['id' => $id]);
            $db->commit();
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Password reset completion failed (SQLSTATE ' . $e->getCode() . ').');
            return null;
        }
    }

    public function updatePasswordAndRevokeResetTokens($id, $passwordHash)
    {
        $db = Model::getConnexion();
        try {
            $db->beginTransaction();
            $update = $db->prepare(
                "UPDATE utilisateur SET mot_de_passe = :password_hash
                 WHERE id_user = :id AND statut = 'actif'"
            );
            $update->execute(['password_hash' => $passwordHash, 'id' => $id]);
            if ($update->rowCount() !== 1) {
                $db->rollBack();
                return false;
            }
            $revoke = $db->prepare(
                'UPDATE password_reset_token SET used_at = CURRENT_TIMESTAMP
                 WHERE id_user = :id AND used_at IS NULL'
            );
            $revoke->execute(['id' => $id]);
            $db->commit();
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Password change failed (SQLSTATE ' . $e->getCode() . ').');
            return false;
        }
    }

    // ---------- Read : les comptes en attente d'approbation ----------
    public function getUtilisateursEnAttente()
    {
        $sql = "SELECT * FROM utilisateur WHERE statut = 'en_attente' ORDER BY id_user";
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

    // ---------- Update (UPDATE) ----------
    public function updateUtilisateur($utilisateur, $id)
    {
        try {
            $db = Model::getConnexion();
            $query = $db->prepare('UPDATE utilisateur SET
                    nom = :nom, prenom = :prenom, email = :email,
                    telephone = :telephone, mot_de_passe = :mot_de_passe, role = :role
                    WHERE id_user = :id');
            $query->execute([
                'id'           => $id,
                'nom'          => $utilisateur->getNom(),
                'prenom'       => $utilisateur->getPrenom(),
                'email'        => $utilisateur->getEmail(),
                'telephone'    => $utilisateur->getTelephone(),
                'mot_de_passe' => $utilisateur->getMotDePasse(),
                'role'         => $utilisateur->getRole()
            ]);
            return $query->rowCount();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    // ---------- Update : informations personnelles (PR 4) ----------
    // N'ecrit que les colonnes autorisees : jamais role / statut / mot_de_passe.
    // $zoneService non null => on met aussi a jour zone_service et experience (plombiers).
    public function updateInfosPersonnelles($id, $nom, $prenom, $email, $telephone, $zoneService = null, $experience = null)
    {
        $sql = "UPDATE utilisateur SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone";
        $params = [
            'id'         => $id,
            'nom'        => $nom,
            'prenom'     => $prenom,
            'email'      => $email,
            'telephone'  => $telephone
        ];
        if ($zoneService !== null) {
            $sql .= ", zone_service = :zone_service, experience = :experience";
            $params['zone_service'] = $zoneService;
            $params['experience']   = $experience;
        }
        $sql .= " WHERE id_user = :id";
        try {
            $query = Model::getConnexion()->prepare($sql);
            $query->execute($params);
            return $query->rowCount();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    // ---------- Read : e-mail ou telephone deja pris par un AUTRE compte ----------
    public function emailOuTelephonePrisParAutre($email, $telephone, $id)
    {
        $sql = "SELECT COUNT(*) FROM utilisateur
                WHERE (email = :email OR telephone = :telephone) AND id_user <> :id";
        try {
            $query = Model::getConnexion()->prepare($sql);
            $query->execute([
                'email'     => $email,
                'telephone' => $telephone,
                'id'        => $id
            ]);
            return (int) $query->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return true;   // prudent : on bloque la mise a jour si on ne peut pas verifier
        }
    }

    // ---------- Update : approuver un compte (en_attente -> actif) ----------
    public function approuverUtilisateur($id)
    {
        $sql = "UPDATE utilisateur SET statut = 'actif' WHERE id_user = :id AND statut = 'en_attente'";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->rowCount();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    // ---------- Delete (DELETE) ----------
    public function deleteUtilisateur($id)
    {
        try {
            $db = Model::getConnexion();
            $query = $db->prepare('DELETE FROM utilisateur WHERE id_user = :id');
            $query->execute(['id' => $id]);
            return $query->rowCount();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    // ---------- Delete : refuser un compte (supprime la demande, seulement si en attente) ----------
    public function refuserUtilisateur($id)
    {
        $sql = "DELETE FROM utilisateur WHERE id_user = :id AND statut = 'en_attente'";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->rowCount();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    // ---------- Read : les utilisateurs d'un role (C = citoyen, P = plombier) ----------
    public function getUtilisateursByRole($role)
    {
        $sql = "SELECT * FROM utilisateur WHERE role = :role ORDER BY id_user";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['role' => $role]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    // ---------- Read : statistiques des utilisateurs (citoyens + plombiers) ----------
    public function getStatistiques()
    {
        $sql = "SELECT COUNT(*) AS total,
                       COUNT(CASE WHEN role = 'C' THEN 1 END) AS citoyens,
                       COUNT(CASE WHEN role = 'P' THEN 1 END) AS plombiers,
                       COUNT(CASE WHEN statut = 'actif' THEN 1 END) AS actifs,
                       COUNT(CASE WHEN statut IN ('bloque', 'desactive') THEN 1 END) AS inactifs,
                       COUNT(CASE WHEN statut = 'bloque' THEN 1 END) AS bloques,
                       COUNT(CASE WHEN statut = 'desactive' THEN 1 END) AS desactives
                FROM utilisateur
                WHERE role IN ('C', 'P')";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetch();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return ['total' => 0, 'citoyens' => 0, 'plombiers' => 0, 'actifs' => 0, 'inactifs' => 0, 'bloques' => 0, 'desactives' => 0];
        }
    }

    // ---------- Update : bloquer un compte (actif -> bloque, admin uniquement) ----------
    public function bloquerUtilisateur($id)
    {
        $sql = "UPDATE utilisateur SET statut = 'bloque' WHERE id_user = :id AND role IN ('C', 'P') AND statut = 'actif'";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->rowCount();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    // ---------- Update : debloquer un compte (bloque -> actif, admin uniquement) ----------
    public function debloquerUtilisateur($id)
    {
        $sql = "UPDATE utilisateur SET statut = 'actif' WHERE id_user = :id AND role IN ('C', 'P') AND statut = 'bloque'";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->rowCount();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    // ---------- Ancien nom conserve pendant la transition (PR 3 mettra a jour les vues) ----------
    // "bloque" = blocage admin ; la desactivation volontaire utilise desactiverMonCompte().
    public function desactiverUtilisateur($id)
    {
        return $this->bloquerUtilisateur($id);
    }

    // ---------- Update : desactivation volontaire (actif -> desactive) ----------
    // Utilisé uniquement par le profil de l'utilisateur : distinct d'un blocage admin.
    public function desactiverMonCompte($id)
    {
        $sql = "UPDATE utilisateur SET statut = 'desactive' WHERE id_user = :id AND role IN ('C', 'P') AND statut = 'actif'";
        $db = Model::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->rowCount();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }
}

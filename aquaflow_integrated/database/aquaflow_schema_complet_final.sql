-- ============================================================
-- AQUAFLOW - SCRIPT SQL COMPLET (INSTALLATION)
-- ============================================================
-- Base complete du projet AquaFlow.
-- Contient les tables principales, authentification, signalements,
-- interventions et rapports, zones, compteurs/releves, facturation et evenements.
-- Compatible MySQL/MariaDB courants : contraintes CHECK non utilisees.
--
-- Utilisation : importer ce fichier dans phpMyAdmin.
-- Le script cree la base aquaflow si elle n'existe pas.
-- CREATE TABLE IF NOT EXISTS preserve les tables et donnees existantes.
-- Aucune table n'est supprimee et aucune donnee utilisateur n'est effacee.
-- Les zones et types de signalement de demonstration sont ajoutes
-- uniquement s'ils n'existent pas deja.
-- Aucun compte utilisateur ni mot de passe n'est cree.
-- ============================================================

-- AquaFlow : base MySQL 8 pour phpMyAdmin.
-- Reconstituee depuis les modeles et controleurs du ZIP fourni.
-- Aucun compte utilisateur ni mot de passe n'est ajoute.
-- Ce script ne supprime pas de donnees et ne transforme pas une ancienne table.

CREATE DATABASE IF NOT EXISTS aquaflow
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aquaflow;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS utilisateur (
    id_user INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telephone VARCHAR(30) NOT NULL,
    mot_de_passe VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    role CHAR(1) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'C',
    zone_service VARCHAR(255) DEFAULT NULL,
    experience TINYINT UNSIGNED DEFAULT NULL,
    statut VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'actif',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_user),
    UNIQUE KEY uq_utilisateur_email (email),
    UNIQUE KEY uq_utilisateur_telephone (telephone),
    KEY idx_utilisateur_role_statut (role, statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS historique (
    id_historique INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_user INT UNSIGNED NOT NULL,
    action VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_historique),
    KEY idx_historique_user_date (id_user, date_action),
    KEY idx_historique_date (date_action),
    CONSTRAINT fk_historique_user FOREIGN KEY (id_user)
        REFERENCES utilisateur (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS aq_auth_securite (
    id_user INT UNSIGNED NOT NULL,
    secret VARCHAR(500) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
    dernier_pas BIGINT NOT NULL DEFAULT -1,
    version BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id_user),
    CONSTRAINT fk_aq_securite_user FOREIGN KEY (id_user)
        REFERENCES utilisateur (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS aq_auth_limite (
    cle CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    debut BIGINT UNSIGNED NOT NULL,
    essais INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (cle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS aq_auth_secours (
    id_user INT UNSIGNED NOT NULL,
    empreinte CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (id_user, empreinte),
    CONSTRAINT fk_aq_secours_user FOREIGN KEY (id_user)
        REFERENCES utilisateur (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS aq_auth_social (
    id_user INT UNSIGNED NOT NULL,
    fournisseur VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    identifiant VARCHAR(255) COLLATE utf8mb4_bin NOT NULL,
    PRIMARY KEY (fournisseur, identifiant),
    KEY idx_aq_social_user (id_user),
    CONSTRAINT fk_aq_social_user FOREIGN KEY (id_user)
        REFERENCES utilisateur (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_token (
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    id_user INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    PRIMARY KEY (token_hash),
    KEY idx_password_reset_user (id_user),
    KEY idx_password_reset_expires (expires_at),
    CONSTRAINT fk_password_reset_user FOREIGN KEY (id_user)
        REFERENCES utilisateur (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS type_signalement (
    id_type INT UNSIGNED NOT NULL AUTO_INCREMENT,
    libelle VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (id_type),
    UNIQUE KEY uq_type_signalement_libelle (libelle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS signalement (
    id_signalement INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_user INT UNSIGNED NOT NULL,
    id_type INT UNSIGNED NOT NULL,
    id_plombier INT UNSIGNED DEFAULT NULL,
    ville VARCHAR(100) NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    description VARCHAR(1000) NOT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    date_signalement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'a_traiter',
    acceptee TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id_signalement),
    KEY idx_signalement_user (id_user),
    KEY idx_signalement_type (id_type),
    KEY idx_signalement_plombier (id_plombier),
    KEY idx_signalement_statut (statut),
    CONSTRAINT fk_signalement_user FOREIGN KEY (id_user)
        REFERENCES utilisateur (id_user) ON DELETE CASCADE,
    CONSTRAINT fk_signalement_type FOREIGN KEY (id_type)
        REFERENCES type_signalement (id_type),
    CONSTRAINT fk_signalement_plombier FOREIGN KEY (id_plombier)
        REFERENCES utilisateur (id_user) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS signalement_historique (
    id_event INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_signalement INT UNSIGNED NOT NULL,
    id_user INT UNSIGNED NOT NULL,
    action VARCHAR(200) NOT NULL,
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_event),
    KEY idx_sigh_signalement (id_signalement),
    KEY idx_sigh_user (id_user),
    CONSTRAINT fk_sigh_signalement FOREIGN KEY (id_signalement)
        REFERENCES signalement (id_signalement) ON DELETE CASCADE,
    CONSTRAINT fk_sigh_user FOREIGN KEY (id_user)
        REFERENCES utilisateur (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Types fournis dans le projet ; aucune duplication si le script est relance.
INSERT INTO type_signalement (libelle, description)
SELECT 'Fuite d''eau', 'Fuite sur une conduite d''eau'
WHERE NOT EXISTS (SELECT 1 FROM type_signalement WHERE libelle = 'Fuite d''eau');

INSERT INTO type_signalement (libelle, description)
SELECT 'Canalisation cassée', 'Conduite endommagée ou éclatée'
WHERE NOT EXISTS (SELECT 1 FROM type_signalement WHERE libelle = 'Canalisation cassée');

INSERT INTO type_signalement (libelle, description)
SELECT 'Compteur défectueux', 'Compteur d''eau en panne ou faussé'
WHERE NOT EXISTS (SELECT 1 FROM type_signalement WHERE libelle = 'Compteur défectueux');

INSERT INTO type_signalement (libelle, description)
SELECT 'Manque d''eau', 'Coupure ou pression insuffisante'
WHERE NOT EXISTS (SELECT 1 FROM type_signalement WHERE libelle = 'Manque d''eau');


CREATE TABLE IF NOT EXISTS compteur (
    id_compteur INT UNSIGNED NOT NULL AUTO_INCREMENT,
    numero_serie VARCHAR(30) NOT NULL,
    adresse VARCHAR(200) NOT NULL,
    ville VARCHAR(60) NOT NULL,
    date_installation DATE NOT NULL,
    motif VARCHAR(250) NOT NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'ACTIF',
    id_user INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_compteur),
    UNIQUE KEY uq_compteur_numero_serie (numero_serie),
    KEY idx_compteur_user (id_user),
    KEY idx_compteur_ville_statut (ville, statut),
    CONSTRAINT fk_compteur_utilisateur FOREIGN KEY (id_user)
        REFERENCES utilisateur (id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS releve (
    id_releve INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_compteur INT UNSIGNED NOT NULL,
    date_releve DATE NOT NULL,
    valeur_index DECIMAL(12,2) NOT NULL,
    consommation DECIMAL(12,2) NOT NULL DEFAULT 0,
    observation VARCHAR(250) DEFAULT NULL,
    PRIMARY KEY (id_releve),
    UNIQUE KEY uq_releve_compteur_date (id_compteur, date_releve),
    KEY idx_releve_date (date_releve),
    CONSTRAINT fk_releve_compteur FOREIGN KEY (id_compteur)
        REFERENCES compteur (id_compteur) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Module Zones / Affectations
CREATE TABLE IF NOT EXISTS zone (
    id_zone        INT AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(80)  NOT NULL UNIQUE,
    code           VARCHAR(10)  NOT NULL UNIQUE,
    gouvernorat    VARCHAR(40)  NOT NULL,
    description    VARCHAR(500) NULL,
    capacite_max   TINYINT UNSIGNED NOT NULL DEFAULT 5,
    priorite       ENUM('basse','normale','haute') NOT NULL DEFAULT 'normale',
    statut         ENUM('active','inactive') NOT NULL DEFAULT 'active',
    date_creation  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO zone (nom, code, gouvernorat, description, capacite_max, priorite, statut) VALUES
('Tunis Centre', 'TUN-01', 'Tunis', 'Centre-ville, Médina et Lafayette', 4, 'haute', 'active'),
('La Marsa', 'MAR-01', 'Tunis', 'La Marsa, Gammarth, Sidi Bou Saïd', 3, 'normale', 'active'),
('Ariana Nord', 'ARI-01', 'Ariana', 'Raoued, Ennasr, Borj Louzir', 3, 'normale', 'active'),
('Ben Arous Sud', 'BEN-01', 'Ben Arous', 'Mégrine, Radès, Ezzahra', 4, 'haute', 'active'),
('Sousse Corniche', 'SOU-01', 'Sousse', 'Zone touristique de Sousse', 2, 'basse', 'inactive');

CREATE TABLE IF NOT EXISTS affectation_zone (
    id_affectation  INT AUTO_INCREMENT PRIMARY KEY,
    id_zone         INT NOT NULL,
    id_utilisateur  INT UNSIGNED NOT NULL,              -- le plombier (utilisateur de rôle plombier)
    date_debut      DATE NOT NULL,
    date_fin        DATE NULL,
    statut          ENUM('active','suspendue','terminee') NOT NULL DEFAULT 'active',
    commentaire     VARCHAR(255) NULL,
    date_creation   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_aff_zone FOREIGN KEY (id_zone) REFERENCES zone(id_zone)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_aff_user (id_utilisateur),
    CONSTRAINT fk_aff_user FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_user)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



-- AquaFlow : gestion des interventions et des rapports d'intervention.
-- A importer dans phpMyAdmin APRES database/aquaflow_mysql.sql (la base "aquaflow" doit deja exister :
-- les tables utilisateur et signalement sont utilisees par les cles etrangeres).
-- Ce script ne supprime rien et peut etre relance sans danger.

USE aquaflow;
SET NAMES utf8mb4;

-- Entite 1 : Intervention
CREATE TABLE IF NOT EXISTS intervention (
    id_intervention INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_signalement INT UNSIGNED DEFAULT NULL,
    id_plombier INT UNSIGNED DEFAULT NULL,
    titre VARCHAR(150) NOT NULL,
    description VARCHAR(1000) NOT NULL,
    date_intervention DATE NOT NULL,
    statut VARCHAR(20) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'planifiee',
    materiel_prevu VARCHAR(255) DEFAULT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_intervention),
    KEY idx_intervention_signalement (id_signalement),
    KEY idx_intervention_plombier (id_plombier),
    KEY idx_intervention_statut (statut),
    CONSTRAINT fk_intervention_signalement FOREIGN KEY (id_signalement)
        REFERENCES signalement (id_signalement) ON DELETE SET NULL,
    CONSTRAINT fk_intervention_plombier FOREIGN KEY (id_plombier)
        REFERENCES utilisateur (id_user) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Entite 2 : RapportIntervention (une intervention possede plusieurs rapports : relation 1-N)
CREATE TABLE IF NOT EXISTS rapport_intervention (
    id_rapport INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_intervention INT UNSIGNED NOT NULL,
    id_user INT UNSIGNED DEFAULT NULL,
    description_travaux VARCHAR(2000) NOT NULL,
    materiel_utilise VARCHAR(255) DEFAULT NULL,
    duree_minutes SMALLINT UNSIGNED NOT NULL,
    date_rapport DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_rapport),
    KEY idx_rapport_intervention (id_intervention),
    KEY idx_rapport_user (id_user),
    CONSTRAINT fk_rapport_intervention FOREIGN KEY (id_intervention)
        REFERENCES intervention (id_intervention) ON DELETE CASCADE,
    CONSTRAINT fk_rapport_user FOREIGN KEY (id_user)
        REFERENCES utilisateur (id_user) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Module Facturation : tables facture et ligne_facture (après la table utilisateur).

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS facture (
    id_facture INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_user INT UNSIGNED NOT NULL,
    reference VARCHAR(50) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    date_emission DATE DEFAULT NULL,
    date_echeance DATE NOT NULL,
    periode_debut DATE NOT NULL,
    periode_fin DATE NOT NULL,
    consommation_m3 DECIMAL(10,2) NOT NULL,
    montant_total DECIMAL(10,3) NOT NULL DEFAULT 0,
    montant_regle DECIMAL(10,3) NOT NULL DEFAULT 0,
    statut VARCHAR(20) COLLATE utf8mb4_bin NOT NULL DEFAULT 'Brouillon',
    PRIMARY KEY (id_facture),
    UNIQUE KEY uq_facture_reference (reference),
    KEY idx_facture_user (id_user),
    KEY idx_facture_echeance (date_echeance, statut),
    CONSTRAINT fk_facture_user FOREIGN KEY (id_user)
        REFERENCES utilisateur (id_user)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ligne_facture (
    id_ligne INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_facture INT UNSIGNED NOT NULL,
    designation VARCHAR(150) NOT NULL,
    categorie VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    quantite DECIMAL(10,2) NOT NULL,
    prix_unitaire DECIMAL(10,3) NOT NULL,
    montant_ligne DECIMAL(10,3) NOT NULL,
    PRIMARY KEY (id_ligne),
    KEY idx_ligne_facture (id_facture),
    CONSTRAINT fk_ligne_facture FOREIGN KEY (id_facture)
        REFERENCES facture (id_facture) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Compatibilite : ajoute materiel_prevu si la table intervention existait deja sans cette colonne.
SET @col_exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'intervention'
      AND COLUMN_NAME = 'materiel_prevu'
);
SET @sql := IF(@col_exists = 0,
    'ALTER TABLE intervention ADD COLUMN materiel_prevu VARCHAR(255) DEFAULT NULL AFTER statut',
    'SELECT "materiel_prevu existe deja" AS info');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- VERIFICATION : chaque table attendue doit apparaitre ci-dessous.
SELECT table_name
FROM information_schema.tables
WHERE table_schema = 'aquaflow'
  AND table_name IN (
    'utilisateur','historique','aq_auth_securite','aq_auth_limite',
    'aq_auth_secours','aq_auth_social','password_reset_token',
    'type_signalement','signalement','signalement_historique',
    'compteur','releve','zone','affectation_zone',
    'intervention','rapport_intervention','facture','ligne_facture'
  )
ORDER BY table_name;


-- Module Événements et Ressources
CREATE TABLE IF NOT EXISTS evenement (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  lieu VARCHAR(120) NOT NULL,
  categorie VARCHAR(30) NOT NULL DEFAULT 'Sensibilisation',
  date_debut DATETIME NOT NULL,
  date_fin DATETIME NOT NULL,
  capacite_max INT NOT NULL,
  statut ENUM('en_attente','planifie','en_cours','termine','annule','rejete') NOT NULL DEFAULT 'planifie',
  createur_id INT UNSIGNED NULL,
  FOREIGN KEY (createur_id) REFERENCES utilisateur(id_user) ON DELETE SET NULL,
  CHECK (capacite_max > 0),
  CHECK (date_fin > date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ressource_evenement (
  id INT AUTO_INCREMENT PRIMARY KEY,
  evenement_id INT NOT NULL,
  nom VARCHAR(100) NOT NULL,
  type ENUM('materiel','salle','personnel','vehicule','communication') NOT NULL,
  quantite INT NOT NULL,
  cout_unitaire DECIMAL(10,2) NOT NULL DEFAULT 0,
  statut ENUM('reserve','confirme') NOT NULL DEFAULT 'reserve',
  UNIQUE KEY uq_event_nom (evenement_id, nom),
  FOREIGN KEY (evenement_id) REFERENCES evenement(id) ON DELETE CASCADE,
  CHECK (quantite > 0),
  CHECK (cout_unitaire >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS participation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  evenement_id INT NOT NULL,
  utilisateur_id INT UNSIGNED NOT NULL,
  nb_personnes INT NOT NULL DEFAULT 1,
  date_inscription TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_event (utilisateur_id, evenement_id),
  FOREIGN KEY (evenement_id) REFERENCES evenement(id) ON DELETE CASCADE,
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id_user) ON DELETE CASCADE,
  CHECK (nb_personnes BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

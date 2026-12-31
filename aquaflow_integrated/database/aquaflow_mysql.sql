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
    KEY idx_utilisateur_role_statut (role, statut),
    CONSTRAINT ck_utilisateur_role CHECK (role IN ('A', 'C', 'P')),
    CONSTRAINT ck_utilisateur_statut CHECK (statut IN ('actif', 'en_attente', 'bloque', 'desactive')),
    CONSTRAINT ck_utilisateur_experience CHECK (experience IS NULL OR experience BETWEEN 0 AND 70)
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
        REFERENCES utilisateur (id_user) ON DELETE CASCADE,
    CONSTRAINT chk_password_reset_hash CHECK (CHAR_LENGTH(token_hash) = 64)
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
    CONSTRAINT ck_signalement_statut CHECK (statut IN ('a_traiter', 'attribue', 'en_cours', 'resolu')),
    CONSTRAINT ck_signalement_acceptee CHECK (acceptee IN (0, 1)),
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


-- Tables du module Compteurs et Relevés (MySQL 8).


-- Module Compteurs et Relevés intégré.


-- Module Compteurs et Relevés intégré.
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
    CONSTRAINT ck_compteur_statut CHECK (statut IN ('ACTIF','EN_PANNE','REMPLACE')),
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
    CONSTRAINT ck_releve_index CHECK (valeur_index >= 0),
    CONSTRAINT ck_releve_consommation CHECK (consommation >= 0),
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


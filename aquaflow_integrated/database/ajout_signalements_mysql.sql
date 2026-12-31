-- AquaFlow MySQL : ajout des deux tables metier de signalement.
-- Dans phpMyAdmin, selectionner la base AquaFlow existante puis ouvrir SQL.
-- Compatible avec le schema du ZIP AquaFlow_MySQL fourni.
-- Prerequis : utilisateur.id_user INT UNSIGNED, moteur InnoDB.
-- signalement_historique existe deja dans la base complete AquaFlow (10 tables).
-- Ce script ne recree pas les comptes, ne modifie pas les autres tables
-- et ne remplace aucune donnee existante.
-- IF NOT EXISTS ne corrige pas une table differente qui porterait le meme nom.
-- Les statuts stockes restent a_traiter / attribue / en_cours / resolu.
-- L'interface affiche A traiter / Attribue / En cours / Resolu avec accents.

SET NAMES utf8mb4;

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

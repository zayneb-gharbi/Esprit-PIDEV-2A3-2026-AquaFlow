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

-- Ajoute le champ si la table intervention existait deja depuis une version precedente.
SET @has_materiel_prevu = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'intervention' AND COLUMN_NAME = 'materiel_prevu'
);
SET @sql_materiel_prevu = IF(@has_materiel_prevu = 0,
    'ALTER TABLE intervention ADD COLUMN materiel_prevu VARCHAR(255) DEFAULT NULL AFTER statut',
    'SELECT 1');
PREPARE stmt_materiel_prevu FROM @sql_materiel_prevu;
EXECUTE stmt_materiel_prevu;
DEALLOCATE PREPARE stmt_materiel_prevu;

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

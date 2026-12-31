-- Importer après la base principale.
USE aquaflow;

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


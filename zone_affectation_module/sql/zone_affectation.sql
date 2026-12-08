-- Tâche 3 : Gestion des zones et des affectations des plombiers
-- Base MySQL (WAMP). Importer dans phpMyAdmin APRÈS avoir sélectionné votre base.
-- La table des utilisateurs existe déjà : on ne la recrée pas.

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
    id_utilisateur  INT NOT NULL,              -- le plombier (utilisateur de rôle plombier)
    date_debut      DATE NOT NULL,
    date_fin        DATE NULL,
    statut          ENUM('active','suspendue','terminee') NOT NULL DEFAULT 'active',
    commentaire     VARCHAR(255) NULL,
    date_creation   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_aff_zone FOREIGN KEY (id_zone) REFERENCES zone(id_zone)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_aff_user (id_utilisateur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Clé étrangère vers votre table utilisateur (décommenter et adapter nom/colonne/type) :
-- ALTER TABLE affectation_zone
--   ADD CONSTRAINT fk_aff_user FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
--   ON DELETE CASCADE ON UPDATE CASCADE;

-- Données de test (zones)
INSERT IGNORE INTO zone (nom, code, gouvernorat, description, capacite_max, priorite, statut) VALUES
('Tunis Centre',     'TUN-01', 'Tunis',     'Centre-ville, Médina et Lafayette', 4, 'haute',   'active'),
('La Marsa',         'MAR-01', 'Tunis',     'La Marsa, Gammarth, Sidi Bou Saïd', 3, 'normale', 'active'),
('Ariana Nord',      'ARI-01', 'Ariana',    'Raoued, Ennasr, Borj Louzir',       3, 'normale', 'active'),
('Ben Arous Sud',    'BEN-01', 'Ben Arous', 'Mégrine, Radès, Ezzahra',           4, 'haute',   'active'),
('Sousse Corniche',  'SOU-01', 'Sousse',    'Zone touristique de Sousse',        2, 'basse',   'inactive');

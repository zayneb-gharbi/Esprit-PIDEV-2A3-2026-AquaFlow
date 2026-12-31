-- Module Événements & Ressources : à importer dans la base commune « aquaflow ».
-- N'efface rien : crée seulement les 3 tables du module si elles n'existent pas.
-- La table `utilisateur` doit déjà exister (database/aquaflow_mysql.sql).
USE aquaflow;
SET NAMES utf8mb4;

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

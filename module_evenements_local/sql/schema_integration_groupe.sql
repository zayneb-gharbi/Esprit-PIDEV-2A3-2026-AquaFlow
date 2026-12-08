-- ============================================================================================
-- VARIANTE INTÉGRATION (à utiliser plus tard) : module Événements & Ressources dans la base commune du groupe « aquaflow »
-- (nécessite de mettre dbname=aquaflow dans config/database.php)
-- ATTENTION : ce script SUPPRIME puis recrée UNIQUEMENT les 3 tables de ce module
-- (participation, ressource_evenement, evenement) et remet leurs données de démonstration.
-- La table `utilisateur` (module du groupe) n'est JAMAIS supprimée ni modifiée :
--   * si elle existe déjà, elle est conservée telle quelle ;
--   * sinon elle est créée avec la même définition que le script du groupe (aquaflow_mysql.sql).
-- Les comptes de démonstration sont ajoutés avec INSERT IGNORE (un e-mail / téléphone déjà présent n'est pas dupliqué).
-- ============================================================================================
CREATE DATABASE IF NOT EXISTS aquaflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aquaflow;
SET NAMES utf8mb4;

-- Table du groupe (définition identique à aquaflow_mysql.sql ; sans effet si elle existe déjà)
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

-- Tables de CE module
-- Vérification des clés étrangères désactivée UNIQUEMENT pour ces 3 DROP : si une ancienne table (reste d'une version précédente)
-- pointe encore vers `evenement`, MySQL refusait la suppression (erreur #1451). Elle est réactivée juste après.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS participation;
DROP TABLE IF EXISTS ressource_evenement;
DROP TABLE IF EXISTS evenement;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE evenement (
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
  CONSTRAINT fk_ev_createur FOREIGN KEY (createur_id) REFERENCES utilisateur(id_user) ON DELETE SET NULL,
  CHECK (capacite_max > 0),
  CHECK (date_fin > date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ressource_evenement (
  id INT AUTO_INCREMENT PRIMARY KEY,
  evenement_id INT NOT NULL,
  nom VARCHAR(100) NOT NULL,
  type ENUM('materiel','salle','personnel','vehicule','communication') NOT NULL,
  quantite INT NOT NULL,
  cout_unitaire DECIMAL(10,2) NOT NULL DEFAULT 0,
  statut ENUM('reserve','confirme') NOT NULL DEFAULT 'reserve',
  UNIQUE KEY uq_event_nom (evenement_id, nom),
  CONSTRAINT fk_res_event FOREIGN KEY (evenement_id) REFERENCES evenement(id) ON DELETE CASCADE,
  CHECK (quantite > 0),
  CHECK (cout_unitaire >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE participation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  evenement_id INT NOT NULL,
  utilisateur_id INT UNSIGNED NOT NULL,
  nb_personnes INT NOT NULL DEFAULT 1,
  date_inscription TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_event (utilisateur_id, evenement_id),
  CONSTRAINT fk_part_event FOREIGN KEY (evenement_id) REFERENCES evenement(id) ON DELETE CASCADE,
  CONSTRAINT fk_part_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id_user) ON DELETE CASCADE,
  CHECK (nb_personnes BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comptes de démonstration (rôles du groupe : A = administrateur, P = plombier, C = citoyen)
-- admin@aquaflow.tn / Admin123!  ·  plombier@aquaflow.tn / Plombier123!  ·  citoyen@aquaflow.tn / Citoyen123!
INSERT IGNORE INTO utilisateur (nom,prenom,email,telephone,mot_de_passe,role,statut,zone_service,experience) VALUES
('AquaFlow','Admin','admin@aquaflow.tn','71000000','$6$aqua21938889$a3AH8N2xUsmad1HbiEy6o9BgNNe4C42.heXtJ0UYFmwyebz/y7tcnAqJWEnHklaI2aVbajMoCQn89KyEASH060','A','actif',NULL,NULL),
('Ben Youssef','Slim','plombier@aquaflow.tn','98111222','$6$aqua77831728$ZRdgmd549dafeaxnvAykiKZol27bg5x5eYzX5caPJDeff92llnEOveAFm7M2kaNnR2QkM3RLL4zOAq/fVRnmZ.','P','actif','Grand Tunis',5),
('Amri','Salma','citoyen@aquaflow.tn','24111222','$6$aqua43738200$oIZh6yNC1CeUr6ENpj9e54KutJf1SLY9gQOrIwNaq0SfFGeXtojNxX2Y23o5Dw8v114vUDoXs0WZ1aH1JncZZ/','C','actif',NULL,NULL),
('Ben Salah','Amine','amine@aquaflow.tn','22123456','$6$aqua43738200$oIZh6yNC1CeUr6ENpj9e54KutJf1SLY9gQOrIwNaq0SfFGeXtojNxX2Y23o5Dw8v114vUDoXs0WZ1aH1JncZZ/','C','actif',NULL,NULL),
('Trabelsi','Sarra','sarra@aquaflow.tn','55987654','$6$aqua43738200$oIZh6yNC1CeUr6ENpj9e54KutJf1SLY9gQOrIwNaq0SfFGeXtojNxX2Y23o5Dw8v114vUDoXs0WZ1aH1JncZZ/','C','actif',NULL,NULL);

-- Événements de démonstration : dates RELATIVES à la date d'import (ils restent « À venir » / « Terminé » comme prévu)
INSERT INTO evenement (titre,description,lieu,categorie,date_debut,date_fin,capacite_max,statut,createur_id) VALUES
('Journée de sensibilisation à l''eau','Une journée pour apprendre les gestes simples qui préservent l''eau. Ateliers, démonstrations et échanges avec les experts de la SONEDE pour adopter des habitudes durables au quotidien.','Tunis - Parc du Belvédère','Sensibilisation',CURDATE() + INTERVAL 30 DAY + INTERVAL 9 HOUR,CURDATE() + INTERVAL 30 DAY + INTERVAL 16 HOUR,120,'planifie',(SELECT id_user FROM utilisateur WHERE email='admin@aquaflow.tn')),
('Curage des canalisations - Quartier Nord','Opération de maintenance du réseau d''assainissement du quartier Nord, menée par les équipes techniques. Les habitants sont invités à suivre le déroulement des travaux.','La Marsa','Maintenance',CURDATE() + INTERVAL 40 DAY + INTERVAL 8 HOUR,CURDATE() + INTERVAL 40 DAY + INTERVAL 18 HOUR,30,'planifie',(SELECT id_user FROM utilisateur WHERE email='plombier@aquaflow.tn')),
('Conférence Ville & Eau','Conférence annuelle sur la gestion durable de l''eau en milieu urbain, avec des interventions d''ingénieurs et de chercheurs.','Ariana - Technopole','Conférence',CURDATE() - INTERVAL 20 DAY + INTERVAL 10 HOUR,CURDATE() - INTERVAL 20 DAY + INTERVAL 17 HOUR,200,'termine',(SELECT id_user FROM utilisateur WHERE email='admin@aquaflow.tn')),
('Atelier économie d''eau','Atelier pratique pour réduire sa consommation d''eau à la maison : lecture du compteur, détection des fuites, gestes quotidiens.','Ariana - Complexe Compyen','Atelier',NOW() - INTERVAL 1 HOUR,NOW() + INTERVAL 3 HOUR,40,'planifie',(SELECT id_user FROM utilisateur WHERE email='admin@aquaflow.tn')),
('Nettoyage des plages','Opération citoyenne de nettoyage du littoral, organisée avec les associations locales.','Nabeul - Plage centrale','Nettoyage',CURDATE() + INTERVAL 60 DAY + INTERVAL 8 HOUR,CURDATE() + INTERVAL 60 DAY + INTERVAL 12 HOUR,80,'annule',(SELECT id_user FROM utilisateur WHERE email='admin@aquaflow.tn')),
('Réparation du réseau - Zone Sud','Intervention sur une conduite principale de la zone Sud. Événement proposé par un plombier, en attente de validation par l''administration.','Ben Arous','Maintenance',CURDATE() + INTERVAL 50 DAY + INTERVAL 8 HOUR,CURDATE() + INTERVAL 50 DAY + INTERVAL 17 HOUR,20,'en_attente',(SELECT id_user FROM utilisateur WHERE email='plombier@aquaflow.tn'));

-- Les événements viennent d'être recréés : leurs identifiants sont 1 à 6
INSERT INTO ressource_evenement (evenement_id,nom,type,quantite,cout_unitaire,statut) VALUES
(1,'Chaises','materiel',30,2.00,'confirme'),
(1,'Tables','materiel',5,15.00,'confirme'),
(1,'Projecteur','materiel',1,50.00,'confirme'),
(1,'Affiches','communication',10,3.00,'confirme'),
(1,'Animateurs','personnel',6,80.00,'reserve'),
(2,'Camion hydrocureur','vehicule',2,400.00,'confirme'),
(2,'Techniciens','personnel',10,90.00,'reserve'),
(3,'Salle de conférence','salle',1,1200.00,'confirme'),
(4,'Kit pédagogique','materiel',20,5.00,'confirme'),
(4,'Animateur','personnel',2,60.00,'confirme'),
(6,'Camion benne','vehicule',1,350.00,'reserve'),
(6,'Techniciens','personnel',6,90.00,'reserve');

INSERT INTO participation (evenement_id,utilisateur_id,nb_personnes) VALUES
(1,(SELECT id_user FROM utilisateur WHERE email='citoyen@aquaflow.tn'),2),
(1,(SELECT id_user FROM utilisateur WHERE email='amine@aquaflow.tn'),1),
(2,(SELECT id_user FROM utilisateur WHERE email='citoyen@aquaflow.tn'),1),
(3,(SELECT id_user FROM utilisateur WHERE email='citoyen@aquaflow.tn'),1),
(4,(SELECT id_user FROM utilisateur WHERE email='sarra@aquaflow.tn'),3);

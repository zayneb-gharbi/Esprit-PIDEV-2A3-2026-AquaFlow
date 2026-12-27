-- AquaFlow V8 : ajout des deux tables de facturation a la meme base MySQL.
-- Dans phpMyAdmin, selectionner la base du site, puis coller ce script dans SQL.
-- Conserver la base selectionnee et le compte SQL deja utilises par V8.
-- Aucun CREATE DATABASE, USE, CREATE USER ou GRANT : aucun changement de base ou de compte.
-- Prerequis V8 : utilisateur.id_user INT UNSIGNED, moteur InnoDB.
-- Les tables existantes, dont compteur et releve, restent inchangees.
-- MySQL 8.0.16+ ou MariaDB 10.4+ pour appliquer aussi les contraintes CHECK.
-- Aucun compte ni facture de demonstration n'est ajoute. Aucune donnee n'est effacee.
-- IF NOT EXISTS ne transforme pas une table existante d'une autre structure.
-- Les anciennes donnees Oracle ne sont pas transferees automatiquement.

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
        REFERENCES utilisateur (id_user),
    CONSTRAINT ck_facture_consommation CHECK (consommation_m3 >= 0),
    CONSTRAINT ck_facture_total CHECK (montant_total >= 0),
    CONSTRAINT ck_facture_statut CHECK (
        statut IN ('Brouillon', 'Non payée', 'Payée', 'Partiellement payée', 'En retard', 'Annulée')
    ),
    CONSTRAINT ck_facture_dates CHECK (
        periode_fin >= periode_debut AND date_echeance >= periode_fin
    ),
    CONSTRAINT ck_facture_regle CHECK (
        montant_regle >= 0 AND montant_regle <= montant_total
    ),
    CONSTRAINT ck_facture_emission CHECK (
        (statut = 'Brouillon' AND date_emission IS NULL)
        OR (statut <> 'Brouillon' AND date_emission IS NOT NULL)
    )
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
        REFERENCES facture (id_facture) ON DELETE CASCADE,
    CONSTRAINT ck_ligne_categorie CHECK (
        categorie IN ('consommation', 'redevance', 'taxe', 'autre')
    ),
    CONSTRAINT ck_ligne_quantite CHECK (quantite > 0),
    CONSTRAINT ck_ligne_prix CHECK (prix_unitaire >= 0),
    CONSTRAINT ck_ligne_total CHECK (montant_ligne >= 0),
    CONSTRAINT ck_ligne_montant CHECK (
        montant_ligne = ROUND(quantite * prix_unitaire, 3)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

# Facturation ajoutée à AquaFlow V8

Ce module s’ajoute à l’application V8 avec ses comptes, ses rôles, ses sessions et sa connexion **MySQL/PDO existants**. Il ne demande ni nouvelle base, ni nouvel utilisateur SQL, ni installation Oracle. L’application reste accessible par `index.php` et conserve les chemins `app/Views/frontend`, `app/Views/backend` et `app/Views/assets` de V8.

Conserver **le nom et l’adresse du dossier V8 déjà utilisé sur votre PC**, notamment pour ne pas changer les retours Google/Facebook. `aquaflow_finalV8` est le nom du dossier dans l’archive, pas une obligation de renommer votre installation. Avec ce nom, l’adresse de facturation est http://localhost/aquaflow_finalV8/index.php?page=factures ; avec votre dossier habituel, ajouter simplement `index.php?page=factures` à son adresse.

## Mise à jour de la base actuelle

1. Sauvegarder le site V8 et exporter sa base depuis phpMyAdmin.
2. Conserver le dossier **`config` de votre V8 fonctionnelle**, notamment `config/config.php`, `config/auth.local.php` et sa clé de chiffrement 2FA, puis `config/mail.local.php`. L’archive distribuée exclut les fichiers privés `*.local.php` : les reprendre depuis votre installation, sans les remplacer par les exemples. Si un `db.local.php` existe sur votre PC, le conserver aussi ; le module n’ajoute aucun nouveau mécanisme de chargement de ce fichier. La V8 fournie lit ses paramètres via `config/config.php`.
3. Dans phpMyAdmin, sélectionner **la base déjà utilisée par V8**. Importer uniquement **`database/ajout_facturation_mysql.sql`**. Il ajoute les tables `facture` et `ligne_facture` ; il ne recrée pas les comptes et n’efface pas les autres modules.
4. **Ne pas importer le schéma complet `aquaflow_mysql.sql` sur cette base existante.** Ne pas créer de deuxième base ou de deuxième compte SQL pour la facturation.

La migration suppose la structure MySQL de V8, notamment `utilisateur.id_user` de type `INT UNSIGNED` et des tables InnoDB. Si les deux tables de facturation existent déjà avec cette structure, ne pas les supprimer. Le script ne convertit pas une autre ancienne structure et ne migre pas Oracle.

Si vous utilisez l’archive de correctif pour une V8 existante, copier ses fichiers à la racine de ce site après sauvegarde. Ce correctif ne contient pas de configuration privée à remplacer. Ne pas le traiter comme une application indépendante.

## Fonctions selon le rôle

| Compte V8 | Fonctions |
|---|---|
| **A — Administrateur** | Toutes les factures ; création et modification des brouillons ; CRUD des lignes ; émission ; recherche par référence, identifiant ou citoyen ; filtres par statut et dates ; statistiques ; suivi des montants reçus ; annulation autorisée ; téléchargement PDF. |
| **C — Citoyen** | Ses propres factures émises, leur détail, consommation et échéance ; recherche et historique ; statut ; notifications affichées dans le site ; téléchargement ou impression. Aucune création, modification ou suppression. |
| **P — Plombier** | Aucun accès à la facturation, y compris en appelant directement une URL. |

Le brouillon permet de préparer les données sans les publier au citoyen. Le total est recalculé après chaque ajout, modification ou suppression d’une ligne. L’émission fixe la date d’émission et verrouille le détail. Une facture émise sans règlement peut être annulée puis remplacée par une facture corrigée ; l’ancienne reste dans l’historique.

Les statuts affichés sont **Brouillon**, **Non payée**, **Partiellement payée**, **Payée**, **En retard** et **Annulée**. Une échéance dépassée produit le statut affiché « En retard » lorsque la facture n’est ni entièrement payée ni annulée.

## Paiements, tarifs et notifications

- Le « montant réglé cumulé » est le **total déjà reçu hors application**, saisi par l’administrateur. Ce formulaire n’effectue aucun paiement et n’ajoute pas automatiquement la valeur à un règlement précédent.
- Les tarifs et taxes sont renseignés par l’administrateur. L’exemple de **42.500 DT** est pédagogique ; aucun tarif officiel SONEDE n’est supposé.
- La consommation facturée est saisie dans la facture. Elle n’est pas prélevée automatiquement dans le module Compteurs/Relevés de V8.
- Les notifications sont affichées dans l’espace citoyen : factures émises depuis sept jours, échéances dans les sept prochains jours et retards. Aucun email, SMS ou notification mobile de facturation n’est envoyé automatiquement.
- Une facture déjà réglée demande un traitement comptable hors de ce module avant une éventuelle correction. Il n’y a ni passerelle bancaire, ni prélèvement, ni gestion des remboursements.
- Le PDF est généré sans nouvelle bibliothèque. Il fournit les lignes et les totaux avec pagination ; les caractères hors encodage occidental, notamment l’arabe, ne sont pas garantis.

## Architecture et données

Les deux entités sont `Facture` et `LigneFacture` dans `app/Models` : attributs privés, constructeur et accesseurs/mutateurs. Une facture appartient à un citoyen existant via `id_user` ; une ligne appartient à une facture via `id_facture`. Il n’y a pas de deuxième table Citoyen.

`FacturationController` traite les pages et les actions HTTP. `FactureC` porte les validations, les calculs, les statuts, les requêtes PDO préparées et les transactions ; `FacturePdf` produit le PDF. Les vues ne font pas de requêtes SQL. Les droits et la propriété des factures sont contrôlés côté serveur ; les écritures passent par POST avec un jeton CSRF. La liste utilise `INNER JOIN` avec `utilisateur` et `LEFT JOIN` pour le nombre de lignes.

Les vues réutilisent les présentations frontend/backend existantes. L’ajout ne nécessite aucun nouveau framework ni nouvelle dépendance Composer. La facturation ne reconfigure pas Google, Facebook, les emails ou la 2FA. Leur réussite réelle dépend des configurations et comptes locaux ; aucun essai externe réussi n’est affirmé ici. Aucun changement GitHub n’est nécessaire pour tester cette copie.

Le parcours de vérification est dans [TESTER_FACTURATION.md](TESTER_FACTURATION.md). Ce document décrit les fonctions et leur installation ; il ne remplace pas le rapport des tests effectivement exécutés.

# AquaFlow

Application web de gestion de l’eau réalisée dans le cadre du projet PIDEV 2A (Esprit, 2026/2027).
PHP, architecture MVC, MySQL avec PDO.

## Modules

| Module | Contenu |
|---|---|
| Comptes | Inscription, connexion, profil, approbation des plombiers, 2FA, réinitialisation du mot de passe, connexion Google/Facebook, historique |
| Signalements | Déclaration d’un problème, photos, types, affectation à un plombier, suivi, statistiques |
| Interventions | Tâches des plombiers et rapports d’intervention |
| Zones | Zones d’intervention et affectation des plombiers |
| Compteurs et relevés | Gestion des compteurs, saisie des relevés, statistiques de consommation, export Excel |
| Facturation | Factures et lignes, émission, règlements, notifications, PDF |
| Événements et ressources | Événements, ressources, inscriptions, billet, calendrier, propositions des plombiers, approbation, export Excel |

## Rôles

| Rôle | Code | Principales actions |
|---|---|---|
| Administrateur | `A` | Gère les comptes et tous les modules |
| Citoyen | `C` | Signale un problème, suit ses compteurs et factures, participe aux événements |
| Plombier | `P` | Traite ses interventions, participe aux événements et en propose |

## Installation (XAMPP)

1. Copier le dossier `aquaflow_integrated` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL**.
3. Dans `http://localhost/phpmyadmin`, importer `database/aquaflow_schema_complet_final.sql` (crée la base `aquaflow` et toutes les tables, sans rien effacer).
4. Vérifier la connexion dans `config/config.php` (par défaut : `127.0.0.1`, port `3306`, utilisateur `root`, mot de passe vide).
5. Ouvrir `http://localhost/aquaflow_integrated/index.php?page=signin`.

Pour une base qui existe déjà, importer seulement le script `database/ajout_*.sql` du module manquant.

### Premier administrateur

Aucun compte n’est fourni. S’inscrire depuis le site, puis exécuter dans phpMyAdmin :

```sql
UPDATE utilisateur SET role = 'A', statut = 'actif' WHERE email = 'votre-adresse';
```

## Structure MVC

```text
index.php          routeur : ?page=...
app/Controllers/   traitement des requêtes
app/Models/        entités (getters/setters) et accès aux données avec PDO
app/Views/         frontend/ (citoyen, plombier), backend/ (admin), assets/ (CSS, JS, images)
helpers/           fonctions communes
config/            configuration
database/          scripts SQL
storage/           fichiers privés (photos, journaux)
vendor/            PHPMailer
```

## Configuration externe (facultative)

`config/mail.local.php` (e-mails) et `config/auth.local.php` (Google, Facebook, 2FA) se créent à partir des fichiers `*.example.php`. Ne jamais les publier sur GitHub.

## Prérequis

PHP 8.2 ou plus récent avec `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` et `zlib`, MySQL ou MariaDB. Une connexion Internet est nécessaire pour les bibliothèques chargées depuis un CDN (graphiques, alertes, éditeur).

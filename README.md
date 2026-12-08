
# AquaFlow

**Plateforme intelligente de gestion des ressources en eau en Tunisie**

Projet académique réalisé à **ESPRIT School of Engineering**, durant l'année universitaire 2026–2027.

**Classe :** 2A3

---

## Table des matières

- [Présentation](#présentation)
- [Modules du projet](#modules-du-projet)
- [Technologies](#technologies)
- [Architecture](#architecture)
- [Installation](#installation)
- [Utilisation](#utilisation)
- [Équipe](#équipe)
- [Licence](#licence)

## Présentation

AquaFlow est une plateforme web visant à améliorer la gestion et la préservation des ressources en eau en Tunisie.

Face au stress hydrique, aux fuites et aux coupures d'eau, la plateforme centralise les opérations liées au réseau de distribution et facilite la coordination entre citoyens et intervenants.

Elle propose notamment la gestion des signalements, des utilisateurs, des compteurs et des relevés de consommation, avec des outils de suivi et de statistiques.

## Modules du projet

Le projet est organisé en six modules fonctionnels ainsi qu'un module partagé de gestion des utilisateurs.

| Module | Responsable | Fonctionnalités principales |
|---|---|---|
| Gestion des signalements | Omar | Déclaration, localisation, ajout de photos et suivi des problèmes liés au réseau d'eau. |
| Gestion des interventions et des réparations | Mariem | Planification des interventions et suivi des réparations et rapports. |
| Gestion des zones et des affectations des plombiers | Yassmine | Organisation des zones et affectation des plombiers. |
| Gestion des compteurs et des relevés | Zayneb | Gestion des compteurs, saisie des index et suivi de l'historique de consommation. |
| Gestion des événements et des ressources | Israa | Organisation des événements et gestion des ressources nécessaires. |
| Gestion de la facturation | Amir | Gestion des factures et de leurs lignes de facturation. |
| Gestion des utilisateurs | Tous les membres | Inscription, authentification, gestion des profils, des rôles et des autorisations. |

**Remarque :** Le plombier est un utilisateur possédant le rôle correspondant. Il ne constitue donc pas une entité indépendante.

## Technologies

- **Frontend :** HTML5, CSS3, JavaScript
- **Backend :** PHP
- **Base de données :** MySQL 8
- **Accès à la base de données :** PDO
- **Serveur local :** WAMP (Apache et MySQL)
- **Outils :** phpMyAdmin, Visual Studio Code, Git et GitHub

## Architecture

Le projet adopte l'architecture **MVC (Model–View–Controller)** :

- **Model :** Gestion des données et accès à la base de données avec PDO.
- **View :** Interfaces utilisateur Front Office et Back Office.
- **Controller :** Traitement des requêtes, application des règles de gestion et coordination entre les modèles et les vues.

Le fichier `index.php` constitue le point d'entrée de l'application et dirige les requêtes vers les contrôleurs selon la page demandée.

## Installation

### Prérequis

- PHP 8.2 ou supérieur
- MySQL 8
- WAMP (ou un environnement équivalent avec Apache et MySQL)
- Git
- Visual Studio Code (recommandé)

### Étapes

1. Cloner le repository :

   ```bash
   git clone https://github.com/zayneb-gharbi/Esprit-PIDEV-2A3-2026-AquaFlow.git
   cd Esprit-PIDEV-2A3-2026-AquaFlow
   ```

2. Placer le projet dans le répertoire `www` de WAMP.
3. Démarrer Apache et MySQL.
4. Ouvrir phpMyAdmin et importer le script `database/aquaflow_mysql.sql`.
5. Si nécessaire, exécuter les scripts complémentaires présents dans le dossier `database/` pour ajouter les tables des modules concernés.
6. Vérifier les paramètres de connexion à la base de données dans `config/config.php`.
7. Accéder à l'application depuis un navigateur :

   ```text
   http://localhost/Esprit-PIDEV-2A3-2026-AquaFlow/
   ```

**Remarque :** Si la base de données contient déjà des données, effectuer une sauvegarde avant toute modification et ne pas réimporter le schéma complet.

## Utilisation

- Créer un compte ou se connecter avec un compte existant.
- Accéder au tableau de bord correspondant à son rôle.
- Utiliser les menus pour gérer les fonctionnalités autorisées.
- Les citoyens peuvent consulter leurs propres compteurs et relevés.
- Les administrateurs disposent d'un accès global aux données et aux fonctions d'administration.

L'application comprend également des fonctions de recherche, de filtrage, de pagination, de statistiques et d'exportation XLSX pour les modules concernés.

## Équipe

Projet réalisé par une équipe de sept membres dans le cadre du module Projet Web à ESPRIT School of Engineering.

| Membre | Responsabilité |
|---|---|
| Omar | Signalements |
| Mariem | Interventions et réparations |
| Yassmine | Zones et affectations |
| Zayneb | Compteurs et relevés |
| Israa | Événements et ressources |
| Amir | Facturation |
| Tous | Gestion des utilisateurs |

## Licence

Projet académique réalisé à des fins pédagogiques. Aucune licence open source spécifique n'a encore été définie.

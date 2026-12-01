# AquaFlow

**Plateforme intelligente de gestion des ressources en eau en Tunisie**

Projet académique réalisé à **Esprit School of Engineering**, durant l'année universitaire 2026–2027.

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

## Modules du projet

Le projet est organisé en six modules fonctionnels ainsi qu'un module partagé de gestion des utilisateurs.

| Module | Responsable | Fonctionnalités principales |
|---|---|---|
| Gestion des signalements | Omar | Déclaration, localisation et suivi des problèmes liés au réseau d'eau. |
| Gestion des interventions et des réparations | Mariem | Planification des interventions et suivi des réparations et rapports. |
| Gestion des zones et des affectations des plombiers | Yassmine | Organisation des zones et affectation des plombiers. |
| Gestion des compteurs et des relevés | Zayneb | Gestion des compteurs et historique des relevés de consommation. |
| Gestion des événements et des ressources | Israa | Organisation des événements et gestion des ressources nécessaires. |
| Gestion de la facturation | Amir | Gestion des factures et de leurs lignes de facturation. |
| Gestion des utilisateurs | Tous les membres | Gestion partagée des comptes et des utilisateurs. |

**Remarque :** Le plombier est un utilisateur possédant le rôle correspondant. Il ne constitue donc pas une entité indépendante.

## Technologies

- **Frontend :** HTML5, CSS3, JavaScript
- **Backend :** PHP
- **Base de données :** Oracle Database XE
- **Outils :** Oracle APEX, XAMPP, Visual Studio Code, Git et GitHub

## Architecture

Le projet adopte l'architecture **MVC (Model–View–Controller)** :

- **Model :** Gestion des données et accès à la base de données.
- **View :** Interfaces utilisateur Front Office et Back Office.
- **Controller :** Traitement des requêtes et coordination entre les modèles et les vues.

## Installation

### Prérequis

- PHP
- Oracle Database XE
- XAMPP
- Git
- Visual Studio Code

### Étapes

1. Cloner le repository :

```bash
git clone https://github.com/zayneb-gharbi/Esprit-PIDEV-2A3-2026-AquaFlow
cd Esprit-PIDEV-2A3-2026-AquaFlow
```

2. Placer le projet dans le répertoire `htdocs` de XAMPP.
3. Démarrer Apache.
4. Vérifier que l'instance Oracle XE est opérationnelle.
5. Créer ou utiliser le schéma Oracle prévu pour le projet.
6. Exécuter les scripts SQL nécessaires.
7. Configurer la connexion à Oracle dans les fichiers de configuration PHP.

## Utilisation

Accéder à l'application depuis un navigateur à l'adresse locale correspondant au dossier du projet :

```text
http://localhost/nom_du_projet/
```

Les fonctionnalités disponibles dépendent des modules intégrés et du rôle de l'utilisateur connecté.

## Équipe

Projet réalisé par une équipe de sept membres dans le cadre du module Projet Web à Esprit School of Engineering.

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

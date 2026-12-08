AquaFlow
Plateforme web de gestion des ressources en eau en Tunisie

Projet académique réalisé à ESPRIT School of Engineering — Année universitaire 2026–2027, classe 2A3.
Présentation
AquaFlow est une application web qui facilite le suivi des problèmes liés au réseau d'eau et la gestion des compteurs et des relevés de consommation. Elle propose des espaces adaptés aux citoyens, aux plombiers et aux administrateurs.
Modules et responsabilités
Module	Responsable	Fonctionnalités principales
Signalements	Omar	Déclaration, consultation et suivi des problèmes liés au réseau d'eau.
Interventions et réparations	Mariem	Suivi des interventions et des réparations.
Zones et affectations	Yassmine	Organisation des zones et affectation des plombiers.
Compteurs et relevés	Zayneb	Gestion des compteurs, saisie des index et suivi de la consommation.
Événements et ressources	Israa	Organisation des événements et des ressources.
Facturation	Amir	Gestion des factures.
Utilisateurs	Tous les membres	Gestion partagée des comptes et des rôles.


Fonctionnalités présentes dans cette version
- Comptes et profils : inscription, connexion, modification du profil, gestion des citoyens et des plombiers.
- Administration : approbation des comptes, gestion des statuts et consultation des utilisateurs.
- Authentification : réinitialisation du mot de passe, vérification en deux étapes (2FA) et intégration OAuth Google/Facebook selon la configuration.
- Signalements : création, modification, consultation, ajout de photos, affectation et suivi de l'historique.
- Compteurs : ajout, modification, suppression, recherche, filtres et pagination.
- Relevés : saisie des index, calcul de la consommation et vérification de la cohérence des index.
- Tableaux de bord : statistiques sur les compteurs, la consommation et les signalements.
- Exportation : export des données des utilisateurs, compteurs et relevés au format XLSX.
- Historique : consultation des actions personnelles et globales selon les autorisations.
Technologies
- Frontend : HTML5, CSS3, JavaScript
- Backend : PHP
- Base de données : MySQL
- Accès aux données : PDO
- Serveur local : WAMP (Apache et MySQL)
- Administration de la base : phpMyAdmin
- Bibliothèque : PHPMailer
- Outils : Visual Studio Code, Git et GitHub
Architecture
Le projet utilise l'architecture MVC (Model–View–Controller) :
- Model : gère les données et les requêtes vers la base MySQL.
- View : affiche les interfaces Front Office et Back Office.
- Controller : reçoit les requêtes, applique les traitements et transmet les données aux vues.
Le fichier index.php est le point d'entrée de l'application. Il dirige les requêtes vers les contrôleurs à l'aide des routes définies dans le projet.
Installation
Prérequis
- WAMP ou un environnement équivalent.
- PHP 8.2 ou supérieur.
- MySQL 8.
- Git (facultatif).
Étapes
1. Cloner le dépôt :
   git clone https://github.com/zayneb-gharbi/Esprit-PIDEV-2A3-2026-AquaFlow.git
2. Placer le dossier du projet dans le répertoire www de WAMP.
3. Démarrer Apache et MySQL.
4. Ouvrir phpMyAdmin et créer la base de données aquaflow.
5. Importer le script database/aquaflow_mysql.sql.
6. Vérifier les paramètres de connexion dans config/config.php.
7. Accéder à l'application depuis :
   http://localhost/AquaFlow/
Si la base existe déjà, ne pas réimporter le schéma complet. Utiliser, si nécessaire, les scripts complémentaires présents dans le dossier database/.
Configuration
Les paramètres de connexion MySQL sont définis dans config/config.php. Les valeurs par défaut sont :
- Hôte : 127.0.0.1
- Port : 3306
- Base : aquaflow
- Utilisateur : root
- Mot de passe : vide
Les services OAuth et SMTP nécessitent leurs propres identifiants et paramètres dans les fichiers de configuration locaux. Ne jamais publier ces informations sensibles sur GitHub.
Équipe
Omar · Mariem · Yassmine · Zayneb · Israa · Amir

Projet réalisé dans le cadre du module Projet Web à ESPRIT School of Engineering.
Licence
Projet académique réalisé à des fins pédagogiques. Aucune licence open source spécifique n'est définie.

# AquaFlow — application intégrée

AquaFlow réunit la gestion des comptes, des signalements, des plombiers, des compteurs et des relevés dans une seule application PHP structurée selon MVC. La base de données est **MySQL uniquement**, accessible via PDO MySQL ; phpMyAdmin sert à l'administrer.

## Installation locale avec WAMP

1. Faites une sauvegarde du projet actuel, de la base MySQL et du dossier `storage/signalements` avant toute mise à jour.
2. Extrayez le dossier `aquaflow_final` dans `C:\wamp64\www\` (ou choisissez un autre nom de dossier pour tester sans écraser votre site actuel).
3. Démarrez Apache et **MySQL** dans WAMP.
4. Ouvrez phpMyAdmin à `http://localhost/phpmyadmin/`.
5. Pour une nouvelle installation, importez `database/aquaflow_mysql.sql`. Pour une base AquaFlow existante qui contient déjà les tables utilisateurs et signalements, importez uniquement `database/ajout_module_compteurs_mysql.sql` pour ajouter `compteur` et `releve`. Si les tables signalement ne sont pas encore présentes, importez d'abord `database/ajout_signalements_mysql.sql`.
6. Vérifiez les paramètres de connexion dans `config/config.php` (par défaut WAMP : hôte `127.0.0.1`, port `3306`, base `aquaflow`, utilisateur `root`, mot de passe vide).
7. Ouvrez `http://localhost/aquaflow_final/index.php?page=signin`.

Le schéma technique utilise `utilisateur.id_user` pour les comptes. Dans l'interface, le rôle citoyen est affiché comme **Citoyen**. Les rôles sont `A` (administrateur), `C` (citoyen) et `P` (plombier). Les compteurs sont rattachés à `utilisateur` et les relevés à `compteur`.

## Premier compte administrateur

La base neuve ne contient aucun compte de démonstration. Pour créer le premier administrateur :

1. Inscrivez-vous depuis le formulaire du site avec votre adresse email.
2. Dans phpMyAdmin, sélectionnez la base `aquaflow`, ouvrez l'onglet **SQL**, puis exécutez cette requête après avoir remplacé l'adresse par celle utilisée lors de l'inscription :

```sql
UPDATE utilisateur
SET role = 'A', statut = 'actif'
WHERE email = 'votre-adresse@example.com';
```

3. Vérifiez qu'une seule ligne a été modifiée, puis déconnectez-vous et reconnectez-vous. Les nouveaux comptes plombier restent en attente d'approbation administrateur.

Ne saisissez jamais un mot de passe en clair dans la base : le site stocke les mots de passe sous forme de hash.

## Configuration locale et données existantes

- `config/config.php` contient les paramètres de connexion MySQL ; les variables d'environnement `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` et `DB_PASS` peuvent aussi les remplacer.
- `config/auth.local.php` et `config/mail.local.php` contiennent les réglages privés OAuth, 2FA et SMTP. Conservez vos identifiants et votre clé de chiffrement existante ; ne partagez pas ces fichiers ni le ZIP qui les contient publiquement.
- Le `base_url` OAuth est laissé vide dans la configuration locale afin que le dossier courant soit détecté automatiquement. Si vous utilisez un domaine public, configurez `APP_BASE_URL` avec l'adresse exacte du site (sans `/index.php`).
- Conservez les photos déjà présentes dans `storage/signalements`. Les fichiers du dossier sont privés et leur lecture doit passer par la route protégée du site.
- Les comptes d'une ancienne base Oracle ne sont pas transférés automatiquement vers MySQL. La migration des données Oracle est distincte de cette intégration.

## Structure MVC

```text
aquaflow_final/
├── index.php
├── README.md
├── app/
│   ├── Controllers/
│   ├── Models/
│   └── Views/
│       ├── frontend/
│       ├── backend/
│       └── assets/
├── config/
├── database/
├── helpers/
├── storage/
└── vendor/
    └── phpmailer/
```

- `app/Controllers` : contrôleurs de pages, actions et routeur MVC.
- `app/Models` : modèles et accès aux données via PDO.
- `app/Views/frontend` : pages des citoyens et plombiers.
- `app/Views/backend` : pages d'administration.
- `app/Views/assets` : CSS, JavaScript et images partagés, dont le logo AquaFlow.
- `helpers` : fonctions partagées, rendu du module Compteurs/Relevés et export XLSX.
- `config` : configuration de l'application, MySQL, OAuth et email.
- `database` : schéma complet MySQL et migrations additives.
- `storage` : photos privées, journaux et fichiers créés pendant l'exécution.
- `vendor/phpmailer` : bibliothèque PHPMailer aplatie, avec sa licence.

Il n'y a pas de dossier `core/`. `app/Views` contient exactement trois dossiers directs : `frontend`, `backend` et `assets`.

## Fonctionnalités intégrées

- Comptes, connexion, inscription, profil, historique, approbations, sécurité 2FA, réinitialisation de mot de passe et connexions sociales.
- Signalements : création, suivi, photos protégées, catégories, affectation aux plombiers, statuts, statistiques et historique.
- Compteurs : gestion complète, association à un citoyen, filtres, tri, pagination et export XLSX.
- Relevés : création, modification, suppression, historique, contrôle de l'index, seuils de consommation et export XLSX.
- Statistiques Compteurs : évolution mensuelle, consommation par gouvernorat et répartition des compteurs par statut.
- Autorisations contrôlées côté serveur selon le rôle et la propriété des enregistrements.

Les formulaires et messages visibles sont en français. Les pages Compteurs/Relevés réutilisent les sessions, les comptes `utilisateur` et les layouts de l'application principale.

## Configuration email et services externes

L'administrateur peut ouvrir **Services de connexion** pour consulter les URL de retour Google/Facebook et tester la configuration email. Les URL de retour doivent correspondre exactement au domaine, au port et au dossier utilisés. Le mode email local écrit un journal dans `storage` et n'envoie pas de message externe ; le mode SMTP nécessite des identifiants valides dans `config/mail.local.php`.

Ne publiez jamais de secret OAuth, mot de passe SMTP, clé de chiffrement, jeton 2FA, lien de réinitialisation ou journal email. La configuration locale doit être vérifiée avec vos propres comptes ; les valeurs présentes ne garantissent pas à elles seules qu'un fournisseur externe accepte la connexion ou livre un email.

## Prérequis

- PHP 8.2 ou plus récent.
- Extensions PHP : `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` et `zlib` (utilisée par le générateur XLSX intégré).
- MySQL 8.0.16 ou plus récent. Le SQL utilise des contraintes `CHECK` et les tris alphanumériques du module utilisent des fonctions regex de MySQL 8.
- Apache et MySQL démarrés dans WAMP.

Après extraction, testez d'abord la connexion, les menus par rôle, puis la création d'un compteur et d'un relevé. Pour une base existante, importez uniquement les scripts de migration nécessaires après sauvegarde ; ne réimportez pas le schéma complet sur une base déjà utilisée.

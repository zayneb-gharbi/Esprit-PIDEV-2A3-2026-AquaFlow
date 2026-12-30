# AquaFlow — Module Événements et Ressources

PHP 8, MySQL, PDO, architecture MVC, POO.

## Installation (XAMPP)
1. Copier le dossier `aquaflow_events` dans `C:\xampp\htdocs\` et démarrer Apache et MySQL.
2. Dans phpMyAdmin, importer `sql/schema.sql`. **Attention : un nouvel import recrée la base et efface les données.**
3. Ouvrir :
   - Front Office : `http://localhost/aquaflow_events/public/index.php`
   - Back Office : `http://localhost/aquaflow_events/public/admin.php`

## Accès (version de démonstration)
Il n'y a pas encore d'écran de connexion. Le Front s'ouvre avec le compte citoyen, le Back avec le compte administrateur. Toute personne qui ouvre `admin.php` a donc les droits d'administrateur : usage local uniquement. Pour la démonstration, `index.php?profil=plombier` ouvre le Front en plombier et `index.php?profil=citoyen` revient au citoyen.

## Architecture
- `public/` : points d'entrée `index.php` et `admin.php`.
- `controllers/` : `FrontController`, `BackController`, `Auth`.
- `models/` : classes (attributs privés, getters, setters), validation, règles et requêtes PDO.
- `views/` : affichage.
- `public/assets/validate.js` : validation côté client.

## Fonctionnalités
**Front Office**
- Liste, détails et calendrier des événements, page des ressources.
- « Mes propositions » : créer, consulter, modifier et supprimer ses événements et leurs ressources, tant que l'événement est en attente. Réservé au plombier.
- Inscription, « Mes événements », billet, annulation.

**Back Office**
- CRUD des événements et des ressources, approbation et rejet, calendrier.
- Liste des participants et export Excel (`.xlsx`).

Les deux entités principales sont `Evenement` et `RessourceEvenement` (relation 1–N par `evenement_id`).

## Règles métier
- Titre de 3 à 100 caractères, description de 10 à 1000, lieu obligatoire, fin après le début.
- Un nouvel événement ne commence pas dans le passé ; un événement futur ne peut pas être « Terminé ».
- Une proposition reste en attente jusqu'à l'approbation. L'indice de préparation doit être d'au moins 60/100 (personnel 40, ressources confirmées 30, ressource indispensable 30).
- Nom de ressource unique par événement, une salle a une quantité de 1, le personnel ne dépasse pas la capacité.
- La capacité ne descend pas sous le nombre d'inscrits.
- Inscription : 1 à 5 personnes, une seule par événement, dans la limite des places (transaction avec verrou).
- Annulation par le citoyen : pendant 24 heures après l'inscription, si l'événement n'est pas terminé.
- Suppression refusée pour un événement en cours, avec des participants (hors annulé ou terminé) ou avec des ressources confirmées. Les propositions en attente ou rejetées peuvent être supprimées si elles ne sont pas en cours.

## Sécurité
Requêtes préparées PDO pour les saisies, échappement HTML, jetons CSRF sur les POST, cookie de session `HttpOnly` et `SameSite=Lax`, suppressions en POST.

## Scénario de démonstration : un atelier d'économie d'eau
1. Front (`?profil=plombier`) : proposer un événement de catégorie Atelier, avec une date future et 20 places.
2. Front : ajouter une ressource Matériel et une ressource Personnel (quantité 1), puis en modifier une.
3. Back : montrer l'indice de préparation et approuver.
4. Front (`?profil=citoyen`) : s'inscrire pour 2 personnes, voir le billet, puis annuler.
5. Front : se réinscrire. Back : exporter les participants vers Excel.
6. Front (`?profil=plombier`) : créer une deuxième proposition et la supprimer.

## Déclaration d'usage de l'IA
J'ai utilisé Claude de façon modérée, au niveau N3 de l'échelle du cours

Ce que l'IA a fait

Aide à la formulation des idées et à la rédaction
Génération et correction d'une partie du code .



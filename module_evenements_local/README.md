# AquaFlow — Gestion des événements et des ressources

PHP 8 + **PDO**, architecture **MVC**, **POO**. Deux interfaces indépendantes, style NOVA.

## Installation (XAMPP)
1. Copier le dossier dans `C:\xampp\htdocs\`, démarrer Apache + MySQL.
2. phpMyAdmin → **Importer** `sql/schema.sql` : il recrée entièrement la base autonome `aquaflow_events` (tables + données de démonstration). Il peut être réimporté à tout moment, sans erreur de clé étrangère. La base `aquaflow` du groupe n'est pas touchée.
3. Ouvrir :
   - **Front office (citoyen)** : `http://localhost/aquaflow_events/public/index.php`
   - **Back office (administration)** : `http://localhost/aquaflow_events/public/admin.php`

## Accès (sans écran de connexion)
Aucune connexion n'est demandée : chaque interface s'ouvre directement.
- **Back office** (`admin.php`) : s'ouvre en **administrateur** (compte `admin@aquaflow.tn` de la base).
- **Front office** (`index.php`) : s'ouvre en **visiteur**. Pour participer à un événement, le visiteur remplit le **formulaire d'inscription** (prénom, nom, e-mail, téléphone, nombre de personnes). Un compte `user` est créé en base à partir de ces coordonnées (mot de passe aléatoire inutilisable) et le participant est mémorisé en session : « Mes événements » affiche ses inscriptions. Une même adresse e-mail ne s'inscrit qu'une fois par événement. Une adresse déjà utilisée par un autre participant est refusée (la session n'est jamais rattachée au compte de quelqu'un d'autre).

Les deux interfaces ont chacune leur session. Cette version est prévue pour la démonstration en local : toute personne qui ouvre `admin.php` a les droits d'administrateur.

## Base de données
La table `utilisateur` reprend la définition du module utilisateurs du groupe (clé `id_user`, rôles `A` / `P` / `C`, `statut`, téléphone **UNIQUE**). Le code convertit les rôles en `admin` / `plombier` / `user` (`Utilisateur::ROLES`, `Utilisateur::normaliser()`). Les tables `evenement`, `ressource_evenement` et `participation` pointent vers `utilisateur(id_user)`. L'inscription d'un participant refuse un numéro de téléphone déjà utilisé par un autre compte. Les dates des événements de démonstration sont relatives à la date d'import.

**Intégration future** : mettre `dbname=aquaflow` dans `config/database.php` et importer `sql/schema_integration_groupe.sql` (ne supprime que les 3 tables du module, jamais `utilisateur`).

## Rôles et autorisations (contrôlés côté serveur)
| | Administrateur | Plombier | Citoyen |
|---|---|---|---|
| Accès back office (`admin.php`) | ✅ | ✅ | ❌ (n'utilise que `index.php`) |
| Créer un événement | ✅ publié directement | ✅ « En attente de validation » | ❌ |
| Modifier / supprimer un événement | ✅ (selon règles) | ses propres événements en attente | ❌ |
| Approuver / rejeter | ✅ | ❌ | ❌ |
| Ressources (ajout, modification, suppression) — page « Gestion des ressources » | ✅ | lecture seule | ❌ |
| Participants (coordonnées, export CSV) | ✅ | ❌ | ❌ |
| Consulter les événements publiés (liste, détails) | — | — | ✅ |
| Consulter la page « Ressources » (lecture seule, événements publiés) | — | — | ✅ |
| S'inscrire (formulaire), « Mes événements » | — | — | ✅ |

Événements et Ressources sont deux modules indépendants côté pages et menus (dans les deux interfaces), reliés par la même base de données : chaque ressource appartient à un événement existant. Les écritures sur les ressources sont refusées côté serveur à tout autre rôle que l'administrateur (`Auth::exigerAdmin()` dans `admin.php` + contrôle dans `RessourceEvenementC`, réponse 403). Aucun lien ne relie les deux interfaces. Les droits sont vérifiés dans `controllers/Auth.php` (`exigerStaff`, `exigerAdmin`, `peutGererEvenement`) à chaque requête, y compris les POST envoyés directement.

## Exigences de l'enseignante
| Exigence | Réalisation |
|---|---|
| CRUD de deux entités liées par une jointure | `Evenement` ⋈ `RessourceEvenement` (clé étrangère `evenement_id`, relation 1–N) |
| Back Office et Front Office | `admin.php` (tableau de bord, événements, approbations, ressources, participants) · `index.php` (module Événements : liste, détails, inscription, mes événements · module Ressources : page `index.php?a=ressources` en lecture seule) |
| Validation des formulaires | JavaScript (`public/assets/validate.js`) **et** PHP (`valider()` des modèles + règles des contrôleurs) |
| Règles métier | voir ci-dessous |
| MVC / POO / PDO | `models/` (entités), `controllers/` (PDO, requêtes préparées), `views/`, routeurs `public/index.php` et `public/admin.php` |

## Règles métier
**Simples** : titre 3–100 car., description 10–1000, lieu obligatoire, date de fin > date de début, capacité 1–100000, quantité 1–10000, coût ≥ 0, catégorie valide, ressource rattachée à un événement existant.

**Avancées** :
1. Un événement proposé par un plombier est « En attente de validation » et invisible des citoyens jusqu'à l'approbation ; on ne peut pas approuver un événement dont la date est passée.
2. Un nouvel événement ne peut pas commencer dans le passé ; un événement futur ne peut pas être « Terminé ».
3. Pas de ressources pour un événement terminé, annulé ou rejeté ; nom de ressource unique par événement ; une salle = quantité 1 ; personnel affecté ≤ capacité.
4. **Inscription** : via le formulaire (coordonnées validées en JS et PHP) ; un compte ne s'inscrit qu'une fois par événement (contrôle PHP + clé unique SQL `utilisateur_id, evenement_id`) ; 1 à 5 personnes ; jamais plus que les places restantes ; refusée si l'événement est complet, terminé, annulé ou non approuvé.
5. **Inscriptions simultanées** : transaction avec verrou (`SELECT … FOR UPDATE`) sur l'événement, la capacité ne peut pas être dépassée.
6. La capacité ne peut pas être réduite sous le nombre d'inscrits ni sous le personnel affecté.
7. Suppression : refusée pour un événement en cours, avec participants (on l'**annule**) ou avec ressources confirmées.
8. Le statut affiché (En cours / À venir / Terminé) est calculé d'après les dates ; les statistiques du tableau de bord sont calculées en base.

## Sécurité
Requêtes préparées PDO **partout** (aucune concaténation de variable dans le SQL), échappement `e()`, jetons CSRF sur tous les POST, mots de passe hachés (`password_hash` / `password_verify`), session avec cookie `HttpOnly` + `SameSite`, régénération de l'identifiant de session à l'ouverture, suppressions en POST, export CSV protégé contre l'injection de formules, pas de rattachement de la session à un compte existant par simple saisie d'un e-mail.

**Limite connue (version démo)** : sans écran de connexion, `admin.php` s'ouvre en administrateur. À l'intégration, brancher l'authentification du groupe (voir ci-dessous).

## Intégration avec le reste du groupe
La table `utilisateur` et la classe `Auth` servent de **base de comptes pour ce module** (rôles `admin`, `plombier`, `user`). À l'intégration, brancher `Auth::connecter()` / `Auth::role()` sur le système d'authentification du groupe et remplacer les jointures sur `utilisateur` par leur table (colonnes utilisées : `id, nom, prenom, email, telephone, role`).

## Scénario de test (démo)
1. Front : lister, filtrer et rechercher les événements ; ouvrir un événement (détails sans ressources) ; ouvrir la page « Ressources » : consultation seule, aucun bouton d'ajout/modification/suppression.
2. Front : ouvrir un événement, remplir le formulaire d'inscription (2 personnes) → confirmation ; réessayer → refusé (déjà inscrit) ; voir « Mes événements ». Essayer l'e-mail d'un autre participant existant (ex. `amine@aquaflow.tn`) → refusé.
3. Front : essayer de s'inscrire à un événement terminé / annulé → inscriptions closes.
4. Contrôles serveur : un POST direct sur une action admin sans jeton CSRF → 403.
5. Plombier (compte `plombier@aquaflow.tn`, via l'intégration/authentification) : proposer un événement → statut « En attente » ; il n'apparaît pas au front.
6. Admin : Approbations → approuver → l'événement apparaît au front.
7. Admin : page « Gestion des ressources » : ajouter / modifier / supprimer une ressource (rattachée à un événement) ; essayer d'ajouter une 2ᵉ salle (erreur) ; consulter les participants et exporter le CSV.
8. Admin : essayer de supprimer un événement avec participants → refusé ; l'annuler.

## Git / Project Board (suggestion)
Commits : `feat: schema SQL (utilisateur, evenement, ressource, participation)` · `feat: authentification et roles` · `feat: CRUD evenement + approbation plombier` · `feat: CRUD ressource + jointure` · `feat: front office evenements et ressources` · `feat: inscription securisee (transaction, unicite)` · `feat: mes evenements` · `feat: participants + export CSV` · `feat: validation JS/PHP` · `feat: tableau de bord`.
Cartes : une par ligne des tableaux ci-dessus (To do → In progress → Done).

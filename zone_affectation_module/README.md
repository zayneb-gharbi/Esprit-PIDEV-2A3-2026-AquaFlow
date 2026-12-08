# Tâche 3 — Gestion des zones et des affectations des plombiers

MVC + POO + PDO, template NOVA Ville & Eau. Entités : **Zone** et **AffectationZone** (1–N).
Le plombier est un utilisateur existant (rôle `plombier`) : aucune table Plombier.

## Installation
1. Copier le contenu dans votre projet (`www/aquaflow_final/`), ou tester seul dans un dossier à part.
2. Importer `sql/zone_affectation.sql` dans phpMyAdmin (votre base).
3. Ouvrir `config/database.php` et adapter : `DB_NAME`, et surtout `USER_TABLE`, `USER_ID`, `USER_NOM`, `USER_PRENOM`, `USER_EMAIL`, `USER_ROLE`, `ROLE_PLOMBIER` (noms réels de votre table utilisateurs).
4. Si vous avez déjà un `index.php` : y ajouter les 4 lignes de `$routes` et les `require` des modèles/contrôleurs.
5. Brancher l'authentification : mettre `AUTH_ENABLED` à `true` (lit `$_SESSION['user']['role']` et `['id']`).

## URLs
| Espace | URL |
|---|---|
| Back Office – zones | `index.php?page=admin-zones` |
| Back Office – affectations | `index.php?page=admin-affectations` |
| Front Office – zones et plombiers | `index.php?page=zones` |
| Front Office – mes zones (plombier) | `index.php?page=mes-affectations` (test : `&id_utilisateur=ID`) |

## Structure
```
config/      database.php (PDO), helpers.php
app/Models/       Zone.php, AffectationZone.php
app/Controllers/  BaseController, ZoneController, AffectationController, FrontController
app/Views/backoffice/ (layout, zones, affectations)   app/Views/frontoffice/ (layout, zones, mes_affectations)
assets/      css/nova.css, js/validation.js
sql/         zone_affectation.sql
```

## CRUD et jointure
- Zone : créer, lister (filtres), détail, modifier, supprimer.
- AffectationZone : créer, lister (filtres), modifier, terminer, supprimer.
- Jointure : `affectation_zone JOIN zone JOIN utilisateur` (liste des plombiers par zone, back et front).

## Validation
- JavaScript (`assets/js/validation.js`, règles dans `data-rules`) + PHP (méthodes `validate()` des contrôleurs).
- Protection CSRF sur tous les POST, requêtes préparées PDO, échappement `e()` dans les vues.

## Règles métiers
Simples : nom et code de zone uniques ; code au format `TUN-01` ; capacité 1–20 ; dates cohérentes (fin ≥ début) ; l'utilisateur doit avoir le rôle plombier ; pas de doublon plombier/zone ; zone inactive = pas d'affectation active.
Intermédiaires : capacité maximale par zone ; maximum 3 zones actives par plombier (`MAX_ZONES_PAR_PLOMBIER`) ; suppression ou désactivation d'une zone refusée tant qu'elle a des plombiers actifs ; capacité non réductible sous l'effectif actuel.
Avancées (à présenter au coaching) : clôture automatique des affectations expirées ; alerte des zones actives sans plombier (priorité haute d'abord) ; suggestion du plombier le moins chargé à l'affectation ; taux d'occupation par zone.
Idées pour la suite : historique des changements d'affectation, notification email au plombier affecté, carte des zones.

## Git / GitHub Projects (suggestion de commits)
`feat: tables zone et affectation_zone` · `feat: modèles Zone et AffectationZone (PDO)` · `feat: CRUD zones back office` · `feat: CRUD affectations + jointure` · `feat: front office zones` · `feat: validation JS/PHP` · `feat: règles métiers`

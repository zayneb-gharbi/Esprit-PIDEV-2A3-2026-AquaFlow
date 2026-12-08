# Livraison Amir — facturation et authentification

## Fichiers

- `Contribution_Amir_Facturation_Authentification_MySQL.zip` : version autonome de la contribution (facturation, comptes, connexion Google/Facebook et A2F), sans les modules metier du groupe. Version preparee avant l’adaptation V8 ; ne pas la superposer a V8.
- `Integration_V8_Amir_MySQL.zip` : integration du module facturation dans la V8 de la branche zayneb, commit 1c7bef863684353f6609f2e508b4e92ec8bfec50. Contient les modules de cette V8 et conserve ses parcours Google, Facebook et A2F.
- `Ajout_Facturation_V8_MySQL.sql` : ajout des tables facture et ligne_facture dans la base V8 existante. Selectionner la bonne base dans phpMyAdmin avant import.

## Installation de l’integration testee

1. Sauvegarder le dossier et exporter la base existants.
2. Extraire UNE version a la fois dans C:\xampp\htdocs : le dossier doit s’appeler aquaflow_final.
3. Conserver les parametres de connexion MySQL utilises actuellement. Les scripts ne creent pas de nouveau compte SQL.
4. Copier vos fichiers prives config/auth.local.php et config/mail.local.php depuis votre installation fonctionnelle. Ils sont volontairement exclus de GitHub. Garder la meme encryption_key si l’A2F est deja configuree dans la base. Pour une nouvelle installation, utiliser les exemples et generer une cle privee avec PHP : php -r "echo bin2hex(random_bytes(32));".
5. Base V8 existante : importer uniquement l’ajout facturation si necessaire. Pour une base neuve : suivre les scripts de base V8 dans database puis l’ajout facturation. Ne pas ecraser une ancienne base incompatible.
6. Demarrer Apache et MySQL, puis ouvrir http://localhost/aquaflow_final/index.php.
7. Administrateur : gestion des factures. Citoyen : ses factures emises. Plombier : aucun acces a la facturation.

## Etat de validation au 8 decembre 2026

- Integration V8 : 440 assertions automatisees et 119 fichiers PHP verifies lors de la preparation ; details et limites dans docs/RAPPORT_TESTS_FACTURATION_V8.md. Ces tests ne remplacent pas la validation Windows du groupe.
- Google : connexion confirmee par Amir sur son PC apres renommage du dossier aquaflow_final.
- Facebook : code present ; connexion non validee en conditions reelles, Meta affiche « Application inactive ». Le proprietaire de l’application Meta doit verifier son statut. Le projet exige HTTPS pour ce parcours.
- A2F : parcours couvert par les tests, a confirmer manuellement avec Google Authenticator sur le PC de validation.
- Les changements locaux de configuration du PC ne sont pas recopies ici et aucun secret n’est publie.
- Les anciens rapports contenus dans les archives decrivent la preparation avant publication ; leurs mentions « aucun changement GitHub » concernent cette etape historique.

Les deux archives utilisent volontairement le meme nom de dossier aquaflow_final pour conserver les URLs attendues par les fournisseurs. Tester une version a la fois.

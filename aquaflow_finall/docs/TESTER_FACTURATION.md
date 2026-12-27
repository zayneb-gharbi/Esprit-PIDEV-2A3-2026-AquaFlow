# Tester la facturation dans V8

Utiliser les comptes et la base MySQL **déjà utilisés par V8**. Aucun mot de passe de démonstration n’est imposé. Ces étapes donnent les résultats attendus ; elles ne signifient pas que votre PC a déjà été testé.

## 1. Démarrer le site

1. Sauvegarder le dossier V8, sa base et ses fichiers privés avant mise à jour.
2. Garder **le dossier et l’adresse V8 déjà fonctionnels**. Pour l’archive de correctif, copier son contenu à la racine de ce dossier après sauvegarde ; elle ne s’installe pas seule. Pour l’archive complète, reprendre le nom de votre dossier habituel. Si vous n’en aviez pas encore un sous ce nom : `C:\xampp\htdocs\aquaflow_finalV8` dans XAMPP, ou `C:\wamp64\www\aquaflow_finalV8` dans WAMP. Vérifier que `index.php` est directement dedans, sans un deuxième dossier V8 imbriqué.
3. Conserver le dossier `config` de votre installation : paramètres SQL de `config/config.php`, éventuel `db.local.php`, `auth.local.php` avec la **même clé 2FA**, et `mail.local.php`. L’archive complète ne fournit pas les secrets `*.local.php` : les recopier depuis votre V8 fonctionnelle. La facturation n’ajoute pas de chargement de `db.local.php`. Ne pas créer d’autre utilisateur SQL ou base.
4. Démarrer **Apache** et **MySQL** dans le panneau XAMPP/WAMP.
5. Ouvrir http://localhost/phpmyadmin/, sélectionner la base actuelle de V8, cliquer sur **Importer**, choisir `database/ajout_facturation_mysql.sql`, puis exécuter. Cette étape ajoute seulement les deux tables de facturation manquantes. **Ne pas importer le schéma complet sur la base existante.**
6. Ouvrir http://localhost/aquaflow_finalV8/index.php?page=signin puis se connecter avec un administrateur existant.

Si le dossier du site porte un autre nom, remplacer uniquement `aquaflow_finalV8` dans ces adresses. **Ne pas renommer un site déjà configuré avec Google/Facebook pour suivre cet exemple.** Ouvrir une adresse `http://localhost/...`, pas le fichier PHP par double-clic. En cas de connexion MySQL refusée, retrouver les paramètres de V8 déjà fonctionnels ; changer au hasard le compte SQL ne résout pas le problème.

## 2. Créer la facture d’essai

1. Préparer un citoyen **actif** dans la même base. Utiliser un compte de test auquel vous pouvez vous connecter ensuite.
2. Comme administrateur, ouvrir http://localhost/aquaflow_finalV8/index.php?page=factures puis **Créer une facture**.
3. Choisir ce citoyen et une référence unique, par exemple `TEST-AMIR-001`. Choisir une période qui se termine aujourd’hui ou avant aujourd’hui, une échéance dans les sept prochains jours et **18** m³ de consommation. Enregistrer le brouillon.
4. Ajouter ces quatre lignes :

| Désignation | Catégorie | Quantité | Prix unitaire (DT) | Montant attendu (DT) |
|---|---|---:|---:|---:|
| Consommation d’eau | consommation | 18 | 1.500 | 27.000 |
| Redevance fixe | redevance | 1 | 5.000 | 5.000 |
| Assainissement | redevance | 1 | 7.000 | 7.000 |
| Taxe applicable | taxe | 1 | 3.500 | 3.500 |

Le total attendu est **42.500 DT**. Ces montants servent uniquement à la démonstration.

5. Modifier une ligne puis rétablir sa valeur : le total doit suivre les changements. Ajouter et supprimer une cinquième ligne de test : revenir à **42.500 DT**.
6. Cliquer sur **Émettre la facture**. Le statut attendu est **Non payée**, la date d’émission apparaît et les lignes ne sont plus modifiables.
7. Télécharger le PDF. Comparer la référence, le citoyen, les quatre lignes et le total. Essayer l’impression depuis le détail ou le lecteur PDF.

## 3. Vérifier l’espace citoyen

1. Se déconnecter puis se connecter avec le citoyen choisi. Ouvrir **Mes factures** ou l’adresse `index.php?page=factures`.
2. Retrouver la facture, sa consommation, sa période, son échéance, son détail et son PDF. La recherche par référence et les filtres de dates doivent la retrouver.
3. Vérifier les notifications de nouvelle facture et d’échéance proche, affichées dans cette page. Aucun email automatique n’est attendu.
4. Vérifier l’absence de boutons permettant de modifier ou supprimer la facture. Les brouillons non émis ne doivent pas apparaître.
5. Avec un **autre citoyen de test**, essayer l’adresse du détail et du PDF de cette facture : aucun contenu privé ne doit être accessible.

## 4. Vérifier le suivi administratif et les restrictions

| Action de test | Résultat attendu |
|---|---|
| Admin : saisir **20.000** comme montant réglé cumulé | Statut **Partiellement payée**, reste **22.500 DT**. |
| Admin : remplacer ce cumul par **42.500** | Statut **Payée**, reste **0.000 DT**. Aucun paiement bancaire n’a eu lieu. |
| Admin : saisir un règlement supérieur à **42.500** ou négatif | Refus ; la facture garde son dernier montant valide. |
| Admin : réutiliser une référence existante | Refus du doublon. |
| Admin : créer un brouillon sans ligne puis tenter l’émission | Refus tant que le total n’est pas positif. |
| Admin : supprimer un deuxième brouillon de test | Suppression du brouillon et de ses lignes, sans toucher à la première facture. |
| Admin : annuler une deuxième facture émise sans règlement | Statut **Annulée**, conservation dans l’historique et aucun montant exigible. |
| Admin : filtrer les factures et vérifier les statistiques | Listes cohérentes ; sommes réglées et restants correspondent aux données de la base. Les statistiques portent sur l’ensemble accessible, pas seulement le filtre courant. |
| Compte plombier : ouvrir `index.php?page=factures` | Accès refusé, aucun contenu financier. |

Le statut **En retard** apparaît si une facture non réglée intégralement a une échéance passée. Le vérifier sur une facture de test qui remplit déjà cette condition ; ne pas modifier les dates de vraies factures directement dans la base.

Après ces essais, vérifier aussi qu’une page déjà utilisée de V8, par exemple Signalements ou Compteurs, s’ouvre toujours avec son compte habituel. La facturation partage la base de V8 ; ses essais doivent rester identifiables comme données de test.

Pour les règles de correction, les limites du PDF et le périmètre exact, lire [FACTURATION.md](FACTURATION.md). Les connexions Google/Facebook et l’envoi SMTP demandent des essais distincts avec vos propres configurations ; ces étapes ne les valident pas.

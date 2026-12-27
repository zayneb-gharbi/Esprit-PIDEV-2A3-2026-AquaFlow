# Vérification de V8 avec facturation — 7 décembre 2026

La source est `aquaflow_finalV8.zip` de la branche `zayneb`, dépôt `zayneb-gharbi/Esprit-PIDEV-2A3-2026-AquaFlow`, commit `1c7bef863684353f6609f2e508b4e92ec8bfec50`. L’archive source a été vérifiée contre son identifiant Git `434967694e076c7fe5e692d136def46842e0fc7b`. Aucun changement n’a été publié sur GitHub.

## Résultats exécutés

Les tests utilisent PHP 8.4, PDO_MYSQL natif, des requêtes HTTP et MariaDB 11.8.9 dans des bases isolées. Les comptes et données de test sont artificiels et ne figurent pas dans les archives livrées. Aucune connexion à la base du groupe ou au PC de l’utilisateur n’a été effectuée.

| Groupe | Contrôles réussis | Couverture |
|---|---:|---|
| Facturation HTTP et compatibilité V8 | 161 | CRUD des factures et lignes ; émission ; calculs ; règlements manuels ; annulation ; filtres ; statistiques ; PDF ; droits A/C/P ; CSRF ; propriété des factures ; pages et exports existants. |
| Authentification, A2F et OAuth simulé | 162 | 68 contrôles HTTP/session, 54 contrôles avec Google/Facebook simulés, 40 contrôles PDO/chiffrement. |
| Calculs, transactions et modèles | 69 | Précision en millimes ; arrondis ; limites ; rollback ; verrouillage entre deux connexions ; entités simples avec accesseurs/mutateurs. |
| Migration sur la base V8 | 48 | Import des scripts V8 ; 12 tables conservées puis ajout de 2 tables ; données et définitions préservées ; réimport ; clés étrangères ; identité SQL et droits inchangés. |
| **Total des assertions automatisées** | **440** | Ce nombre inclut des contrôles fonctionnels et de conservation, pas 440 parcours utilisateurs indépendants. |

La vérification syntaxique réussit pour les **119 fichiers PHP** de la copie de travail finale. La copie utilisée pour les tests HTTP omet les deux configurations privées d’origine et les remplace, uniquement dans l’environnement de test, par des paramètres artificiels.

## Vérifications importantes

- L’exemple du module produit exactement **42.500 DT**. Les changements de lignes recalculent le total ; les arrondis au millime, dépassements et retours arrière transactionnels sont vérifiés.
- L’administrateur gère les factures. Un citoyen ne voit que ses factures émises ; il ne peut pas les modifier. Le plombier ne peut pas accéder aux factures, même par URL directe. Les brouillons restent privés à l’administration.
- Une session en attente d’A2F ne peut pas accéder aux factures. Les retours Google et Facebook simulés gardent l’étape A2F lorsque celle-ci est activée. Les codes de secours et la révocation des sessions sont testés.
- **32 fichiers d’authentification et de configuration** restent identiques à V8 avant et après les tests. `config/config.php` et la connexion PDO ne sont pas modifiés.
- Les **43 routes d’origine** sont conservées ; seules **5 routes de facturation** sont ajoutées. Les 12 liens du menu frontend et 19 du menu backend sont conservés.
- Les pages existantes Utilisateurs, Signalements, Compteurs/Relevés et leurs exports ont passé des tests d’ouverture, d’autorisation et d’isolation avec des données artificielles. Cela ne constitue pas une validation exhaustive de tous les scénarios métiers du groupe.
- La feuille CSS de facturation est servie en HTTP 200 et chargée sur liste/détail/formulaire. Les chemins statiques et le HTML des tableaux sont contrôlés.
- Les lignes présentes dans les **12 tables d’origine**, y compris sécurité A2F, associations sociales, signalements et compteurs/relevés, sont préservées après import et réimport. La migration utilise la base sélectionnée ; elle ne crée ni compte SQL ni permissions ni nouvelle base.

## Respect du cours et périmètre des fichiers

La facturation suit la convention du cours PDO/CRUD et de l’atelier Sessions : les modèles `Facture` et `LigneFacture` contiennent les données privées, leur constructeur et leurs accesseurs/mutateurs. La validation et les calculs sont dans `FactureC`, avec les requêtes PDO préparées et les transactions. Les vues ne contiennent pas de SQL. La liste utilise les jointures `INNER JOIN` et `LEFT JOIN`.

Parmi les fichiers V8 existants, seuls `index.php` et les deux couples `partials/head.php` / `partials/sidebar.php` frontend/backend changent, pour les routes, liens et styles de facturation. Les autres modules et leurs chemins restent identiques. Les nouveaux fichiers sont détaillés dans `MANIFESTE_FACTURATION_V8.json`.

Le correctif appliqué à la V8 source reconstitue exactement le projet testé, en conservant tous ses fichiers de configuration. L’archive complète exclut seulement `config/auth.local.php` et `config/mail.local.php` pour ne pas redistribuer leurs secrets ; il faut reprendre ceux de l’installation existante, ainsi que sa configuration SQL locale. Les deux archives sont contrôlées par CRC et comparaison de chaque fichier avec la copie finale.

## Limites de la validation

Les connexions **réelles** à Google/Facebook, l’envoi SMTP, le certificat HTTPS et les paramètres enregistrés dans leurs consoles n’ont pas été testés. Les tests OAuth simulent les réponses des fournisseurs mais utilisent le code du projet et une vraie base. Le code Facebook existant exige HTTPS.

Les tests n’ont pas tourné sous Windows/XAMPP PHP 8.2 ni sur MySQL 8 proprement dit ; MariaDB est le serveur utilisé ici. Aucune capture navigateur ni inspection visuelle desktop/mobile n’a été effectuée : le moteur Chromium n’était pas disponible. Les règles d’accès Apache sont conservées, mais n’ont pas été exécutées sur Apache pendant ces tests.

La consommation et le règlement cumulé sont saisis par l’administration ; il n’y a pas de prélèvement automatique depuis les relevés, de paiement bancaire ou d’email de facturation. Les autres limites fonctionnelles et le parcours d’essai sont dans `FACTURATION.md` et `TESTER_FACTURATION.md`.

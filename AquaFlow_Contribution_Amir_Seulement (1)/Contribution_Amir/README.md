# Contribution Amir uniquement — à intégrer ultérieurement

Ce dossier contient uniquement les ajouts pour :
- Admin : consulter les détails d’un utilisateur.
- Utilisateur : connexion Google/Facebook.
- Utilisateur : activation facultative de Google Authenticator, puis vérification au login avant accès au compte.

Ce n’est PAS une application autonome et ce n’est PAS le projet intégré du groupe.
Aucun module métier d’Isra, Mariem ou des autres membres, aucune base de démonstration et aucun compte fictif ne sont inclus.
Le template commun n’est pas dupliqué : les vues utilisent les layouts, styles et partials du groupe.

## Contenu
- fichiers-a-ajouter/ : les nouveaux contrôleurs, modèle, vues, exemple de configuration sans secrets, protections et migration Oracle.
- adaptations-communes.patch : uniquement les différences nécessaires dans les fichiers partagés (index, routes, helpers, connexion et boutons). Il ne remplace pas ces fichiers par des copies complètes.

## Base de compatibilité
Archive afiomzi3.zip de la branche omar_hermi, commit c76f292.
Le code utilise ses classes Controller, AdminBaseController, UtilisateurC, Model et ses sessions.
Les noms frontoffice/backoffice correspondent à cette base. Si votre version utilise frontend/backend, adapter ces chemins et le résolveur de vues ensemble avant intégration. Les noms de dossiers ne changent pas la séparation MVC.
Le point d’entrée reste l’unique index.php du groupe : aucun second index n’est ajouté.
Le pilote attendu est PDO_OCI et la table utilisateur doit correspondre à celle de cette base.

## Inspection puis intégration
1. Lire les nouveaux fichiers et le patch. Ne rien copier automatiquement sur le projet partagé.
2. Dans une branche de travail et depuis la racine de l’application, vérifier le patch : git apply --check CHEMIN/adaptations-communes.patch
3. Si la base correspond, appliquer le patch avec git apply, puis copier le contenu de fichiers-a-ajouter dans cette même racine. Sinon, reporter les changements manuellement sans écraser les évolutions des autres.
4. Examiner database/amir_oracle.sql avec le responsable de la base avant de l’exécuter une fois. Il ajoute des tables et ne remplace pas utilisateur.
5. Créer config/auth.local.php à partir de l’exemple ; renseigner localement les identifiants OAuth, l’URL exacte et la clé de chiffrement. Ne jamais publier ce fichier. Conserver les paramètres de connexion existants du groupe.
6. Déclarer les callbacks BASE_URL/index.php?page=oauth_callback&provider=google et le même chemin avec provider=facebook dans les consoles respectives.

## Validation après intégration
- Administrateur : Détails accessible ; utilisateur ordinaire refusé.
- Sans 2FA : connexion normale. Après activation : code obligatoire à la connexion, avant accès au profil ; refus des codes incorrects ou réutilisés.
- Association Google/Facebook depuis Sécurité, puis reconnexion par le fournisseur ; deuxième facteur demandé si activé.

Les contrôles antérieurs sur la version de référence ont passé 40 vérifications de logique et 18 vérifications HTTP avec une base SQLite de test. Cela ne valide ni la vraie base Oracle du groupe ni les comptes Google/Facebook réels. Ces essais restent à réaliser sur la machine d’intégration. Ce paquet n’a pas été publié sur GitHub.

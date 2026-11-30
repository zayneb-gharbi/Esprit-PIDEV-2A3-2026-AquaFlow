# GestionEau — Authentification (MVC)

Fonctions : connexion (email + mot de passe), connexion avec Google, changer mot de passe,
mot de passe oublié (lien par email), emails de notification.

## Installation locale (WAMP + Oracle XE, comme le groupe)
1. Prérequis : Oracle XE, Oracle Instant Client et l'extension `pdo_oci` activée dans le `php.ini` de WAMP.
2. Ouvrir SQL Developer avec le compte Oracle du groupe (schéma `WEB`) et exécuter `sql/schema.sql` (F5).
3. Créer `config/database.local.php` (ignoré par Git) avec le mot de passe Oracle :
   `<?php return ['user' => 'WEB', 'pass' => 'mot_de_passe_oracle'];`
4. Dossier dans `C:\wamp64\www\GestionEau`.
5. Toujours utiliser `http://localhost/GestionEau/` (pas 127.0.0.1).

## Emails réels (Gmail)
1. Mot de passe d'application Google (validation en 2 étapes requise).
2. PHPMailer : soit `composer require phpmailer/phpmailer`, soit copier le dossier `src` de PHPMailer dans `lib/PHPMailer/src`.
3. Copier `config/mail.local.example.php` en `config/mail.local.php` et le remplir.

## Connexion avec Google
1. Créer un identifiant OAuth (type « Application Web ») dans Google Cloud Console.
2. URI de redirection autorisée : `http://localhost/GestionEau/index.php?action=google_callback`
3. Copier `config/google.local.example.php` en `config/google.local.php` et mettre Client ID / Secret.

`database.local.php`, `mail.local.php` et `google.local.php` sont ignorés par Git : ne jamais les publier.

## Routes
login · google_login · google_callback · logout · forgot_password · reset_password&token=… · change_password · dashboard · admin

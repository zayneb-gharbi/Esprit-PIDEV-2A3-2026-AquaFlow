<?php
/**
 * Configuration + connexion PDO (singleton).
 * Adaptez les constantes à VOTRE base (WAMP / MySQL).
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'aquaflow');          // <- nom de votre base
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', 'index.php');         // routage par ?page=...

/* ---- Table des utilisateurs EXISTANTE (le plombier = un utilisateur de rôle plombier) ---- */
define('USER_TABLE',   'utilisateur');   // <- nom réel de votre table
define('USER_ID',      'id');            // <- clé primaire
define('USER_NOM',     'nom');
define('USER_PRENOM',  'prenom');
define('USER_EMAIL',   'email');
define('USER_ROLE',    'role');          // colonne du rôle
define('ROLE_PLOMBIER','plombier');      // valeur du rôle plombier
define('ROLE_ADMIN',   'administrateur');

/* ---- Règles métiers (valeurs paramétrables) ---- */
define('MAX_ZONES_PAR_PLOMBIER', 3);     // un plombier ne peut pas avoir plus de 3 zones actives

/* ---- Authentification : mettre true une fois branché sur votre login ($_SESSION['user']) ---- */
define('AUTH_ENABLED', false);

class Database
{
    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }
}

<?php
/**
 * config/database.php
 * Connexion PDO sécurisée (Singleton) — base Oracle XE via PDO_OCI, comme le reste du groupe.
 * Nécessite l'extension pdo_oci + Oracle Instant Client (WAMP).
 *
 * Les identifiants peuvent être mis dans config/database.local.php (ignoré par Git) :
 *   <?php return ['host' => '127.0.0.1', 'port' => '1521', 'service' => 'XE', 'user' => 'WEB', 'pass' => '...'];
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            // mêmes valeurs par défaut que le projet du groupe (schéma WEB sur Oracle XE local)
            $db = [
                'host'    => '127.0.0.1',
                'port'    => '1521',
                'service' => 'XE',
                'user'    => 'WEB',
                'pass'    => '',          // mot de passe Oracle : le mettre dans database.local.php
            ];
            $localFile = __DIR__ . '/database.local.php';
            if (is_file($localFile)) {
                $local = require $localFile;
                if (is_array($local)) {
                    $db = array_merge($db, $local);
                }
            }

            try {
                self::$pdo = new PDO(
                    "oci:dbname=//{$db['host']}:{$db['port']}/{$db['service']};charset=AL32UTF8",
                    $db['user'],
                    $db['pass'],
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        // Oracle renvoie les noms de colonnes en MAJUSCULES : on force les minuscules
                        PDO::ATTR_CASE => PDO::CASE_LOWER,
                    ]
                );
                // format de date unique en lecture / écriture
                self::$pdo->exec(
                    "ALTER SESSION SET NLS_DATE_FORMAT = 'YYYY-MM-DD HH24:MI:SS'
                                       NLS_TIMESTAMP_FORMAT = 'YYYY-MM-DD HH24:MI:SS'"
                );
            } catch (Exception $e) {
                error_log('Connexion Oracle impossible : ' . $e->getMessage());
                die('Erreur de connexion à la base de données.');
            }
        }
        return self::$pdo;
    }
}

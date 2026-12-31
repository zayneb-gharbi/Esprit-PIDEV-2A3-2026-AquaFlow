<?php
namespace App\Models;

use PDO;
use PDOException;

class Model
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            $config = require dirname(__DIR__, 2) . '/config/config.php';
            $db = $config['db'];
            date_default_timezone_set($config['app']['timezone']);
            $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset={$db['charset']}";
            try {
                self::$pdo = new PDO($dsn, $db['user'], $db['pass'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_FOUND_ROWS => true,
                ]);
                $timezone = self::$pdo->prepare('SET time_zone = :timezone');
                $timezone->execute(['timezone' => date('P')]);
            } catch (PDOException $e) {
                self::$pdo = null;
                error_log('AquaFlow MySQL : ' . $e->getMessage());
                http_response_code(503);
                exit('Connexion MySQL impossible. Verifiez que MySQL est demarre dans XAMPP, que la base aquaflow est importee et que config/config.php est correct.');
            }
        }
        return self::$pdo;
    }
}

<?php
/**
 * Point d'entrée (routage ?page=...&action=...).
 * Si vous avez déjà un index.php, copiez seulement le tableau $routes et les require.
 */
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

foreach (['Zone', 'AffectationZone'] as $m) { require_once __DIR__ . "/app/Models/$m.php"; }
foreach (['BaseController', 'ZoneController', 'AffectationController', 'FrontController'] as $c) {
    require_once __DIR__ . "/app/Controllers/$c.php";
}

// page => [Contrôleur, [actions autorisées]]
$routes = [
    'admin-zones'        => ['ZoneController',        ['index','show','create','store','edit','update','delete']],
    'admin-affectations' => ['AffectationController', ['index','create','store','edit','update','delete','terminer']],
    'zones'              => ['FrontController',       ['zones']],
    'mes-affectations'   => ['FrontController',       ['mesAffectations']],
];

$page   = $_GET['page']   ?? 'admin-zones';
$action = $_GET['action'] ?? null;

if (!isset($routes[$page])) { http_response_code(404); exit('Page introuvable.'); }
[$class, $allowed] = $routes[$page];
$action = $action ?: $allowed[0];
if (!in_array($action, $allowed, true)) { http_response_code(404); exit('Action introuvable.'); }

try {
    (new $class())->$action();
} catch (PDOException $ex) {
    http_response_code(500);
    exit('Erreur base de données : ' . e($ex->getMessage()));
}

<?php
namespace App\Controllers;

/** Routeur MVC : résout le contrôleur et l'action après validation de la route. */
final class Router
{
    public static function dispatch(string $controllerName, string $action = 'index'): void
    {
        $class = __NAMESPACE__ . '\\' . $controllerName;
        if (!class_exists($class)) {
            self::notFound();
        }

        $controller = new $class();
        if (!is_callable([$controller, $action])) {
            self::notFound();
        }

        $controller->{$action}();
    }

    private static function notFound(): never
    {
        http_response_code(404);
        require dirname(__DIR__, 2) . '/app/Views/frontend/pages/404.php';
        exit;
    }
}

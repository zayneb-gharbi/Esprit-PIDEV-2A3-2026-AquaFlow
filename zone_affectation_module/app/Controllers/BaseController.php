<?php
/** Contrôleur de base : contrôle d'accès, rendu des vues, lecture sécurisée des entrées. */
abstract class BaseController
{
    /** Rôles autorisés (vide = tout utilisateur). Actif seulement si AUTH_ENABLED = true. */
    protected array $roles = [];
    protected string $space = 'backoffice';

    public function __construct()
    {
        if (AUTH_ENABLED && $this->roles) {
            $role = $_SESSION['user']['role'] ?? null;
            if (!in_array($role, $this->roles, true)) {
                http_response_code(403);
                exit('Accès refusé.');
            }
        }
    }

    protected function render(string $view, array $data = []): void
    {
        extract($data);
        $flashes = flash();
        $base = __DIR__ . '/../Views/' . $this->space . '/';
        require $base . 'layout/header.php';
        require $base . $view . '.php';
        require $base . 'layout/footer.php';
    }

    protected function post(string $k): string { return trim((string)($_POST[$k] ?? '')); }
    protected function get(string $k): string  { return trim((string)($_GET[$k] ?? '')); }

    protected function mustBePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
        csrf_check();
    }
}

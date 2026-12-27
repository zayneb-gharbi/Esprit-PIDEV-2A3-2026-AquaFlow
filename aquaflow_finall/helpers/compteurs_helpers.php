<?php
/**
 * Helpers du module Compteurs / Relevés.
 * Les pages du module sont rendues dans le layout MVC principal (frontend/backend).
 */
use App\Models\Model;

function af_db(): \PDO { return Model::getConnexion(); }

function af_url(string $action, array $params = []): string
{
    $map = [
        'statistics' => 'compteurs-stats', 'compteurs-stats' => 'compteurs-stats',
        'compteurs' => 'compteurs', 'compteur-form' => 'compteur-form',
        'compteur-save' => 'compteur-save', 'compteur-delete' => 'compteur-delete',
        'export-compteurs' => 'export-compteurs', 'releves' => 'releves',
        'releve-form' => 'releve-form', 'releve-save' => 'releve-save',
        'releve-delete' => 'releve-delete', 'export-releves' => 'export-releves',
        'signin' => 'signin', 'logout' => 'logout',
    ];
    return 'index.php?' . http_build_query(array_merge(['page' => $map[$action] ?? $action], $params));
}

function af_go(string $page, array $params = []): never
{
    header('Location: ' . af_url($page, $params));
    exit;
}

function af_flash(string $type, string $message): void
{
    $_SESSION['af_flash'] = ['type' => $type, 'message' => $message];
}

function af_csrf(): string
{
    if (empty($_SESSION['af_csrf'])) $_SESSION['af_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['af_csrf'];
}

function af_check_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['af_csrf'] ?? '', $_POST['af_csrf'] ?? '')) {
        http_response_code(419);
        exit('Jeton invalide. Rechargez la page.');
    }
}

function af_login_required(): void
{
    if (empty($_SESSION['id_user'])) af_go('signin');
}

function af_compteurs_access_required(): void
{
    af_login_required();
    if (!in_array($_SESSION['role'] ?? '', ['A', 'C'], true)) {
        http_response_code(403);
        require dirname(__DIR__) . '/app/Views/frontend/pages/403.php';
        exit;
    }
}

function af_is_admin(): bool { return ($_SESSION['role'] ?? '') === 'A'; }
function af_current_user_id(): ?int { return !empty($_SESSION['id_user']) ? (int) $_SESSION['id_user'] : null; }

function af_render(string $view, array $data = []): void
{
    $projectRoot = dirname(__DIR__);
    $viewFile = $projectRoot . '/app/Views/frontend/' . $view . '.php';
    if (!is_file($viewFile)) {
        http_response_code(500);
        error_log('Vue Compteurs introuvable : ' . $viewFile);
        echo 'Une erreur est survenue lors de l’affichage de cette page.';
        return;
    }

    extract($data, EXTR_SKIP);
    ob_start();
    require $viewFile;
    $content = (string) ob_get_clean();

    $title = isset($pageTitle) ? (string) $pageTitle : 'AquaFlow';
    $currentPage = match (true) {
        str_starts_with($view, 'compteurs/') => 'compteurs',
        str_starts_with($view, 'releves/') => 'releves',
        str_starts_with($view, 'dashboard/') => 'compteurs-stats',
        default => 'dashboard',
    };
    $route = $currentPage;
    $office = af_is_admin() ? 'backend' : 'frontend';
    $withNav = true;
    $isCompteursModule = true;
    $extraScripts = '';
    $navPendingCount = 0;

    if ($office === 'backend') {
        require_once $projectRoot . '/app/Controllers/UtilisateurC.php';
        try {
            $navPendingCount = count((new \App\Controllers\UtilisateurC())->getUtilisateursEnAttente());
        } catch (\Throwable $exception) {
            $navPendingCount = 0;
        }
    }

    $flash = $_SESSION['af_flash'] ?? null;
    unset($_SESSION['af_flash']);
    if (is_array($flash) && isset($flash['message'])) {
        $flashType = in_array(($flash['type'] ?? ''), ['success', 'error', 'warning'], true) ? $flash['type'] : 'success';
        $content = '<div class="flash ' . e($flashType) . '" role="status">' . e((string) $flash['message']) . '</div>' . $content;
    }

    require $projectRoot . '/app/Views/' . $office . '/layout.php';
}

if (!function_exists('valid_date')) {
    function valid_date(string $value): bool
    {
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}

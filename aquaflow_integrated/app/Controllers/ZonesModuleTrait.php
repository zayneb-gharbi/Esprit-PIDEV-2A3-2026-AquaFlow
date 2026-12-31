<?php
namespace App\Controllers;

/** Lecture des entrées et contrôle POST + CSRF du module Zones. */
trait ZonesModuleTrait
{
    protected function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
    protected function get(string $k): string  { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }

    protected function mustBePost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode non autorisée.'); }
        if (!verifyCsrf($_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Requête invalide. Rechargez la page.'); }
    }

    protected function view(string $view, array $data): void
    {
        $data['title'] = ($data['pageTitle'] ?? 'Zones') . ' | AquaFlow';
        $data['flash'] = takeFlash();
        $this->render(str_replace('/', '_', $view), $data, 'zones_scripts');
    }
}

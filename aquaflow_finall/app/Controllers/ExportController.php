<?php
namespace App\Controllers;

use App\Models\Model;
use PDO;

require_once __DIR__ . '/../Models/Model.php';
require_once __DIR__ . '/ExcelExport.php';

class ExportController
{
    public function index(): void
    {
        requireLogin();
        if (($_SESSION['role'] ?? '') !== 'A') {
            http_response_code(403);
            exit('Accès interdit.');
        }

        $role = $_GET['role'] ?? 'P';
        if (!in_array($role, ['P', 'C'], true)) {
            http_response_code(400);
            exit('Type d’export invalide.');
        }

        $db = Model::getConnexion();
        $stmt = $db->prepare(
            'SELECT id_user, nom, prenom, email, telephone, statut, date_creation
             FROM utilisateur WHERE role = :role ORDER BY nom, prenom'
        );
        $stmt->execute(['role' => $role]);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $label = $role === 'P' ? 'plombiers' : 'citoyens';

        try {
            $export = new ExcelExport();
            $fichier = $export->creer($users, $role === 'P' ? 'Plombiers' : 'Citoyens');
        } catch (\RuntimeException $erreur) {
            http_response_code(503);
            header('Content-Type: text/plain; charset=UTF-8');
            exit($erreur->getMessage());
        }

        try {
            while (ob_get_level()) ob_end_clean();
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="AquaFlow_liste_' . $label . '.xlsx"');
            header('Content-Length: ' . filesize($fichier));
            header('Cache-Control: private, no-store');
            readfile($fichier);
        } finally {
            unlink($fichier);
        }
        exit;
    }
}

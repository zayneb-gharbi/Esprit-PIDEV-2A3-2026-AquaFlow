<?php
// Installation rapide (développement, accès local uniquement) : crée la base à partir de sql/schema.sql
// À SUPPRIMER avant le rendu final.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Accès local uniquement.'); }
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../config/database.php';

$msg = ''; $ok = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(__DIR__ . '/../sql/schema.sql'));
        $n = 0;
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) { $pdo->exec($stmt); $n++; }
        $msg = "Base « " . DB_NAME . " » installée ($n requêtes exécutées).";
        $ok = true;
    } catch (Throwable $ex) {
        $msg = 'Erreur : ' . $ex->getMessage();
    }
}
?><!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><title>Installation — AquaFlow</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="authpage"><main class="authcard">
  <div class="brand dark">NOVA<small>VILLE &amp; EAU</small></div>
  <h1>Installation de la base</h1>
  <?php if ($msg): ?><div class="alert <?= $ok ? 'ok' : 'err' ?>"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($ok): ?>
    <p><a class="btn full" href="index.php">Ouvrir le front office</a></p>
    <p><a class="btn ghost full" href="admin.php">Ouvrir le back office</a></p>
  <?php else: ?>
    <p>Crée (ou réinitialise) la base <b><?= e(DB_NAME) ?></b> avec les tables et les données de test. MySQL doit être démarré.</p>
    <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><button class="btn full">Installer / réinitialiser la base</button></form>
  <?php endif; ?>
</main></body></html>

<?php
// Menu de la console admin (adaptez les ?page=... aux pages déjà existantes de votre projet)
$menu = [
    'PILOTAGE' => [
        ['dashboard',  'Tableau de bord', 'dash',  'index.php?page=dashboard'],
        ['stats',      'Statistiques',    'stats', 'index.php?page=statistiques'],
    ],
    'GESTION' => [
        ['citoyens',     'Citoyens',     'user',  'index.php?page=citoyens'],
        ['plombiers',    'Plombiers',    'tool',  'index.php?page=plombiers'],
        ['zones',        'Zones',        'pin',   url('admin-zones')],
        ['affectations', 'Affectations', 'link',  url('admin-affectations')],
        ['approbations', 'Approbations', 'check', 'index.php?page=approbations'],
    ],
    'JOURNAL' => [
        ['historique',     'Historique global', 'hist', 'index.php?page=historique'],
        ['mon-historique', 'Mon historique',    'hist', 'index.php?page=mon-historique'],
    ],
    'COMPTE' => [
        ['profil',  'Mon profil',  'id',  'index.php?page=profil'],
    ],
];
$u = $_SESSION['user'] ?? ['nom' => 'Administrateur'];
$initiales = strtoupper(mb_substr($u['nom'] ?? 'A', 0, 2, 'UTF-8'));
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Administration') ?> · Aqua Flow</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/nova.css">
</head>
<body>
<div class="shell">
  <aside class="side">
    <div class="brand"><b>NOVA</b><small>VILLE &amp; EAU</small></div>
    <span class="chip-admin">CONSOLE ADMIN</span>
    <nav>
      <?php foreach ($menu as $section => $items): ?>
        <div class="nav-title"><?= e($section) ?></div>
        <?php foreach ($items as [$key, $label, $ico, $href]): ?>
          <a class="nav-link<?= ($active ?? '') === $key ? ' on' : '' ?>" href="<?= e($href) ?>"><?= icon($ico) ?><span><?= e($label) ?></span></a>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <a class="nav-link out" href="index.php?page=logout"><?= icon('out') ?><span>Déconnexion</span></a>
    </nav>
  </aside>

  <div class="main">
    <header class="top">
      <div class="crumb">Administration / <b><?= e($pageTitle ?? '') ?></b></div>
      <div class="top-right">
        <span class="date"><?= e(date_fr()) ?></span>
        <button class="bell" type="button" aria-label="Notifications"><?= icon('bell') ?></button>
        <div class="me"><span class="avatar"><?= e($initiales) ?></span>
          <span><strong><?= e($u['nom'] ?? '') ?></strong><em>Administrateur</em></span></div>
      </div>
    </header>

    <main class="content">
      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
      <?php endforeach; ?>

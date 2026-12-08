<?php
$menu = [
    ['home',            'Accueil',               'home', 'index.php?page=accueil'],
    ['zones',           'Zones d\'intervention', 'pin',  url('zones')],
    ['mes-affectations','Mes zones (plombier)',  'tool', url('mes-affectations')],
];
$u = $_SESSION['user'] ?? ['nom' => 'Visiteur'];
$initiales = strtoupper(mb_substr($u['nom'] ?? 'V', 0, 2, 'UTF-8'));
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Aqua Flow') ?> · Aqua Flow</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/nova.css">
</head>
<body>
<div class="shell">
  <aside class="side">
    <div class="brand"><b>NOVA</b><small>VILLE &amp; EAU</small></div>
    <span class="chip-admin">ESPACE CITOYEN</span>
    <nav>
      <div class="nav-title">NAVIGATION</div>
      <?php foreach ($menu as [$key, $label, $ico, $href]): ?>
        <a class="nav-link<?= ($active ?? '') === $key ? ' on' : '' ?>" href="<?= e($href) ?>"><?= icon($ico) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
      <a class="nav-link out" href="index.php?page=logout"><?= icon('out') ?><span>Déconnexion</span></a>
    </nav>
  </aside>
  <div class="main">
    <header class="top">
      <div class="crumb">Espace citoyen / <b><?= e($pageTitle ?? '') ?></b></div>
      <div class="top-right">
        <span class="date"><?= e(date_fr()) ?></span>
        <div class="me"><span class="avatar"><?= e($initiales) ?></span><span><strong><?= e($u['nom'] ?? '') ?></strong></span></div>
      </div>
    </header>
    <main class="content">
      <?php foreach ($flashes as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>

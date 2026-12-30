<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre ?? 'AquaFlow') ?> — Administration NOVA</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php
$u = Auth::user(); $cc = $_GET['c'] ?? 'evenement'; $admin = Auth::estAdmin();
$att = (int)($GLOBALS['nb_attente'] ?? 0); $aa = $_GET['a'] ?? 'index';
?>
<aside class="sidebar">
  <div class="brand">NOVA<small>VILLE &amp; EAU</small></div>
  <span class="pill"><?= $admin ? 'CONSOLE ADMIN' : 'ESPACE PLOMBIER' ?></span>
  <nav>
    <p class="nav-title">GESTION</p>
    <a href="admin.php?c=evenement" class="<?= $cc === 'evenement' && $aa !== 'calendrier' && ($_GET['statut'] ?? '') !== 'en_attente' ? 'active' : '' ?>"><?= icone('calendrier') ?> Événements</a>
    <a href="admin.php?c=evenement&a=calendrier" class="<?= $cc === 'evenement' && $aa === 'calendrier' ? 'active' : '' ?>"><?= icone('agenda') ?> Calendrier</a>
    <a href="admin.php?c=ressource" class="<?= $cc === 'ressource' ? 'active' : '' ?>"><?= icone('ressources') ?> <?= $admin ? 'Gestion des ressources' : 'Ressources' ?></a>
    <?php if ($admin): ?><a href="admin.php?c=participation" class="<?= $cc === 'participation' ? 'active' : '' ?>"><?= icone('participants') ?> Participants</a><?php endif; ?>
  </nav>
</aside>
<div class="main">
  <header class="topbar">
    <div class="crumb">Administration <?= icone('chevron') ?> <b><?= e($titre ?? '') ?></b></div>
    <div class="topright">
      <span class="date"><?= icone('calendrier') ?> <?= e(date_fr()) ?></span>
      <div class="user"><span class="avatar"><?= e(initiales($u['prenom'], $u['nom'])) ?></span>
        <div><b><?= e($u['prenom'] . ' ' . $u['nom']) ?></b><small class="role"><?= $admin ? 'Administrateur' : 'Plombier' ?></small></div></div>
    </div>
  </header>
  <div class="page">
    <?php if ($f = flash()): ?><div class="alert <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
    <?= $content ?>
  </div>
  <footer class="foot">© <?= date('Y') ?> AQUA FLOW · Économiser l'eau, sécuriser demain.</footer>
</div>
<script src="assets/validate.js" defer></script>
</body>
</html>

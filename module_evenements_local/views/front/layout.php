<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre ?? 'Événements') ?> — NOVA Ville &amp; Eau</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="front">
<?php
$pt = $GLOBALS['participant'] ?? null; $cur = $_GET['a'] ?? 'home';
// Module courant : « ressources » ou « evenements » (les deux modules ont chacun leur entrée de menu)
$sec = $section ?? 'evenements';
?>
<aside class="sidebar">
  <div class="brand">NOVA<small>VILLE &amp; EAU</small></div>
  <span class="pill">ESPACE CITOYEN</span>
  <nav>
    <p class="nav-title">NAVIGATION</p>
    <a href="index.php" class="<?= $sec === 'evenements' && in_array($cur, ['home', 'show', 'participer'], true) ? 'active' : '' ?>"><?= icone('calendrier') ?> Événements</a>
    <a href="index.php?a=calendrier" class="<?= $cur === 'calendrier' ? 'active' : '' ?>"><?= icone('agenda') ?> Calendrier</a>
    <a href="index.php?a=ressources" class="<?= $sec === 'ressources' ? 'active' : '' ?>"><?= icone('ressources') ?> Ressources</a>
<?php if (Auth::estPlombier()): ?>
    <a href="index.php?a=propositions" class="<?= $cur === 'propositions' ? 'active' : '' ?>"><?= icone('agenda') ?> Mes propositions</a>
<?php endif; ?>
    <a href="index.php?a=mes" class="<?= $cur === 'mes' ? 'active' : '' ?>"><?= icone('billet') ?> Mes événements</a>
  </nav>
</aside>
<div class="main">
  <header class="topbar">
    <div class="crumb">Espace citoyen <?= icone('chevron') ?> <?php if (!empty($crumb)): ?><a href="index.php"><?= $sec === 'ressources' ? 'Ressources' : 'Événements' ?></a> <?= icone('chevron') ?> <b><?= e($crumb) ?></b><?php else: ?><b><?= e($titre ?? 'Événements') ?></b><?php endif; ?></div>
    <div class="topright">
      <span class="date"><?= icone('calendrier') ?> <?= e(date_fr()) ?></span>
      <?php if ($pt): ?><div class="user"><span class="avatar"><?= e(initiales($pt['prenom'], $pt['nom'])) ?></span>
        <div><b><?= e($pt['prenom'] . ' ' . $pt['nom']) ?></b><small class="role">Participant</small></div></div>
      <?php else: ?><div class="user"><span class="avatar">VI</span><div><b>Visiteur</b></div></div><?php endif; ?>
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

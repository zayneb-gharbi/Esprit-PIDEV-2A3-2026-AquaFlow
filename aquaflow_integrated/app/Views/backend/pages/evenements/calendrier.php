<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="head">
  <div>
    <p class="eyebrow">ESPACE ADMINISTRATEUR</p>
    <h1>Calendrier</h1>
    <p class="sub">Visualisez tous les événements du mois, d'un seul coup d'œil.</p>
  </div>
  <a class="btn" href="index.php?page=admin-evenement-form">+ Nouvel événement</a>
</div>
<div class="panel">
<?php $base = 'index.php?page=admin-evenements-calendrier'; $lien = 'index.php?page=admin-evenement&id=%d'; $legendeAttente = true;
require __DIR__ . '/../../../frontend/pages/evenements/_calendrier.php'; ?>
</div>
</div>

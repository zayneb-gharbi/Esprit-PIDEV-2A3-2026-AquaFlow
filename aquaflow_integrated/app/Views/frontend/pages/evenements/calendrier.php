<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="head">
  <div>
    <p class="eyebrow"><?= espace_libelle() ?></p>
    <h1>Calendrier</h1>
    <p class="sub">Repérez les événements du mois et cliquez pour voir les détails ou vous inscrire.</p>
  </div>
</div>
<div class="panel">
<?php $base = 'index.php?page=evenements-calendrier'; $lien = 'index.php?page=evenement&id=%d'; $legendeAttente = false;
require __DIR__ . '/_calendrier.php'; ?>
</div>
</div>

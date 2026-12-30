<div class="head">
  <div>
    <p class="eyebrow"><?= Auth::estAdmin() ? 'ESPACE ADMINISTRATEUR' : 'ESPACE PLOMBIER' ?></p>
    <h1>Calendrier</h1>
    <p class="sub">Visualisez tous les événements du mois, d'un seul coup d'œil.</p>
  </div>
  <a class="btn" href="admin.php?c=evenement&a=create"><?= Auth::estAdmin() ? '+ Nouvel événement' : '+ Proposer un événement' ?></a>
</div>
<div class="panel">
<?php $base = 'admin.php?c=evenement&a=calendrier'; $lien = 'admin.php?c=evenement&a=show&id=%d'; $legendeAttente = true;
require __DIR__ . '/../_calendrier.php'; ?>
</div>

<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="head"><div><h1>Mes propositions</h1><p class="sub">Modifiables tant qu'elles sont en attente.</p></div>
  <a class="btn" href="index.php?page=evenement-proposer">+ Proposer un événement</a></div>
<?php foreach ($rows as $r): $attente = $r['statut'] === 'en_attente'; ?>
<section class="panel">
  <h2><?= e($r['titre']) ?> <span class="badge <?= e($r['statut']) ?>"><?= e(\App\Models\Evenement::STATUTS[$r['statut']]) ?></span></h2>
  <p><?= e($r['lieu']) ?> · <?= e(date('d/m/Y H:i', strtotime($r['date_debut']))) ?> · <?= (int)$r['capacite_max'] ?> places</p>
  <?php foreach ($r['ressources'] as $x): ?>
    <div class="row"><span><?= e($x['nom']) ?> × <?= (int)$x['quantite'] ?> (<?= e(\App\Models\RessourceEvenement::TYPES[$x['type']]) ?>)</span>
    <?php if ($attente): ?>
      <a class="btn sm ghost" href="index.php?page=evenement-ressource&evenement_id=<?= (int)$r['id'] ?>&id=<?= (int)$x['id'] ?>">Modifier</a>
      <form method="post" action="index.php?page=evenement-ressource-supprimer&id=<?= (int)$x['id'] ?>" onsubmit="return confirm('Supprimer cette ressource ?')"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><button class="btn sm ghost dangerline">Supprimer</button></form>
    <?php endif; ?></div>
  <?php endforeach; ?>
  <?php if ($attente): ?>
    <div class="row"><a class="btn sm" href="index.php?page=evenement-ressource&evenement_id=<?= (int)$r['id'] ?>">+ Ressource</a>
      <a class="btn sm ghost" href="index.php?page=evenement-proposer&id=<?= (int)$r['id'] ?>">Modifier l'événement</a>
      <form method="post" action="index.php?page=evenement-supprimer&id=<?= (int)$r['id'] ?>" onsubmit="return confirm('Supprimer cette proposition ?')"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><button class="btn sm ghost dangerline">Supprimer</button></form></div>
  <?php endif; ?>
</section>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="empty">Aucune proposition.</p><?php endif; ?>
</div>

<div class="head">
  <div>
    <p class="eyebrow">ESPACE CITOYEN</p>
    <h1>Événements</h1>
    <p class="sub">Consultez les événements organisés par la SONEDE, voyez les détails et inscrivez-vous.</p>
  </div>
<?php if (Auth::estPlombier()): ?>
  <a class="btn" href="index.php?a=proposer">+ Proposer un événement</a>
<?php endif; ?>
  <a class="btn ghost" href="index.php?a=calendrier"><?= icone('agenda') ?> Voir le calendrier</a>
</div>
<form class="pills" method="get">
  <a href="index.php?q=<?= urlencode($q) ?>" class="<?= $ph === '' ? 'on' : '' ?>">Tous</a>
  <?php foreach (['en_cours', 'planifie', 'termine', 'annule'] as $k): ?>
    <a href="index.php?phase=<?= $k ?>&q=<?= urlencode($q) ?>" class="<?= $ph === $k ? 'on' : '' ?>"><?= e(PHASES[$k]) ?></a>
  <?php endforeach; ?>
  <input type="hidden" name="phase" value="<?= e($ph) ?>">
  <label class="search"><?= icone('recherche') ?><input type="text" name="q" placeholder="Rechercher un événement ou un lieu" value="<?= e($q) ?>"></label>
  <button class="btn dark"><?= icone('filtre') ?> Filtrer</button>
</form>
<div class="fcards">
<?php foreach ($rows as $r) require __DIR__ . '/_carte.php'; ?>
<?php if (!$rows): ?><p class="empty">Aucun événement trouvé.</p><?php endif; ?>
</div>

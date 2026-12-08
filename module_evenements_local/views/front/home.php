<p class="eyebrow">ESPACE CITOYEN</p>
<h1>Événements</h1>
<p class="sub">Consultez les événements organisés par la SONEDE, voyez les détails et inscrivez-vous.</p>
<div class="hstats">
  <span class="hs live"><i class="dot"></i><b><?= (int)($count['en_cours'] ?? 0) ?></b> en cours</span>
  <span class="hs"><b><?= (int)($count['planifie'] ?? 0) ?></b> à venir</span>
  <span class="hs"><b><?= (int)($count['termine'] ?? 0) ?></b> terminés</span>
  <span class="hs"><b><?= (int)($count['annule'] ?? 0) ?></b> annulés</span>
</div>
<form class="pills" method="get">
  <a href="index.php?q=<?= urlencode($q) ?>" class="<?= $ph === '' ? 'on' : '' ?>">Tous</a>
  <?php foreach (['en_cours', 'planifie', 'termine', 'annule'] as $k): ?>
    <a href="index.php?phase=<?= $k ?>&q=<?= urlencode($q) ?>" class="<?= $ph === $k ? 'on' : '' ?>"><?= e(PHASES[$k]) ?></a>
  <?php endforeach; ?>
  <input type="hidden" name="phase" value="<?= e($ph) ?>">
  <input type="text" name="q" placeholder="Rechercher un événement ou un lieu" value="<?= e($q) ?>">
  <button class="btn ghost sm">Filtrer</button>
</form>
<div class="fcards">
<?php foreach ($rows as $r) require __DIR__ . '/_carte.php'; ?>
<?php if (!$rows): ?><p class="empty">Aucun événement trouvé.</p><?php endif; ?>
</div>

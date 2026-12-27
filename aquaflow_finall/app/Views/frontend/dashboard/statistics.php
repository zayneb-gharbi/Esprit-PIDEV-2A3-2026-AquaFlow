<?php
$pageTitle = 'Statistiques';
$monthNames = ['janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.'];
$trendLabels = [];
$trendValues = [];
foreach ($monthly as $row) {
    $monthNumber = (int)substr((string)$row['MOIS'], 5, 2);
    $year = substr((string)$row['MOIS'], 0, 4);
    $trendLabels[] = ($monthNames[$monthNumber - 1] ?? $row['MOIS']) . ' ' . $year;
    $trendValues[] = (float)$row['TOTAL'];
}
$governorateLabels = array_map(static fn($row) => (string)$row['GOUVERNORAT'], $byGovernorate);
$governorateValues = array_map(static fn($row) => (float)$row['TOTAL'], $byGovernorate);
$trendJson = json_encode(['labels'=>$trendLabels,'values'=>$trendValues], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$governorateJson = json_encode(['labels'=>$governorateLabels,'values'=>$governorateValues], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$statusLabelsMap = ['ACTIF'=>'Actifs', 'EN_PANNE'=>'En panne', 'REMPLACE'=>'Remplacés'];
$statusLabels = []; $statusValues = [];
foreach ($statusBreakdown as $row) { $statusLabels[] = $statusLabelsMap[$row['STATUT']] ?? (string)$row['STATUT']; $statusValues[] = (int)$row['TOTAL']; }
$statusJson = json_encode(['labels'=>$statusLabels,'values'=>$statusValues], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<div class="heading"><div><h2>Indicateurs de consommation</h2><p>Les résultats respectent votre profil et les filtres sélectionnés.</p></div></div>
<form class="filters stats-filters" method="get" action="index.php">
  <input type="hidden" name="page" value="compteurs-stats">
  <label>Du <input type="date" name="from" value="<?= e($filters['from'] ?? '') ?>"></label>
  <label>Au <input type="date" name="to" value="<?= e($filters['to'] ?? '') ?>"></label>
  <label>Gouvernorat <select name="ville"><option value="">Tous les gouvernorats</option><?php foreach ($governorates as $governorate): ?><option value="<?= e($governorate) ?>" <?= ($filters['ville'] ?? '') === $governorate ? 'selected' : '' ?>><?= e($governorate) ?></option><?php endforeach; ?></select></label>
  <button class="btn light filter-icon-btn" type="submit" title="Appliquer les filtres" aria-label="Appliquer les filtres"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18l-7 8v5l-4 3v-8L3 5Z"/></svg></button><a class="btn plain clear-icon-btn" href="<?= af_url('statistics') ?>" title="Effacer les filtres" aria-label="Effacer les filtres"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18l-7 8v5l-4 3v-8L3 5Z"/><path d="m17 2 5 5m0-5-5 5"/></svg></a>
</form>
<div class="metrics statistics-metrics">
  <article><small>Consommation totale</small><strong><?= number_format((float)$summary['TOTAL'], 2, ',', ' ') ?> <small>m³</small></strong></article>
  <article><small>Consommation moyenne par relevé</small><strong><?= number_format((float)$summary['MOYENNE'], 2, ',', ' ') ?> <small>m³</small></strong></article>
  <article><small>Relevés pris en compte</small><strong><?= (int)$summary['NB_RELEVES'] ?></strong></article>
  <?php if ($citizenCount !== null): ?><article><small><?= !empty($filters['ville']) ? 'Citoyens associés au gouvernorat' : 'Nombre total de citoyens' ?></small><strong><?= (int)$citizenCount ?></strong></article><?php endif; ?>
</div>
<div class="chart-grid">
  <section class="chartbox"><div class="chart-heading"><h2>Évolution mensuelle de la consommation</h2></div>
    <?php if ($trendValues): ?><canvas id="monthlyTrendChart" aria-label="Évolution mensuelle de la consommation"></canvas><script type="application/json" id="monthly-trend-data"><?= $trendJson ?></script><?php else: ?><p class="empty-chart">Aucune donnée de consommation pour cette période.</p><?php endif; ?>
  </section>
  <section class="chartbox"><div class="chart-heading"><h2>Consommation par gouvernorat</h2></div>
    <?php if ($governorateValues): ?><canvas id="governorateChart" aria-label="Consommation par gouvernorat"></canvas><script type="application/json" id="governorate-data"><?= $governorateJson ?></script><?php else: ?><p class="empty-chart">Aucune donnée de consommation par gouvernorat.</p><?php endif; ?>
  </section>
  <section class="chartbox"><div class="chart-heading"><h2>Répartition des compteurs par statut</h2></div>
    <?php if ($statusValues && array_sum($statusValues) > 0): ?><canvas id="meterStatusChart" aria-label="Répartition des compteurs par statut"></canvas><script type="application/json" id="meter-status-data"><?= $statusJson ?></script><?php else: ?><p class="empty-chart">Aucun compteur à afficher pour ces critères.</p><?php endif; ?>
  </section>
</div>
<p class="stats-note">Les compteurs en panne sont dénombrés à partir du statut « EN_PANNE ». Les relevés ne sont pas utilisés pour déduire une panne.</p>

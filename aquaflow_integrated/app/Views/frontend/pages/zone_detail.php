<div class="zn-module">
<?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php
$nb = count($plombiers);
$capacite = (int)$zone['capacite_max'];
?>
<div class="page-head">
  <div><p class="eyebrow">Zone <?= e($zone['code']) ?></p><h1><?= e($zone['nom']) ?></h1>
    <p class="muted">Gouvernorat : <?= e($zone['gouvernorat']) ?></p></div>
  <a class="btn btn-ghost" href="<?= e(zurl('zones', 'zones')) ?>">Retour aux zones</a>
</div>

<section class="kpis kpis-3">
  <div class="kpi"><span class="kpi-ico ok">P</span><div><small>Plombiers en service</small><strong><?= $nb ?> / <?= $capacite ?></strong></div></div>
  <div class="kpi"><span class="kpi-ico">+</span><div><small>Places disponibles</small><strong><?= max(0, $capacite - $nb) ?></strong></div></div>
  <div class="kpi"><span class="kpi-ico warn">!</span><div><small>Priorité</small><strong class="sm"><?= e(ucfirst($zone['priorite'])) ?></strong></div></div>
</section>

<div class="card">
  <h2>Quartiers et description</h2>
  <p class="muted"><?= $zone['description'] ? e($zone['description']) : 'Aucune description pour cette zone.' ?></p>
</div>

<div class="card">
  <h2>Plombiers de la zone</h2>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Plombier</th><th>Email</th><th>Depuis le</th><th>Jusqu'au</th></tr></thead>
    <tbody>
    <?php if (!$plombiers): ?><tr><td colspan="4" class="empty">Aucun plombier affecté pour le moment.</td></tr><?php endif; ?>
    <?php foreach ($plombiers as $p): ?>
      <tr>
        <td class="strong"><?= e($p['plombier_prenom'] . ' ' . $p['plombier_nom']) ?></td>
        <td><a href="mailto:<?= e($p['plombier_email']) ?>"><?= e($p['plombier_email']) ?></a></td>
        <td><?= e(fmt_date($p['date_debut'])) ?></td>
        <td><?= e(fmt_date($p['date_fin'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
</div>

<div class="zn-module">
<?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php $actifs = count(array_filter($affectations, fn($a) => $a['statut'] === 'active')); ?>
<div class="page-head">
  <div><p class="eyebrow">Zone <?= e($zone['code']) ?></p><h1><?= e($zone['nom']) ?></h1>
    <p class="muted"><?= e($zone['gouvernorat']) ?><?= $zone['description'] ? ' — ' . e($zone['description']) : '' ?></p></div>
  <div class="actions">
    <a class="btn btn-ghost" href="<?= e(zurl('admin-zones')) ?>">Retour</a>
    <a class="btn btn-ghost" href="<?= e(zurl('admin-zones', 'edit', ['id' => $zone['id_zone']])) ?>">Modifier</a>
    <a class="btn btn-primary" href="<?= e(zurl('admin-affectations', 'create', ['id_zone' => $zone['id_zone']])) ?>">+ Affecter un plombier</a>
  </div>
</div>

<section class="kpis kpis-3">
  <div class="kpi"><span class="kpi-ico ok">P</span><div><small>Plombiers actifs</small><strong><?= $actifs ?> / <?= (int)$zone['capacite_max'] ?></strong></div></div>
  <div class="kpi"><span class="kpi-ico">!</span><div><small>Priorité</small><strong class="sm"><?= e(ucfirst($zone['priorite'])) ?></strong></div></div>
  <div class="kpi"><span class="kpi-ico">S</span><div><small>Statut</small><strong class="sm"><?= $zone['statut'] === 'active' ? 'Active' : 'Inactive' ?></strong></div></div>
</section>

<div class="card">
  <h2>Plombiers de la zone</h2>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Plombier</th><th>Email</th><th>Début</th><th>Fin</th><th>Statut</th></tr></thead>
    <tbody>
    <?php if (!$affectations): ?><tr><td colspan="5" class="empty">Aucun plombier affecté à cette zone.</td></tr><?php endif; ?>
    <?php foreach ($affectations as $a): ?>
      <tr>
        <td class="strong"><?= e($a['plombier_prenom'] . ' ' . $a['plombier_nom']) ?></td>
        <td><?= e($a['plombier_email']) ?></td>
        <td><?= e(fmt_date($a['date_debut'])) ?></td>
        <td><?= e(fmt_date($a['date_fin'])) ?></td>
        <td><span class="badge b-<?= e($a['statut']) ?>"><?= e(ucfirst($a['statut'])) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
</div>

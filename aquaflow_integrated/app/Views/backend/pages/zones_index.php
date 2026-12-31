<div class="zn-module">
<?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="page-head">
  <div>
    <p class="eyebrow">Espace administrateur</p>
    <h1>Zones d'intervention</h1>
    <p class="muted">Organisez les zones géographiques et suivez la couverture par les plombiers.</p>
  </div>
  <a class="btn btn-primary" href="<?= e(zurl('admin-zones', 'create')) ?>">+ Nouvelle zone</a>
</div>

<section class="kpis">
  <div class="kpi"><span class="kpi-ico">Z</span><div><small>Total zones</small><strong><?= $stats['total'] ?></strong></div></div>
  <div class="kpi"><span class="kpi-ico ok">A</span><div><small>Zones actives</small><strong><?= $stats['actives'] ?></strong></div></div>
  <div class="kpi"><span class="kpi-ico ok">C</span><div><small>Zones couvertes</small><strong><?= $stats['couvertes'] ?></strong></div></div>
  <div class="kpi"><span class="kpi-ico warn">!</span><div><small>Sans plombier</small><strong><?= $stats['sans_plombier'] ?></strong></div></div>
  <div class="kpi"><span class="kpi-ico">P</span><div><small>Affectations actives</small><strong><?= $stats['affectations'] ?></strong></div></div>
</section>

<?php if ($alertes): ?>
<div class="card alert-card">
  <h2>Zones à couvrir en priorité</h2>
  <p class="muted">Ces zones actives n'ont aucun plombier affecté.</p>
  <div class="tags">
    <?php foreach ($alertes as $z): ?>
      <a class="tag tag-<?= e($z['priorite']) ?>" href="<?= e(zurl('admin-affectations', 'create', ['id_zone' => $z['id_zone']])) ?>">
        <?= e($z['nom']) ?> · priorité <?= e($z['priorite']) ?> — affecter
      </a>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <form class="filters" method="get" action="<?= e(BASE_URL) ?>">
    <input type="hidden" name="page" value="admin-zones">
    <input type="search" name="q" placeholder="Rechercher un nom ou un code" value="<?= e($filtres['q']) ?>">
    <select name="gouvernorat">
      <option value="">Tous les gouvernorats</option>
      <?php foreach (gouvernorats() as $g): ?>
        <option <?= $filtres['gouvernorat'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="statut">
      <option value="">Tous les statuts</option>
      <option value="active"   <?= $filtres['statut'] === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="inactive" <?= $filtres['statut'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
    </select>
    <button class="btn btn-ghost" type="submit">Filtrer</button>
  </form>

  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Zone</th><th>Gouvernorat</th><th>Priorité</th><th>Occupation</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$zones): ?>
      <tr><td colspan="6" class="empty">Aucune zone ne correspond. <a href="<?= e(zurl('admin-zones', 'create')) ?>">Créer une zone</a></td></tr>
    <?php endif; ?>
    <?php foreach ($zones as $z):
        $pct = $z['capacite_max'] > 0 ? min(100, round($z['nb_affectations'] * 100 / $z['capacite_max'])) : 0; ?>
      <tr>
        <td><a class="strong" href="<?= e(zurl('admin-zones', 'show', ['id' => $z['id_zone']])) ?>"><?= e($z['nom']) ?></a><br><small class="muted"><?= e($z['code']) ?></small></td>
        <td><?= e($z['gouvernorat']) ?></td>
        <td><span class="badge b-<?= e($z['priorite']) ?>"><?= e(ucfirst($z['priorite'])) ?></span></td>
        <td style="min-width:150px">
          <div class="bar"><i class="<?= $pct >= 100 ? 'full' : '' ?>" style="width:<?= $pct ?>%"></i></div>
          <small class="muted"><?= (int)$z['nb_affectations'] ?> / <?= (int)$z['capacite_max'] ?> plombiers</small>
        </td>
        <td><span class="badge b-<?= e($z['statut']) ?>"><?= $z['statut'] === 'active' ? 'Active' : 'Inactive' ?></span></td>
        <td class="r actions">
          <a class="btn btn-sm btn-ghost" href="<?= e(zurl('admin-zones', 'show', ['id' => $z['id_zone']])) ?>">Détails</a>
          <a class="btn btn-sm btn-ghost" href="<?= e(zurl('admin-zones', 'edit', ['id' => $z['id_zone']])) ?>">Modifier</a>
          <form method="post" action="<?= e(zurl('admin-zones', 'delete')) ?>" onsubmit="return confirm('Supprimer la zone « <?= e(addslashes($z['nom'])) ?> » ?');">
            <?= zn_csrf_field() ?><input type="hidden" name="id_zone" value="<?= (int)$z['id_zone'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
</div>

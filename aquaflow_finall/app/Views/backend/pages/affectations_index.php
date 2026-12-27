<div class="zn-module">
<?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="page-head">
  <div><p class="eyebrow">Espace administrateur</p><h1>Affectations des plombiers</h1>
    <p class="muted">Qui intervient dans quelle zone, et depuis quand.</p></div>
  <a class="btn btn-primary" href="<?= e(zurl('admin-affectations', 'create')) ?>">+ Nouvelle affectation</a>
</div>

<div class="card">
  <form class="filters" method="get" action="<?= e(BASE_URL) ?>">
    <input type="hidden" name="page" value="admin-affectations">
    <input type="search" name="q" placeholder="Plombier ou zone" value="<?= e($filtres['q']) ?>">
    <select name="id_zone">
      <option value="">Toutes les zones</option>
      <?php foreach ($zones as $z): ?><option value="<?= (int)$z['id_zone'] ?>" <?= (string)$filtres['id_zone'] === (string)$z['id_zone'] ? 'selected' : '' ?>><?= e($z['nom']) ?></option><?php endforeach; ?>
    </select>
    <select name="statut">
      <option value="">Tous les statuts</option>
      <?php foreach (['active' => 'Active', 'suspendue' => 'Suspendue', 'terminee' => 'Terminée'] as $v => $l): ?>
        <option value="<?= $v ?>" <?= $filtres['statut'] === $v ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-ghost" type="submit">Filtrer</button>
  </form>

  <div class="table-wrap"><table class="table">
    <thead><tr><th>Plombier</th><th>Zone</th><th>Début</th><th>Fin</th><th>Statut</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$affectations): ?><tr><td colspan="6" class="empty">Aucune affectation. <a href="<?= e(zurl('admin-affectations', 'create')) ?>">Affecter un plombier</a></td></tr><?php endif; ?>
    <?php foreach ($affectations as $a): ?>
      <tr>
        <td><span class="strong"><?= e($a['plombier_prenom'] . ' ' . $a['plombier_nom']) ?></span><br><small class="muted"><?= e($a['plombier_email']) ?></small></td>
        <td><a href="<?= e(zurl('admin-zones', 'show', ['id' => $a['id_zone']])) ?>"><?= e($a['zone_nom']) ?></a><br><small class="muted"><?= e($a['zone_code']) ?> · <?= e($a['zone_gouvernorat']) ?></small></td>
        <td><?= e(fmt_date($a['date_debut'])) ?></td>
        <td><?= e(fmt_date($a['date_fin'])) ?></td>
        <td><span class="badge b-<?= e($a['statut']) ?>"><?= e(ucfirst($a['statut'])) ?></span></td>
        <td class="r actions">
          <a class="btn btn-sm btn-ghost" href="<?= e(zurl('admin-affectations', 'edit', ['id' => $a['id_affectation']])) ?>">Modifier</a>
          <?php if ($a['statut'] !== 'terminee'): ?>
          <form method="post" action="<?= e(zurl('admin-affectations', 'terminer')) ?>" onsubmit="return confirm('Terminer cette affectation aujourd\'hui ?');">
            <?= zn_csrf_field() ?><input type="hidden" name="id_affectation" value="<?= (int)$a['id_affectation'] ?>">
            <button class="btn btn-sm btn-ghost" type="submit">Terminer</button>
          </form>
          <?php endif; ?>
          <form method="post" action="<?= e(zurl('admin-affectations', 'delete')) ?>" onsubmit="return confirm('Supprimer définitivement cette affectation ?');">
            <?= zn_csrf_field() ?><input type="hidden" name="id_affectation" value="<?= (int)$a['id_affectation'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
</div>

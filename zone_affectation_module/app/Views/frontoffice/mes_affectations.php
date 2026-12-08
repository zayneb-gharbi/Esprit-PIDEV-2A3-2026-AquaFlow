<div class="page-head">
  <div><p class="eyebrow">Espace plombier</p><h1>Mes zones d'intervention</h1>
  <p class="muted">Les zones auxquelles vous êtes affecté, actuelles et passées.</p></div>
</div>
<?php if (!$idUser): ?>
  <div class="alert alert-error">Aucun plombier connecté. Connectez-vous, ou testez avec <code>&amp;id_utilisateur=ID</code> dans l'URL (tant que AUTH_ENABLED vaut false).</div>
<?php endif; ?>
<div class="card">
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Zone</th><th>Gouvernorat</th><th>Début</th><th>Fin</th><th>Statut</th></tr></thead>
    <tbody>
    <?php if (!$affectations): ?><tr><td colspan="5" class="empty">Aucune affectation pour le moment.</td></tr><?php endif; ?>
    <?php foreach ($affectations as $a): ?>
      <tr>
        <td><span class="strong"><?= e($a['zone_nom']) ?></span><br><small class="muted"><?= e($a['zone_code']) ?></small></td>
        <td><?= e($a['zone_gouvernorat']) ?></td>
        <td><?= e(fmt_date($a['date_debut'])) ?></td>
        <td><?= e(fmt_date($a['date_fin'])) ?></td>
        <td><span class="badge b-<?= e($a['statut']) ?>"><?= e(ucfirst($a['statut'])) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>

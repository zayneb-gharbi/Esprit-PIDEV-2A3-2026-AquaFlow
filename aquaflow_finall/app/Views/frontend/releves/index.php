<?php
$pageTitle = 'Relevés';
$admin = af_is_admin();
$sortLink = static function (string $key, string $label) use ($sort, $dir): string {
    $next = (($sort ?? '') === $key && ($dir ?? 'desc') === 'asc') ? 'desc' : 'asc';
    $params = $_GET;
    $params['sort'] = $key;
    $params['dir'] = $next;
    $params['p'] = 1;
    $href = af_url('releves', $params);
    $arrow = (($sort ?? '') === $key) ? (($dir ?? 'desc') === 'asc' ? ' ▲' : ' ▼') : ' ↕';
    return '<a class="sort-link" href="' . e($href) . '">' . e($label . $arrow) . '</a>';
};
$exportParams = $filters;
$exportParams['sort'] = $sort;
$exportParams['dir'] = $dir;
$exportUrl = af_url('export-releves', $exportParams);
$p75 = $thresholds['p75'] ?? null;
$p90 = $thresholds['p90'] ?? null;
?>
<div class="heading">
  <div><h2><?= $admin ? 'Historique de tous les relevés' : 'Historique de mes relevés' ?></h2><p><?= $admin ? 'Consultez et filtrez tous les relevés enregistrés.' : 'Vous ne voyez que les relevés de vos compteurs.' ?></p></div>
  <div class="heading-actions"><a class="btn light" href="<?= e($exportUrl) ?>">Exporter en Excel</a><a class="btn primary" href="<?= af_url('releve-form') ?>">+ Enregistrer un relevé</a></div>
</div>
<form class="filters" method="get" action="index.php">
  <input type="hidden" name="page" value="releves"><input type="hidden" name="sort" value="<?= e($sort) ?>"><input type="hidden" name="dir" value="<?= e($dir) ?>"><input type="hidden" name="per_page" value="<?= (int)$perPage ?>">
  <?php if ($admin): ?><label>Citoyen <select name="utilisateur"><option value="0">Tous les citoyens</option><?php foreach ($citizens as $citizen): ?><option value="<?= (int)$citizen['ID_USER'] ?>" <?= (int)($filters['utilisateur'] ?? 0) === (int)$citizen['ID_USER'] ? 'selected' : '' ?>><?= e($citizen['PRENOM'] . ' ' . $citizen['NOM']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
  <label>Compteur <select name="compteur"><option value="0">Tous les compteurs</option><?php foreach ($compteurs as $meter): ?><option value="<?= (int)$meter['ID_COMPTEUR'] ?>" <?= (int)($filters['compteur'] ?? 0) === (int)$meter['ID_COMPTEUR'] ? 'selected' : '' ?>><?= e($meter['NUMERO_SERIE']) ?></option><?php endforeach; ?></select></label>
  <label>Du <input type="date" name="from" value="<?= e($filters['from'] ?? '') ?>"></label><label>Au <input type="date" name="to" value="<?= e($filters['to'] ?? '') ?>"></label>
  <button class="btn light filter-icon-btn" type="submit" title="Filtrer" aria-label="Filtrer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18l-7 8v5l-4 3v-8L3 5Z"/></svg></button><a class="btn plain clear-icon-btn" href="<?= af_url('releves') ?>" title="Effacer les filtres" aria-label="Effacer les filtres"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18l-7 8v5l-4 3v-8L3 5Z"/><path d="m17 2 5 5m0-5-5 5"/></svg></a>
</form>
<div class="tablebox"><table><thead><tr>
  <?php if ($admin): ?><th><?= $sortLink('utilisateur','Citoyen') ?></th><?php endif; ?>
  <th><?= $sortLink('compteur','Compteur') ?></th><th><?= $sortLink('date','Date du relevé') ?></th><th><?= $sortLink('index','Index (m³)') ?></th><th><?= $sortLink('consommation','Consommation (m³)') ?></th><th><?= $sortLink('observation','Observation') ?></th><th>Actions</th>
</tr></thead><tbody>
<?php foreach ($items as $item):
  $consumption = (float)$item['CONSOMMATION'];
  $level = ($p90 !== null && $consumption > $p90) ? 'level-high' : (($p75 !== null && $consumption > $p75) ? 'level-elevated' : 'level-normal');
  $levelLabel = $level === 'level-high' ? 'Très élevée' : ($level === 'level-elevated' ? 'Élevée' : 'Habituelle');
?>
<tr>
  <?php if ($admin): ?><td><?= e($item['CITOYEN']) ?></td><?php endif; ?>
  <td><b><?= e($item['NUMERO_SERIE']) ?></b></td><td><?= e(date('d/m/Y', strtotime($item['DATE_RELEVE']))) ?></td>
  <td><?= number_format((float)$item['VALEUR_INDEX'], 2, ',', ' ') ?></td>
  <td><span class="consumption-value <?= $level ?>" title="Consommation <?= e($levelLabel) ?>"><?= number_format($consumption, 2, ',', ' ') ?> m³</span></td>
  <td><?= e($item['OBSERVATION'] ?? '—') ?></td>
  <td class="actions">
    <a class="action-icon action-edit" href="<?= af_url('releve-form',['id'=>$item['ID_RELEVE']]) ?>" title="Modifier" aria-label="Modifier"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg></a>
    <form method="post" action="<?= af_url('releve-delete') ?>" onsubmit="return confirm('Supprimer ce relevé ?')"><input type="hidden" name="af_csrf" value="<?= af_csrf() ?>"><input type="hidden" name="id" value="<?= (int)$item['ID_RELEVE'] ?>"><button class="action-icon action-delete" type="submit" title="Supprimer" aria-label="Supprimer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg></button></form>
  </td>
</tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="<?= $admin ? 7 : 6 ?>" class="empty">Aucun relevé trouvé pour ces critères.</td></tr><?php endif; ?>
</tbody></table></div>
<p class="stats-note">Seuils calculés à partir de l’historique de consommation global.</p>
<?php include __DIR__ . '/../partials/pagination.php'; ?>

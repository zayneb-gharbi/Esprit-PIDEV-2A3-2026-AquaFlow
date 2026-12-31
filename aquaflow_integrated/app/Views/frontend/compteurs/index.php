<?php
$pageTitle = 'Compteurs';
$admin = af_is_admin();
$sortLink = static function (string $key, string $label) use ($sort, $dir): string {
    $next = (($sort ?? '') === $key && ($dir ?? 'desc') === 'asc') ? 'desc' : 'asc';
    $params = $_GET;
    $params['sort'] = $key;
    $params['dir'] = $next;
    $params['p'] = 1;
    $href = af_url('compteurs', $params);
    $arrow = (($sort ?? '') === $key) ? (($dir ?? 'desc') === 'asc' ? ' ▲' : ' ▼') : ' ↕';
    return '<a class="sort-link" href="' . e($href) . '">' . e($label . $arrow) . '</a>';
};
$exportParams = $filters;
$exportParams['sort'] = $sort;
$exportParams['dir'] = $dir;
$exportUrl = af_url('export-compteurs', $exportParams);
?>
<div class="heading">
  <div><h2><?= $admin ? 'Liste de tous les compteurs' : 'Mes compteurs' ?></h2><p><?= $admin ? 'Vue globale des compteurs enregistrés.' : 'Seuls les compteurs associés à votre profil sont affichés.' ?></p></div>
  <div class="heading-actions"><a class="btn light" href="<?= e($exportUrl) ?>">Exporter en Excel</a><a class="btn primary" href="<?= af_url('compteur-form') ?>">+ Ajouter un compteur</a></div>
</div>
<form class="filters" method="get" action="index.php">
  <input type="hidden" name="page" value="compteurs">
  <input type="hidden" name="sort" value="<?= e($sort) ?>"><input type="hidden" name="dir" value="<?= e($dir) ?>"><input type="hidden" name="per_page" value="<?= (int)$perPage ?>">
  <label>Numéro de série <input name="numero" placeholder="Ex. CMP-001" value="<?= e($filters['numero'] ?? '') ?>"></label>
  <?php if ($admin): ?><label>Citoyen <select name="utilisateur"><option value="0">Tous les citoyens</option><?php foreach ($citizens as $citizen): ?><option value="<?= (int)$citizen['ID_USER'] ?>" <?= (int)($filters['utilisateur'] ?? 0) === (int)$citizen['ID_USER'] ? 'selected' : '' ?>><?= e($citizen['PRENOM'] . ' ' . $citizen['NOM']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
  <label>Gouvernorat <select name="ville"><option value="">Tous les gouvernorats</option><?php foreach ($governorates as $governorate): ?><option value="<?= e($governorate) ?>" <?= ($filters['ville'] ?? '') === $governorate ? 'selected' : '' ?>><?= e($governorate) ?></option><?php endforeach; ?></select></label>
  <label>Statut <select name="statut"><option value="">Tous les statuts</option><?php foreach (['ACTIF','EN_PANNE','REMPLACE'] as $status): ?><option value="<?= $status ?>" <?= ($filters['statut'] ?? '') === $status ? 'selected' : '' ?>><?= $status ?></option><?php endforeach; ?></select></label>
  <button class="btn light filter-icon-btn" type="submit" title="Filtrer" aria-label="Filtrer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18l-7 8v5l-4 3v-8L3 5Z"/></svg></button><a class="btn plain clear-icon-btn" href="<?= af_url('compteurs') ?>" title="Effacer les filtres" aria-label="Effacer les filtres"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18l-7 8v5l-4 3v-8L3 5Z"/><path d="m17 2 5 5m0-5-5 5"/></svg></a>
</form>
<div class="tablebox"><table><thead><tr>
  <th><?= $sortLink('numero','N° série') ?></th>
  <?php if ($admin): ?><th><?= $sortLink('utilisateur','Citoyen') ?></th><?php endif; ?>
  <th><?= $sortLink('adresse','Adresse') ?></th><th><?= $sortLink('ville','Gouvernorat') ?></th>
  <th><?= $sortLink('installation','Date d’installation') ?></th><th><?= $sortLink('motif','Motif') ?></th><th><?= $sortLink('statut','Statut') ?></th><th>Actions</th>
</tr></thead><tbody>
<?php foreach ($items as $item): ?><tr>
  <td><b><?= e($item['NUMERO_SERIE']) ?></b><small>#<?= (int)$item['ID_COMPTEUR'] ?></small></td>
  <?php if ($admin): ?><td><?= e($item['CITOYEN']) ?></td><?php endif; ?>
  <td><?= e($item['ADRESSE']) ?></td><td><?= e($item['VILLE']) ?></td>
  <td><?= e(date('d/m/Y', strtotime($item['DATE_INSTALLATION']))) ?></td><td><?= e($item['MOTIF']) ?></td>
  <td><span class="tag <?= strtolower($item['STATUT']) ?>"><?= e($item['STATUT']) ?></span></td>
  <td class="actions">
    <a class="action-icon action-edit" href="<?= af_url('compteur-form',['id'=>$item['ID_COMPTEUR']]) ?>" title="Modifier" aria-label="Modifier"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg></a>
    <form method="post" action="<?= af_url('compteur-delete') ?>" onsubmit="return confirm('Supprimer ce compteur et ses relevés associés ?')"><input type="hidden" name="af_csrf" value="<?= af_csrf() ?>"><input type="hidden" name="id" value="<?= (int)$item['ID_COMPTEUR'] ?>"><button class="action-icon action-delete" type="submit" title="Supprimer" aria-label="Supprimer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg></button></form>
  </td>
</tr><?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="<?= $admin ? 8 : 7 ?>" class="empty">Aucun compteur trouvé pour ces critères.</td></tr><?php endif; ?>
</tbody></table></div>
<?php include __DIR__ . '/../partials/pagination.php'; ?>

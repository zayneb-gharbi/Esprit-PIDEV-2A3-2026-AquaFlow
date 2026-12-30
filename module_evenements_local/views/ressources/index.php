<?php
$admin = Auth::estAdmin();
$evById = []; foreach ($events as $e1) $evById[$e1['id']] = $e1;
$conf = 0; $budget = 0.0;
foreach ($rows as $r) { if ($r['statut'] === 'confirme') $conf++; $budget += (float)$r['cout_total']; }
?>
<div class="head">
  <div>
    <p class="eyebrow"><?= $admin ? 'ESPACE ADMINISTRATEUR' : 'ESPACE PLOMBIER' ?></p>
    <h1><?= $admin ? 'Gestion des ressources' : 'Ressources' ?></h1>
    <p class="sub"><?= $admin ? 'Ajoutez, modifiez et suivez les ressources rattachées à chaque événement.' : 'Consultation des ressources rattachées aux événements.' ?></p>
  </div>
  <div class="row">
  <?php if ($admin): ?><a class="btn" href="admin.php?c=ressource&a=create<?= $ev ? '&evenement_id=' . (int)$ev : '' ?>">+ Nouvelle ressource</a><?php endif; ?></div>
</div>

<div class="tiles">
  <div class="tile"><span class="ico"><?= icone('ressources') ?></span><div><small>Ressources</small><b><?= count($rows) ?></b></div></div>
  <div class="tile t-ok"><span class="ico"><?= icone('approbation') ?></span><div><small>Confirmées</small><b><?= $conf ?></b></div></div>
  <div class="tile t-warn"><span class="ico"><?= icone('horloge') ?></span><div><small>Réservées</small><b><?= count($rows) - $conf ?></b></div></div>
  <?php if ($admin): ?><div class="tile"><span class="ico"><?= icone('billet') ?></span><div><small>Budget</small><b class="money"><?= number_format($budget, 0, ',', ' ') ?> DT</b></div></div><?php endif; ?>
</div>

<form class="filters" method="get">
  <input type="hidden" name="c" value="ressource">
  <label class="search"><?= icone('recherche') ?><input type="text" name="q" placeholder="Rechercher une ressource" value="<?= e($q) ?>"></label>
  <select name="type"><option value="">Tous les types</option>
    <?php foreach (RessourceEvenement::TYPES as $k => $l): ?><option value="<?= $k ?>" <?= $ty === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <select name="evenement_id"><option value="0">Tous les événements</option>
    <?php foreach ($events as $e1): ?><option value="<?= $e1['id'] ?>" <?= $ev == $e1['id'] ? 'selected' : '' ?>><?= e($e1['titre']) ?></option><?php endforeach; ?></select>
  <button class="btn dark"><?= icone('filtre') ?> Filtrer</button>
</form>

<div class="tcard table-wrap">
<table>
  <tr><th>Ressource</th><th>Type</th><th>Événement</th><th>Qté</th><?php if ($admin): ?><th>Coût unitaire</th><th>Coût total</th><?php endif; ?><th>Statut</th><?php if ($admin): ?><th></th><?php endif; ?></tr>
<?php foreach ($rows as $r):
    $phase = phase(['statut' => $r['evenement_statut'], 'date_debut' => $r['date_debut'], 'date_fin' => $r['date_fin']]); ?>
  <tr>
    <td><div class="cellico"><span class="rowico"><?= ICONES[$r['type']] ?></span><span class="t1"><?= e($r['nom']) ?></span></div></td>
    <td><?= ICONES[$r['type']] ?> <?= e(RessourceEvenement::TYPES[$r['type']]) ?></td>
    <td><?= e($r['evenement_titre']) ?><span class="t2"><?= e(PHASES[$phase] ?? Evenement::STATUTS[$r['evenement_statut']] ?? '') ?></span></td>
    <td><?= (int)$r['quantite'] ?></td>
    <?php if ($admin): ?><td><?= number_format((float)$r['cout_unitaire'], 2, ',', ' ') ?> DT</td><td><?= number_format((float)$r['cout_total'], 2, ',', ' ') ?> DT</td><?php endif; ?>
    <td><span class="badge <?= $r['statut'] === 'confirme' ? 'termine' : 'neutre' ?>"><?= e(RessourceEvenement::STATUTS[$r['statut']]) ?></span></td>
    <?php if ($admin): ?><td><div class="actions">
      <a class="btn sm ghost" href="admin.php?c=ressource&a=edit&id=<?= $r['id'] ?>">Modifier</a>
      <form method="post" action="admin.php?c=ressource&a=delete&id=<?= $r['id'] ?>" onsubmit="return confirm('Supprimer cette ressource ?')"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><button class="btn sm ghost dangerline">Supprimer</button></form>
    </div></td><?php endif; ?>
  </tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="9" class="empty">Aucune ressource.</td></tr><?php endif; ?>
</table>
</div>

<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php
$evById = []; foreach ($events as $e1) $evById[$e1['id']] = $e1;
$conf = 0; $budget = 0.0;
foreach ($rows as $r) { if ($r['statut'] === 'confirme') $conf++; $budget += (float)$r['cout_total']; }
?>
<div class="head">
  <div>
    <p class="eyebrow">ESPACE ADMINISTRATEUR</p>
    <h1>Gestion des ressources</h1>
    <p class="sub">Ajoutez, modifiez et suivez les ressources rattachées à chaque événement.</p>
  </div>
  <div class="row">
  <a class="btn" href="index.php?page=admin-ressource-form<?= $ev ? '&evenement_id=' . (int)$ev : '' ?>">+ Nouvelle ressource</a></div>
</div>

<div class="tiles">
  <div class="tile"><span class="ico"><?= icone('ressources') ?></span><div><small>Ressources</small><b><?= count($rows) ?></b></div></div>
  <div class="tile t-ok"><span class="ico"><?= icone('approbation') ?></span><div><small>Confirmées</small><b><?= $conf ?></b></div></div>
  <div class="tile t-warn"><span class="ico"><?= icone('horloge') ?></span><div><small>Réservées</small><b><?= count($rows) - $conf ?></b></div></div>
  <div class="tile"><span class="ico"><?= icone('billet') ?></span><div><small>Budget</small><b class="money"><?= number_format($budget, 0, ',', ' ') ?> DT</b></div></div>
</div>

<form class="filters" method="get">
  <input type="hidden" name="page" value="admin-ressources">
  <label class="search"><?= icone('recherche') ?><input type="text" name="q" placeholder="Rechercher une ressource" value="<?= e($q) ?>"></label>
  <select name="type"><option value="">Tous les types</option>
    <?php foreach (\App\Models\RessourceEvenement::TYPES as $k => $l): ?><option value="<?= $k ?>" <?= $ty === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <select name="evenement_id"><option value="0">Tous les événements</option>
    <?php foreach ($events as $e1): ?><option value="<?= $e1['id'] ?>" <?= $ev == $e1['id'] ? 'selected' : '' ?>><?= e($e1['titre']) ?></option><?php endforeach; ?></select>
  <button class="btn dark"><?= icone('filtre') ?> Filtrer</button>
</form>

<div class="tcard table-wrap">
<table>
  <tr><th>Ressource</th><th>Type</th><th>Événement</th><th>Qté</th><th>Coût unitaire</th><th>Coût total</th><th>Statut</th><th></th></tr>
<?php foreach ($rows as $r):
    $phase = phase(['statut' => $r['evenement_statut'], 'date_debut' => $r['date_debut'], 'date_fin' => $r['date_fin']]); ?>
  <tr>
    <td><div class="cellico"><span class="rowico"><?= ICONES[$r['type']] ?></span><span class="t1"><?= e($r['nom']) ?></span></div></td>
    <td><?= ICONES[$r['type']] ?> <?= e(\App\Models\RessourceEvenement::TYPES[$r['type']]) ?></td>
    <td><?= e($r['evenement_titre']) ?><span class="t2"><?= e(PHASES[$phase] ?? \App\Models\Evenement::STATUTS[$r['evenement_statut']] ?? '') ?></span></td>
    <td><?= (int)$r['quantite'] ?></td>
    <td><?= number_format((float)$r['cout_unitaire'], 2, ',', ' ') ?> DT</td><td><?= number_format((float)$r['cout_total'], 2, ',', ' ') ?> DT</td>
    <td><span class="badge <?= $r['statut'] === 'confirme' ? 'termine' : 'neutre' ?>"><?= e(\App\Models\RessourceEvenement::STATUTS[$r['statut']]) ?></span></td>
    <td><div class="actions">
      <a class="btn sm ghost" href="index.php?page=admin-ressource-form&id=<?= $r['id'] ?>">Modifier</a>
      <form method="post" action="index.php?page=admin-ressource-supprimer&id=<?= $r['id'] ?>" onsubmit="return confirm('Supprimer cette ressource ?')"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><button class="btn sm ghost dangerline">Supprimer</button></form>
    </div></td>
  </tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="9" class="empty">Aucune ressource.</td></tr><?php endif; ?>
</table>
</div>
</div>

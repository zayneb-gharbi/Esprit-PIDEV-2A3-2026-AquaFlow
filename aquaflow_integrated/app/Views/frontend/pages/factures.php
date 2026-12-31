<section class="billing">
<div class="bill-heading"><div><p class="bill-eyebrow">AQUAFLOW · FACTURATION</p><h1><?= $admin?'Gestion des factures':'Mes factures' ?></h1><p>Consommation, échéances et détail des montants.</p></div><?php if ($admin) { ?><a class="bill-button" href="index.php?page=facture-form">Créer une facture</a><?php } ?></div>
<?php if ($error) { ?><p class="bill-alert" role="alert"><?= e($error) ?></p><?php } ?>
<?php if ($flash) { ?><p class="bill-notice" role="status"><?= e($flash['text']) ?></p><?php } ?>
<?php if ($stats) { ?><div class="bill-stats">
<div><span>Factures</span><strong><?= (int)$stats['nombre'] ?></strong></div>
<div><span>Total facturé</span><strong><?= e($stats['facture']) ?> DT</strong></div>
<div><span>Montants réglés</span><strong><?= e($stats['regle']) ?> DT</strong></div>
<div><span>Reste à régler</span><strong><?= e($stats['impaye']) ?> DT</strong></div>
<div><span>En retard</span><strong><?= (int)$stats['retard'] ?></strong></div></div><?php } ?>
<?php if (!$admin && $notifications) { ?><div class="bill-card"><h2>Notifications</h2><ul><?php foreach ($notifications as $n) { ?><li><a href="index.php?page=facture&amp;id=<?= (int)$n['id'] ?>"><?= e($n['texte']) ?></a></li><?php } ?></ul></div><?php } ?>
<form class="bill-card bill-filters" method="get" action="index.php">
<input type="hidden" name="page" value="factures">
<label>Recherche<input name="q" maxlength="100" placeholder="<?= $admin?'Référence, ID, citoyen':'Référence' ?>" value="<?= e($filters['q']??'') ?>"></label>
<label>Statut<select name="statut"><option value="">Tous</option><?php foreach (\App\Models\Facture::STATUTS as $s) { if (!$admin && $s==='Brouillon') continue; ?><option <?= ($filters['statut']??'')===$s?'selected':'' ?>><?= e($s) ?></option><?php } ?></select></label>
<?php foreach (['emission_debut'=>'Émise depuis','emission_fin'=>'Émise jusqu’au','periode_debut'=>'Période depuis','periode_fin'=>'Période jusqu’au'] as $key=>$label) { ?><label><?= e($label) ?><input type="date" name="<?= e($key) ?>" value="<?= e($filters[$key]??'') ?>"></label><?php } ?>
<button class="bill-button" type="submit">Filtrer</button><a href="index.php?page=factures">Réinitialiser</a></form>
<div class="bill-card"><h2><?= $admin?'Toutes les factures':'Historique de facturation' ?></h2><div class="bill-table"><table><thead><tr><th>Référence</th><?php if ($admin) { ?><th>Citoyen</th><?php } ?><th>Période</th><th>Consommation</th><th>Échéance</th><th>Total</th><th>Statut</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r) { ?><tr><td><?= e($r['reference']) ?><small>#<?= (int)$r['id_facture'] ?></small></td><?php if ($admin) { ?><td><?= e($r['prenom'].' '.$r['nom']) ?></td><?php } ?><td><?= e(substr($r['periode_debut'],0,10)) ?><small>au <?= e(substr($r['periode_fin'],0,10)) ?></small></td><td><?= e($r['consommation_m3']) ?> m³</td><td><?= e(substr($r['date_echeance'],0,10)) ?></td><td><?= e(number_format((float)$r['montant_total'],3,'.','')) ?> DT</td><td><span class="bill-badge <?= $r['statut_affiche']==='En retard'?'bill-late':'' ?>"><?= e($r['statut_affiche']) ?></span></td><td><a href="index.php?page=facture&amp;id=<?= (int)$r['id_facture'] ?>">Consulter</a></td></tr><?php } ?>
<?php if (!$rows) { ?><tr><td colspan="8">Aucune facture pour ces critères.</td></tr><?php } ?></tbody></table></div></div>
<p class="bill-muted">Les montants réglés sont renseignés par l’administration. Aucun paiement en ligne n’est effectué ici.</p></section>

<?php $ph = phase(['statut' => $r['ev_statut'], 'date_debut' => $r['date_debut'], 'date_fin' => $r['date_fin']]); ?>
<div class="frame <?= e($ph) ?>">
  <div class="frame-head">
    <div><h1><?= ICONES[$r['type']] ?> <?= e($r['nom']) ?></h1><p class="muted"><?= e(RessourceEvenement::TYPES[$r['type']]) ?></p></div>
    <span class="badge big <?= $r['statut'] === 'confirme' ? 'termine' : 'en_cours' ?>"><?= e(RessourceEvenement::STATUTS[$r['statut']]) ?></span>
  </div>
  <div class="infos">
    <div><small>QUANTITÉ</small><b><?= (int)$r['quantite'] ?></b></div>
    <div><small>COÛT UNITAIRE</small><b><?= number_format((float)$r['cout_unitaire'], 2, ',', ' ') ?> DT</b></div>
    <div><small>COÛT TOTAL</small><b><?= number_format((float)$r['cout_total'], 2, ',', ' ') ?> DT</b></div>
    <div><small>ÉVÉNEMENT</small><b><a class="mail" href="admin.php?c=evenement&a=show&id=<?= $r['evenement_id'] ?>"><?= e($r['evenement_titre']) ?></a></b></div>
    <div><small>PÉRIODE</small><b><?= e(periode($r)) ?></b></div>
    <div><small>LIEU</small><b><?= e($r['lieu']) ?></b></div>
  </div>
  <div class="row">
    <a class="btn" href="admin.php?c=ressource&a=edit&id=<?= $r['id'] ?>">Modifier</a>
    <form method="post" action="admin.php?c=ressource&a=delete&id=<?= $r['id'] ?>" onsubmit="return confirm('Supprimer cette ressource ?')"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><button class="btn ghost">Supprimer</button></form>
    <a class="btn ghost" href="admin.php?c=ressource&evenement_id=<?= $r['evenement_id'] ?>">← Retour</a>
  </div>
</div>

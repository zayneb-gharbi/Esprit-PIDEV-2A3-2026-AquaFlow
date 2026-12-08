<?php $fe = fn($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : ''; ?>
<p class="eyebrow">ESPACE ADMINISTRATEUR</p>
<h1><?= e($titre) ?></h1>
<p class="sub">Chaque ressource est rattachée à un événement existant.</p>
<form method="post" novalidate data-validate class="form panel">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <label>Événement <select name="evenement_id" data-rules="selected"><option value="0">— Choisir —</option>
    <?php foreach ($events as $e1): ?><option value="<?= $e1['id'] ?>" <?= $obj->evenement_id == $e1['id'] ? 'selected' : '' ?>><?= e($e1['titre']) ?></option><?php endforeach; ?></select><?= $fe('evenement_id') ?></label>
  <label>Nom <input name="nom" data-rules="required|min:2|max:100" value="<?= e($obj->nom) ?>" maxlength="100"><?= $fe('nom') ?></label>
  <div class="grid2">
    <label>Type <select name="type"><?php foreach (RessourceEvenement::TYPES as $k => $l): ?>
      <option value="<?= $k ?>" <?= $obj->type === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $fe('type') ?></label>
    <label>Statut <select name="statut"><?php foreach (RessourceEvenement::STATUTS as $k => $l): ?>
      <option value="<?= $k ?>" <?= $obj->statut === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $fe('statut') ?></label>
    <label>Quantité <input type="number" name="quantite" data-rules="required|int:1:10000" min="1" value="<?= $obj->quantite ?: '' ?>"><?= $fe('quantite') ?></label>
    <label>Coût unitaire (DT) <input name="cout_unitaire" data-rules="required|num:0:1000000" value="<?= e((string)$obj->cout_unitaire) ?>"><?= $fe('cout_unitaire') ?></label>
  </div>
  <div class="row"><button class="btn">Enregistrer</button><a class="btn ghost" href="admin.php?c=ressource&evenement_id=<?= (int)$obj->evenement_id ?>">Annuler</a></div>
</form>

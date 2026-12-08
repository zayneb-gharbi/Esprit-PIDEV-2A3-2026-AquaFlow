<?php
$fe = fn($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : '';
$fige = !Auth::estAdmin() || in_array($obj->statut, ['en_attente', 'rejete'], true);
?>
<p class="eyebrow"><?= Auth::estAdmin() ? 'ESPACE ADMINISTRATEUR' : 'ESPACE PLOMBIER' ?></p>
<h1><?= e($titre) ?></h1>
<form method="post" novalidate data-validate class="form panel">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <div class="grid2">
    <label>Titre <input name="titre" data-rules="required|min:3|max:100" value="<?= e($obj->titre) ?>" maxlength="100"><?= $fe('titre') ?></label>
    <label>Catégorie <select name="categorie"><?php foreach (Evenement::CATEGORIES as $c): ?>
      <option <?= $obj->categorie === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select><?= $fe('categorie') ?></label>
  </div>
  <label>Description <textarea name="description" rows="4" data-rules="required|min:10|max:1000"><?= e($obj->description) ?></textarea><?= $fe('description') ?></label>
  <label>Lieu <input name="lieu" data-rules="required|max:120" value="<?= e($obj->lieu) ?>" maxlength="120"><?= $fe('lieu') ?></label>
  <div class="grid2">
    <label>Début <input type="datetime-local" name="date_debut" data-rules="required" value="<?= e(dt_input($obj->date_debut)) ?>"><?= $fe('date_debut') ?></label>
    <label>Fin <input type="datetime-local" name="date_fin" data-rules="required|after:date_debut" value="<?= e(dt_input($obj->date_fin)) ?>"><?= $fe('date_fin') ?></label>
    <label>Capacité maximale <input type="number" name="capacite_max" min="1" data-rules="required|int:1:100000" value="<?= $obj->capacite_max ?: '' ?>"><?= $fe('capacite_max') ?></label>
    <?php if (!$fige): ?>
    <label>Statut <select name="statut"><?php foreach (Evenement::STATUTS_ADMIN as $k => $l): ?>
      <option value="<?= $k ?>" <?= $obj->statut === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $fe('statut') ?></label>
    <?php else: ?>
    <div class="label-like">Statut<span class="badge <?= e($obj->statut) ?>"><?= e(PHASES[$obj->statut] ?? $obj->statut) ?></span></div>
    <?php endif; ?>
  </div>
  <?php if (Auth::estPlombier() && !$edit): ?><p class="notice en_attente">Votre événement sera publié après validation de l'administrateur.</p><?php endif; ?>
  <div class="row"><button class="btn">Enregistrer</button><a class="btn ghost" href="admin.php?c=evenement">Annuler</a></div>
</form>

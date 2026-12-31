<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php
$fe = fn($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : '';
$fige = in_array($obj->getStatut(), ['en_attente', 'rejete'], true);
?>
<div class="head"><div><p class="eyebrow">ESPACE ADMINISTRATEUR</p>
<h1><?= e($titre) ?></h1><p class="sub">Les champs sont contrôlés à la saisie puis par le serveur.</p></div></div>
<form method="post" novalidate data-validate class="form panel">
  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
  <div class="grid2">
    <label>Titre <input name="titre" data-rules="required|min:3|max:100" value="<?= e($obj->getTitre()) ?>" maxlength="100"><?= $fe('titre') ?></label>
    <label>Catégorie <select name="categorie"><?php foreach (\App\Models\Evenement::CATEGORIES as $c): ?>
      <option <?= $obj->getCategorie() === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select><?= $fe('categorie') ?></label>
  </div>
  <label>Description <textarea name="description" rows="4" data-rules="required|min:10|max:1000"><?= e($obj->getDescription()) ?></textarea><?= $fe('description') ?></label>
  <label>Lieu <input name="lieu" data-rules="required|max:120" value="<?= e($obj->getLieu()) ?>" maxlength="120"><?= $fe('lieu') ?></label>
  <div class="grid2">
    <label>Début <input type="datetime-local" name="date_debut" data-rules="required" value="<?= e(dt_input($obj->getDateDebut())) ?>"><?= $fe('date_debut') ?></label>
    <label>Fin <input type="datetime-local" name="date_fin" data-rules="required|after:date_debut" value="<?= e(dt_input($obj->getDateFin())) ?>"><?= $fe('date_fin') ?></label>
    <label>Capacité maximale <input type="number" name="capacite_max" min="1" data-rules="required|int:1:100000" value="<?= $obj->getCapaciteMax() ?: '' ?>"><?= $fe('capacite_max') ?></label>
    <?php if (!$fige): ?>
    <label>Statut <select name="statut"><?php foreach (\App\Models\Evenement::STATUTS_ADMIN as $k => $l): ?>
      <option value="<?= $k ?>" <?= $obj->getStatut() === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $fe('statut') ?></label>
    <?php else: ?>
    <div class="label-like">Statut<span class="badge <?= e($obj->getStatut()) ?>"><?= e(PHASES[$obj->getStatut()] ?? $obj->getStatut()) ?></span></div>
    <?php endif; ?>
  </div>
  <div class="row"><button class="btn">Enregistrer</button><a class="btn ghost" href="index.php?page=admin-evenements">Annuler</a></div>
</form>
</div>
<script src="app/Views/assets/js/evenements.js" defer></script>

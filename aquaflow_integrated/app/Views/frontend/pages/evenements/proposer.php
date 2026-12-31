<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php $fe = fn($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : ''; ?>
<div class="head"><div><h1><?= e($titre) ?></h1><p class="sub">Publication après validation de l'administrateur.</p></div></div>
<form method="post" novalidate data-validate class="form panel">
  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
  <label>Titre <input name="titre" data-rules="required|min:3|max:100" value="<?= e($obj->getTitre()) ?>"><?= $fe('titre') ?></label>
  <label>Catégorie <select name="categorie"><?php foreach (\App\Models\Evenement::CATEGORIES as $c): ?><option <?= $obj->getCategorie() === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></label>
  <label>Description <textarea name="description" rows="4" data-rules="required|min:10|max:1000"><?= e($obj->getDescription()) ?></textarea><?= $fe('description') ?></label>
  <label>Lieu <input name="lieu" data-rules="required|max:120" value="<?= e($obj->getLieu()) ?>"><?= $fe('lieu') ?></label>
  <div class="grid2">
    <label>Début <input type="datetime-local" name="date_debut" data-rules="required" value="<?= e(dt_input($obj->getDateDebut())) ?>"><?= $fe('date_debut') ?></label>
    <label>Fin <input type="datetime-local" name="date_fin" data-rules="required|after:date_debut" value="<?= e(dt_input($obj->getDateFin())) ?>"><?= $fe('date_fin') ?></label>
    <label>Capacité <input type="number" name="capacite_max" data-rules="required|int:1:100000" value="<?= $obj->getCapaciteMax() ?: '' ?>"><?= $fe('capacite_max') ?></label>
  </div>
  <div class="row"><button class="btn">Enregistrer</button><a class="btn ghost" href="index.php?page=mes-propositions">Annuler</a></div>
</form>
</div>
<script src="app/Views/assets/js/evenements.js" defer></script>

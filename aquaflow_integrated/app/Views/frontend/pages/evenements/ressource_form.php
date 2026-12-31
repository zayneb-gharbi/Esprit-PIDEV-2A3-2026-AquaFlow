<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php $fe = fn($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : ''; ?>
<div class="head"><div><h1>Ressource</h1><p class="sub"><?= e($ev['titre']) ?></p></div></div>
<form method="post" novalidate data-validate class="form panel">
  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
  <label>Nom <input name="nom" data-rules="required|min:2|max:100" value="<?= e($obj->getNom()) ?>"><?= $fe('nom') ?></label>
  <label>Type <select name="type"><?php foreach (\App\Models\RessourceEvenement::TYPES as $k => $l): ?><option value="<?= $k ?>" <?= $obj->getType() === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $fe('type') ?></label>
  <label>Quantité <input type="number" name="quantite" data-rules="required|int:1:10000" value="<?= $obj->getQuantite() ?>"><?= $fe('quantite') ?></label>
  <label>Coût unitaire (DT) <input name="cout_unitaire" data-rules="required|num:0:1000000" value="<?= e((string)$obj->getCoutUnitaire()) ?>"><?= $fe('cout_unitaire') ?></label>
  <div class="row"><button class="btn">Enregistrer</button><a class="btn ghost" href="index.php?page=mes-propositions">Annuler</a></div>
</form>
</div>
<script src="app/Views/assets/js/evenements.js" defer></script>

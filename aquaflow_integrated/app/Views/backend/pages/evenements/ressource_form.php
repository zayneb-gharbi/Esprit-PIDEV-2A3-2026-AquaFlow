<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php $fe = fn($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : ''; ?>
<div class="head"><div><p class="eyebrow">ESPACE ADMINISTRATEUR</p>
<h1><?= e($titre) ?></h1>
<p class="sub">Chaque ressource est rattachée à un événement existant.</p></div></div>
<form method="post" novalidate data-validate class="form panel">
  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
  <label>Événement <select name="evenement_id" data-rules="selected"><option value="0">— Choisir —</option>
    <?php foreach ($events as $e1): ?><option value="<?= $e1['id'] ?>" <?= $obj->getEvenementId() == $e1['id'] ? 'selected' : '' ?>><?= e($e1['titre']) ?></option><?php endforeach; ?></select><?= $fe('evenement_id') ?></label>
  <label>Nom <input name="nom" data-rules="required|min:2|max:100" value="<?= e($obj->getNom()) ?>" maxlength="100"><?= $fe('nom') ?></label>
  <div class="grid2">
    <label>Type <select name="type"><?php foreach (\App\Models\RessourceEvenement::TYPES as $k => $l): ?>
      <option value="<?= $k ?>" <?= $obj->getType() === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $fe('type') ?></label>
    <label>Statut <select name="statut"><?php foreach (\App\Models\RessourceEvenement::STATUTS as $k => $l): ?>
      <option value="<?= $k ?>" <?= $obj->getStatut() === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $fe('statut') ?></label>
    <label>Quantité <input type="number" name="quantite" data-rules="required|int:1:10000" min="1" value="<?= $obj->getQuantite() ?: '' ?>"><?= $fe('quantite') ?></label>
    <label>Coût unitaire (DT) <input name="cout_unitaire" data-rules="required|num:0:1000000" value="<?= e((string)$obj->getCoutUnitaire()) ?>"><?= $fe('cout_unitaire') ?></label>
  </div>
  <div class="row"><button class="btn">Enregistrer</button><a class="btn ghost" href="index.php?page=admin-ressources&evenement_id=<?= (int)$obj->getEvenementId() ?>">Annuler</a></div>
</form>
</div>
<script src="app/Views/assets/js/evenements.js" defer></script>

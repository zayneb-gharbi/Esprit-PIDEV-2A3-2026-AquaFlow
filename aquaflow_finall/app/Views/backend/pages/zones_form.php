<div class="zn-module">
<?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php $isEdit = $mode === 'edit'; $err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '<span class="field-error"></span>'; ?>
<div class="page-head">
  <div><p class="eyebrow">Zones</p><h1><?= $isEdit ? 'Modifier la zone' : 'Nouvelle zone' ?></h1>
  <p class="muted">Les champs marqués d'un astérisque sont obligatoires.</p></div>
  <a class="btn btn-ghost" href="<?= e(zurl('admin-zones')) ?>">Retour à la liste</a>
</div>

<div class="card">
<form class="form" method="post" novalidate data-validate action="<?= e(zurl('admin-zones', $isEdit ? 'update' : 'store')) ?>">
  <?= zn_csrf_field() ?>
  <?php if ($isEdit): ?><input type="hidden" name="id_zone" value="<?= (int)$data['id_zone'] ?>"><?php endif; ?>

  <div class="grid-2">
    <label class="field">Nom de la zone *
      <input type="text" name="nom" value="<?= e($data['nom']) ?>" placeholder="Ex. Tunis Centre"
             data-rules='{"required":true,"min":3,"max":80}'>
      <?= $err('nom') ?>
    </label>
    <label class="field">Code *
      <input type="text" name="code" value="<?= e($data['code']) ?>" placeholder="TUN-01" style="text-transform:uppercase"
             data-rules='{"required":true,"pattern":"^[A-Za-z]{2,4}-[0-9]{2,3}$","patternMsg":"Format attendu : TUN-01 (2 à 4 lettres, tiret, 2 à 3 chiffres)."}'>
      <?= $err('code') ?>
    </label>
    <label class="field">Gouvernorat *
      <select name="gouvernorat" data-rules='{"required":true,"requiredMsg":"Choisissez un gouvernorat."}'>
        <option value="">— Choisir —</option>
        <?php foreach (gouvernorats() as $g): ?><option <?= $data['gouvernorat'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
      </select>
      <?= $err('gouvernorat') ?>
    </label>
    <label class="field">Capacité maximale (plombiers) *
      <input type="number" name="capacite_max" min="1" max="20" value="<?= e($data['capacite_max']) ?>"
             data-rules='{"required":true,"int":true,"minVal":1,"maxVal":20}'>
      <?= $err('capacite_max') ?>
    </label>
    <label class="field">Priorité *
      <select name="priorite" data-rules='{"required":true}'>
        <?php foreach (['basse' => 'Basse', 'normale' => 'Normale', 'haute' => 'Haute'] as $v => $l): ?>
          <option value="<?= $v ?>" <?= $data['priorite'] === $v ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
      </select>
      <?= $err('priorite') ?>
    </label>
    <label class="field">Statut *
      <select name="statut" data-rules='{"required":true}'>
        <option value="active"   <?= $data['statut'] === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="inactive" <?= $data['statut'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
      </select>
      <?= $err('statut') ?>
    </label>
  </div>

  <label class="field">Description
    <textarea name="description" rows="3" placeholder="Quartiers ou secteurs couverts" data-rules='{"max":500}'><?= e($data['description']) ?></textarea>
    <?= $err('description') ?>
  </label>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer la zone' ?></button>
    <a class="btn btn-ghost" href="<?= e(zurl('admin-zones')) ?>">Annuler</a>
  </div>
</form>
</div>
</div>

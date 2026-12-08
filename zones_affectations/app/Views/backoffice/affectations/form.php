<?php $isEdit = $mode === 'edit'; $err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '<span class="field-error"></span>'; ?>
<div class="page-head">
  <div><p class="eyebrow">Affectations</p><h1><?= $isEdit ? 'Modifier l\'affectation' : 'Nouvelle affectation' ?></h1>
  <p class="muted">Un plombier peut intervenir dans <?= MAX_ZONES_PAR_PLOMBIER ?> zones actives au maximum.</p></div>
  <a class="btn btn-ghost" href="<?= e(url('admin-affectations')) ?>">Retour à la liste</a>
</div>

<?php if (!$plombiers): ?>
  <div class="alert alert-error">Aucun utilisateur avec le rôle « <?= e(ROLE_PLOMBIER) ?> » n'existe encore. Créez ou approuvez d'abord un plombier.</div>
<?php endif; ?>

<?php if ($suggestion && !$isEdit): ?>
  <div class="card hint">
    <span><strong>Suggestion :</strong> <?= e($suggestion['prenom'] . ' ' . $suggestion['nom']) ?> est le plombier le moins chargé (<?= (int)$suggestion['charge'] ?> zone(s) active(s)).</span>
    <button type="button" class="btn btn-sm btn-ghost" id="use-suggestion" data-id="<?= (int)$suggestion['id'] ?>">Sélectionner</button>
  </div>
<?php endif; ?>

<div class="card">
<form class="form" method="post" novalidate data-validate action="<?= e(url('admin-affectations', $isEdit ? 'update' : 'store')) ?>">
  <?= csrf_field() ?>
  <?php if ($isEdit): ?><input type="hidden" name="id_affectation" value="<?= (int)$data['id_affectation'] ?>"><?php endif; ?>

  <div class="grid-2">
    <label class="field">Zone *
      <select name="id_zone" data-rules='{"required":true,"requiredMsg":"Choisissez une zone."}'>
        <option value="">— Choisir —</option>
        <?php foreach ($zones as $z): ?>
          <option value="<?= (int)$z['id_zone'] ?>" <?= (string)$data['id_zone'] === (string)$z['id_zone'] ? 'selected' : '' ?>>
            <?= e($z['nom'] . ' (' . $z['code'] . ') — ' . (int)$z['nb_affectations'] . '/' . (int)$z['capacite_max'] . ($z['statut'] === 'inactive' ? ' — inactive' : '')) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?= $err('id_zone') ?>
    </label>
    <label class="field">Plombier *
      <select name="id_utilisateur" id="select-plombier" data-rules='{"required":true,"requiredMsg":"Choisissez un plombier."}'>
        <option value="">— Choisir —</option>
        <?php foreach ($plombiers as $p): ?>
          <option value="<?= (int)$p['id'] ?>" <?= (string)$data['id_utilisateur'] === (string)$p['id'] ? 'selected' : '' ?>>
            <?= e($p['prenom'] . ' ' . $p['nom'] . ' — ' . (int)$p['charge'] . ' zone(s) active(s)') ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?= $err('id_utilisateur') ?>
    </label>
    <label class="field">Date de début *
      <input type="date" name="date_debut" value="<?= e($data['date_debut']) ?>" data-rules='{"required":true}'>
      <?= $err('date_debut') ?>
    </label>
    <label class="field">Date de fin (optionnelle)
      <input type="date" name="date_fin" value="<?= e($data['date_fin']) ?>" data-rules='{"notBefore":"date_debut"}'>
      <?= $err('date_fin') ?>
    </label>
    <label class="field">Statut *
      <select name="statut" data-rules='{"required":true}'>
        <?php foreach (['active' => 'Active', 'suspendue' => 'Suspendue', 'terminee' => 'Terminée'] as $v => $l): ?>
          <option value="<?= $v ?>" <?= $data['statut'] === $v ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
      </select>
      <?= $err('statut') ?>
    </label>
  </div>

  <label class="field">Commentaire
    <textarea name="commentaire" rows="2" data-rules='{"max":255}'><?= e($data['commentaire']) ?></textarea>
    <?= $err('commentaire') ?>
  </label>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Enregistrer' : 'Affecter le plombier' ?></button>
    <a class="btn btn-ghost" href="<?= e(url('admin-affectations')) ?>">Annuler</a>
  </div>
</form>
</div>
<script>
document.getElementById('use-suggestion')?.addEventListener('click', function () {
  document.getElementById('select-plombier').value = this.dataset.id;
});
</script>

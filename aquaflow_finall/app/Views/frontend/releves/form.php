<?php $pageTitle = !empty($item['ID_RELEVE']) ? 'Modifier le relevé' : 'Enregistrer un relevé'; $item = $item ?? []; $latestIndexes = $latestIndexes ?? []; $fieldErrors = $fieldErrors ?? []; ?>
<?php if (!empty($formError)): ?><div class="flash error" role="alert"><?= e($formError) ?></div><?php endif; ?>
<div class="formbox">
  <div class="heading"><div><h2><?= e($pageTitle) ?></h2><p>Saisissez l’index affiché sur le compteur, pas la consommation.</p></div><a class="btn light" href="<?= af_url('releves') ?>">Retour</a></div>
  <form class="gridform" data-check novalidate method="post" action="<?= af_url('releve-save') ?>">
    <input type="hidden" name="af_csrf" value="<?= af_csrf() ?>">
    <?php if (!empty($item['ID_RELEVE'])): ?><input type="hidden" name="id" value="<?= (int)$item['ID_RELEVE'] ?>"><?php endif; ?>
    <label>Compteur *<select name="id_compteur" required><option value="">Choisir un compteur</option><?php foreach ($compteurs as $meter): ?>
      <option value="<?= (int)$meter['ID_COMPTEUR'] ?>" data-previous-index="<?= e($latestIndexes[(int)$meter['ID_COMPTEUR']] ?? '') ?>" <?= (string)($item['ID_COMPTEUR'] ?? '') === (string)$meter['ID_COMPTEUR'] ? 'selected' : '' ?>><?= e($meter['NUMERO_SERIE'] . ' — ' . $meter['VILLE']) ?></option>
    <?php endforeach; ?></select><?php if (!empty($fieldErrors['id_compteur'])): ?><small class="field-error"><?= e($fieldErrors['id_compteur']) ?></small><?php endif; ?></label>
    <label>Date du relevé *<input type="date" name="date_releve" value="<?= isset($item['DATE_RELEVE']) && $item['DATE_RELEVE'] !== '' ? e(date('Y-m-d', strtotime($item['DATE_RELEVE']))) : date('Y-m-d') ?>" required><?php if (!empty($fieldErrors['date_releve'])): ?><small class="field-error"><?= e($fieldErrors['date_releve']) ?></small><?php endif; ?></label>
    <label>Index relevé (m³) *<input type="number" step="0.01" min="0" name="valeur_index" value="<?= e($item['VALEUR_INDEX'] ?? '') ?>" required><?php if (!empty($fieldErrors['valeur_index'])): ?><small class="field-error"><?= e($fieldErrors['valeur_index']) ?></small><?php endif; ?></label>
    <label class="wide">Observation<textarea name="observation" rows="3" maxlength="250"><?= e($item['OBSERVATION'] ?? '') ?></textarea><?php if (!empty($fieldErrors['observation'])): ?><small class="field-error"><?= e($fieldErrors['observation']) ?></small><?php endif; ?><small>250 caractères maximum.</small></label>
    <div class="info wide">Règle métier : consommation = nouvel index − dernier index enregistré pour ce compteur. Un index identique est autorisé (consommation de 0 m³).</div>
    <div class="wide"><button class="btn primary" type="submit">Enregistrer</button></div>
  </form>
</div>

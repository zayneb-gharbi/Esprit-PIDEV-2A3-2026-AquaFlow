<?php
// frontoffice/pages/rapport_form.php : formulaire ajouter / modifier un rapport d'intervention (HTML pur)
// variables : $u, $intervention, $rapport (null = ajout), $values, $errors
$action = $rapport
    ? 'index.php?page=rapport-edit&id=' . (int) $rapport['id_rapport']
    : 'index.php?page=rapport-new&id=' . (int) $intervention['id_intervention'];
?>
<style>
    .form-group textarea {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid var(--border);
        border-radius: 8px;
        font-size: 12px;
        font-family: inherit;
        box-sizing: border-box;
    }
</style>

<div class="card narrow intervention-module">

    <h1><?= $rapport ? 'Modifier le rapport' : 'Nouveau rapport' ?></h1>
    <p class="sub">Intervention #<?= (int) $intervention['id_intervention'] ?> — <?= e($intervention['titre']) ?></p>

    <?php if (!empty($errors['general'])) { ?>
        <div class="message error"><?= e($errors['general']) ?></div>
    <?php } ?>

    <form method="post" action="<?= e($action) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <div class="form-group">
            <label for="description_travaux">Compte rendu des travaux réalisés</label>
            <textarea id="description_travaux" name="description_travaux" rows="5" minlength="10" maxlength="2000" required><?= e($values['description_travaux']) ?></textarea>
            <p class="field-error"><?= e($errors['description_travaux'] ?? '') ?></p>
        </div>

        <div class="form-group">
            <label for="materiel_preset">Matériel utilisé (facultatif)</label>
            <?php $materials = ['Clé à molette', 'Pince multiprise', 'Tournevis', 'Coupe-tube', 'Ruban téflon', 'Joint / raccord', 'Tuyau', 'Robinet', 'Pompe', 'Autre']; $savedMaterial = $values['materiel_utilise']; ?>
            <select id="materiel_preset">
                <option value="">Choisir le matériel</option>
                <?php foreach ($materials as $m): ?><option value="<?= e($m) ?>" <?= ($savedMaterial === $m || ($m === 'Autre' && $savedMaterial !== '' && !in_array($savedMaterial, $materials, true))) ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
            </select>
            <input type="text" id="materiel_autre" maxlength="255" placeholder="Préciser le matériel" value="<?= e(in_array($savedMaterial, $materials, true) ? '' : $savedMaterial) ?>">
            <input type="hidden" id="materiel_utilise" name="materiel_utilise" value="<?= e($savedMaterial) ?>">
            <p class="field-error"><?= e($errors['materiel_utilise'] ?? '') ?></p>
        </div>

        <div class="form-group">
            <label for="duree_minutes">Durée des travaux (en minutes)</label>
            <input type="number" id="duree_minutes" name="duree_minutes" min="1" max="1440" required value="<?= e($values['duree_minutes']) ?>">
            <p class="field-error"><?= e($errors['duree_minutes'] ?? '') ?></p>
        </div>

        <div class="modal-actions">
            <a class="btn-light" href="index.php?page=intervention&amp;id=<?= (int) $intervention['id_intervention'] ?>">Annuler</a>
            <button type="submit" class="btn">Enregistrer</button>
        </div>
    </form>

</div>

<script>
(function () {
  var preset = document.getElementById('materiel_preset');
  var other = document.getElementById('materiel_autre');
  var hidden = document.getElementById('materiel_utilise');
  function syncMaterial() {
    if (!preset || !hidden) return;
    hidden.value = preset.value === 'Autre' ? (other.value || '') : preset.value;
  }
  if (preset) preset.addEventListener('change', function () { if (other) other.hidden = preset.value !== 'Autre'; syncMaterial(); });
  if (other) { other.hidden = !preset || preset.value !== 'Autre'; other.addEventListener('input', syncMaterial); }
  if (preset) preset.addEventListener('change', syncMaterial);
  var form = document.querySelector('.card form');
  if (form) form.addEventListener('submit', syncMaterial);
})();
</script>

<?php
// frontoffice/pages/intervention_form.php : formulaire ajouter / modifier une intervention (HTML pur)
// variables : $u, $intervention (null = ajout), $values, $errors, $plombiers, $signalements, $statuts
$action = $intervention
    ? 'index.php?page=intervention-edit&id=' . (int) $intervention['id_intervention']
    : 'index.php?page=intervention-new';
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

    <h1><?= $intervention ? 'Modifier l\'intervention #' . (int) $intervention['id_intervention'] : 'Nouvelle intervention' ?></h1>
    <p class="sub">Une intervention peut référencer un signalement existant et un plombier affecté.</p>

    <?php if (!empty($errors['general'])) { ?>
        <div class="message error"><?= e($errors['general']) ?></div>
    <?php } ?>

    <form method="post" action="<?= e($action) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <div class="form-group">
            <label for="titre">Titre</label>
            <input type="text" id="titre" name="titre" minlength="3" required maxlength="150" value="<?= e($values['titre']) ?>">
            <p class="field-error"><?= e($errors['titre'] ?? '') ?></p>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <div id="intervention-editor" class="editor-box"></div><div id="editor-warning" class="badword-warning">Attention : ce texte contient des mots inappropriés. Veuillez le modifier avant de l’envoyer.</div><textarea id="description" name="description" rows="4" maxlength="1000" hidden><?= e($values['description']) ?></textarea><small class="editor-help">Rédigez la description avec les outils de mise en forme.</small>
            <p class="field-error"><?= e($errors['description'] ?? '') ?></p>
        </div>

        <div class="form-group">
            <label for="materiel_prevu">Matériel prévu</label>
            <?php $plannedMaterials = ['Clé à molette', 'Pince multiprise', 'Tournevis', 'Coupe-tube', 'Ruban téflon', 'Joint / raccord', 'Tuyau', 'Robinet', 'Pompe', 'Autre']; ?>
            <select id="materiel_prevu" name="materiel_prevu">
                <option value="">Choisir le matériel</option>
                <?php foreach ($plannedMaterials as $m): ?><option value="<?= e($m) ?>" <?= ($values['materiel_prevu'] ?? '') === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
            </select>
            <p class="field-error"><?= e($errors['materiel_prevu'] ?? '') ?></p>
        </div>

        <div class="form-group">
            <label for="date_intervention">Date de l'intervention</label>
            <input type="date" id="date_intervention" name="date_intervention" required value="<?= e($values['date_intervention']) ?>">
            <p class="field-error"><?= e($errors['date_intervention'] ?? '') ?></p>
        </div>

        <div class="form-group">
            <label for="statut">Statut</label>
            <select id="statut" name="statut">
                <?php foreach ($statuts as $cle => $libelle) { ?>
                    <option value="<?= e($cle) ?>" <?= $values['statut'] === $cle ? 'selected' : '' ?>><?= e($libelle) ?></option>
                <?php } ?>
            </select>
            <p class="field-error"><?= e($errors['statut'] ?? '') ?></p>
        </div>

        <div class="form-group">
            <label for="id_plombier">Plombier affecté</label>
            <select id="id_plombier" name="id_plombier">
                <option value="">Aucun</option>
                <?php foreach ($plombiers as $p) { ?>
                    <option value="<?= (int) $p['id_user'] ?>" <?= $values['id_plombier'] === (string) $p['id_user'] ? 'selected' : '' ?>>
                        <?= e($p['prenom'] . ' ' . $p['nom']) ?>
                    </option>
                <?php } ?>
            </select>
            <p class="field-error"><?= e($errors['id_plombier'] ?? '') ?></p>
        </div>

        <div class="form-group">
            <label for="id_signalement">Signalement concerné</label>
            <select id="id_signalement" name="id_signalement">
                <option value="">Aucun</option>
                <?php foreach ($signalements as $s) { ?>
                    <option value="<?= (int) $s['id_signalement'] ?>" <?= $values['id_signalement'] === (string) $s['id_signalement'] ? 'selected' : '' ?>>
                        #<?= (int) $s['id_signalement'] ?> — <?= e($s['ville'] . ', ' . $s['adresse']) ?>
                    </option>
                <?php } ?>
            </select>
            <p class="field-error"><?= e($errors['id_signalement'] ?? '') ?></p>
        </div>

        <div class="modal-actions">
            <a class="btn-light" href="index.php?page=interventions">Annuler</a>
            <button type="submit" class="btn">Enregistrer</button>
        </div>
    </form>

</div>

<script src="https://cdn.jsdelivr.net/npm/@editorjs/editorjs@2.30.8"></script>
<script>
(function () {
  var hidden = document.getElementById('description');
  var holder = document.getElementById('intervention-editor');
  var form = holder ? holder.closest('form') : null;
  var warning = document.getElementById('editor-warning');
  if (!hidden || !holder || !form) return;
  // sans connexion Internet, Editor.js n'est pas chargé : on garde la zone de texte simple
  if (!window.EditorJS) { hidden.hidden = false; holder.hidden = true; return; }
  var safeText = hidden.value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  var initial = hidden.value ? {blocks:[{type:'paragraph',data:{text:safeText}}]} : {blocks:[]};
  var editor = new EditorJS({holder:'intervention-editor',placeholder:'Décrivez la tâche et les travaux attendus...',data:initial,tools:{}});
  holder.addEventListener('input', function () { var text = holder.innerText.toLocaleLowerCase('fr'); var bad = ['fuck','fucking','motherfucker','shit','bullshit','bitch','bastard','asshole','dickhead','dick','pussy','merde','putain','connard','connasse','encule','enculee','salope','pute','bordel','fdp','zebi','zebbi','zab','nik','nikom','nikmok','nikomha','kos om','kos omek','9a7ba','9ahba','kahba','3asba','hmar','bhim','mnik','mnayek'].some(function(w){ return new RegExp('(^|[^a-z0-9à-ÿ])' + w + '($|[^a-z0-9à-ÿ])','i').test(text); }); if (warning) warning.classList.toggle('visible', bad); });
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    editor.save().then(function (output) {
      var plain = (output.blocks || []).map(function (block) { return (block.data && block.data.text) || ''; }).join(' ').replace(/<[^>]*>/g,' ').trim();
      if (plain.length < 10 || plain.length > 1000) {
        if (window.Swal) Swal.fire({icon:'warning',title:'Description invalide',text:'La description doit contenir entre 10 et 1000 caractères.'});
        else alert('La description doit contenir entre 10 et 1000 caractères.');
        return;
      }
      var badWords = ['fuck','fucking','motherfucker','shit','bullshit','bitch','bastard','asshole','dickhead','dick','pussy','merde','putain','connard','connasse','encule','enculee','salope','pute','bordel','fdp','zebi','zebbi','zab','nik','nikom','nikmok','nikomha','kos om','kos omek','9a7ba','9ahba','kahba','3asba','hmar','bhim','mnik','mnayek'];
      var lower = plain.toLocaleLowerCase('fr');
      if (badWords.some(function (word) { return new RegExp('(^|[^a-z0-9à-ÿ])' + word + '($|[^a-z0-9à-ÿ])', 'i').test(lower); })) {
        if (window.Swal) Swal.fire({icon:'warning',title:'Texte à corriger',text:'Votre description contient des mots inappropriés.'});
        else alert('Votre description contient des mots inappropriés.');
        return;
      }
      hidden.value = JSON.stringify(output);
      form.submit();
    }).catch(function () { if (window.Swal) Swal.fire({icon:'error',title:'Erreur',text:'Impossible de lire la description.'}); });
  });
})();
</script>

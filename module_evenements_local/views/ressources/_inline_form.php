<?php /* Formulaire d'ajout de ressource intégré au cadre d'un événement ($evId) — administrateur uniquement */ ?>
<form method="post" action="admin.php?c=ressource&a=create&evenement_id=<?= (int)$evId ?>" class="inline-form" novalidate data-validate>
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <input type="hidden" name="evenement_id" value="<?= (int)$evId ?>">
  <input name="nom" data-rules="required|min:2|max:100" placeholder="Nom de la ressource" maxlength="100">
  <select name="type"><?php foreach (RessourceEvenement::TYPES as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select>
  <input type="number" name="quantite" data-rules="required|int:1:10000" min="1" value="1" title="Quantité">
  <input name="cout_unitaire" data-rules="required|num:0:1000000" value="0" title="Coût unitaire (DT)">
  <select name="statut"><?php foreach (RessourceEvenement::STATUTS as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select>
  <button class="btn">+ Ajouter</button>
</form>

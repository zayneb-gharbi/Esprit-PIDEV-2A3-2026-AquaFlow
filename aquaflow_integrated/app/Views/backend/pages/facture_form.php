<section class="billing"><p class="bill-eyebrow">AQUAFLOW · ADMINISTRATION</p><h1><?= $id?'Modifier le brouillon':'Créer une facture' ?></h1><p>Enregistre les informations, ajoute les lignes puis émets la facture.</p>
<?php if ($error) { ?><p class="bill-alert" role="alert"><?= e($error) ?></p><?php } ?>
<form method="post" action="index.php?page=facture-form" class="bill-card bill-form">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="id" value="<?= $id?:'' ?>">
<label>Citoyen<select required name="id_user"><option value="">Choisir un citoyen actif</option><?php foreach ($citoyens as $c) { ?><option value="<?= (int)$c['id_user'] ?>" <?= (string)($f['id_user']??'')===(string)$c['id_user']?'selected':'' ?>><?= e($c['prenom'].' '.$c['nom'].' — '.$c['email']) ?></option><?php } ?></select></label>
<label>Référence unique<input required name="reference" maxlength="50" pattern="[A-Za-z0-9][A-Za-z0-9_-]{0,49}" placeholder="FAC-2026-001" value="<?= e($f['reference']??'') ?>"></label>
<?php foreach (['periode_debut'=>'Début de période','periode_fin'=>'Fin de période','date_echeance'=>'Date limite de paiement'] as $key=>$label) { ?><label><?= e($label) ?><input required type="date" name="<?= e($key) ?>" value="<?= e(substr($f[$key]??'',0,10)) ?>"></label><?php } ?>
<label>Consommation (m³)<input required type="number" min="0" max="99999999.99" step="0.01" name="consommation_m3" value="<?= e($f['consommation_m3']??'0') ?>"></label>
<div class="bill-actions"><button class="bill-button" type="submit">Enregistrer le brouillon</button><a href="index.php?page=factures">Retour</a></div></form></section>

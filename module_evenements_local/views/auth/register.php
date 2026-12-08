<?php $fe = fn($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : ''; ?>
<p class="eyebrow">ESPACE CITOYEN</p>
<h1>Créer un compte</h1>
<form method="post" action="index.php?a=register" class="form" novalidate data-validate>
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <div class="grid2">
    <label>Prénom <input name="prenom" value="<?= e($u->prenom) ?>" data-rules="required|name|min:2|max:50"><?= $fe('prenom') ?></label>
    <label>Nom <input name="nom" value="<?= e($u->nom) ?>" data-rules="required|name|min:2|max:50"><?= $fe('nom') ?></label>
  </div>
  <label>Adresse e-mail <input name="email" value="<?= e($u->email) ?>" data-rules="required|email|max:120"><?= $fe('email') ?></label>
  <label>Téléphone <input name="telephone" value="<?= e($u->telephone) ?>" placeholder="22 123 456" data-rules="required|phone"><?= $fe('telephone') ?></label>
  <label>Mot de passe <input type="password" name="mot_de_passe" autocomplete="new-password" data-rules="required|password"><?= $fe('mot_de_passe') ?></label>
  <label>Confirmation <input type="password" name="confirmation" autocomplete="new-password" data-rules="required|match:mot_de_passe"><?= $fe('confirmation') ?></label>
  <button class="btn full">Créer mon compte</button>
</form>
<p class="alt">Déjà inscrit ? <a href="index.php?a=login">Se connecter</a></p>

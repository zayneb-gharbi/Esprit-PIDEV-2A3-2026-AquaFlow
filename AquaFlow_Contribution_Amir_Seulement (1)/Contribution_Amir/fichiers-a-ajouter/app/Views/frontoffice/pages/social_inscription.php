<div class="card">
<h1><?= $inscription?'Compléter mon inscription':'Connexion externe' ?></h1>
<?php if ($erreur) { ?><p role="alert"><?= e($erreur) ?></p><?php } ?>
<?php if ($inscription) { ?>
<p>Complète ton profil pour créer ton compte citoyen. Tu te reconnecteras avec le même service.</p>
<form method="post" action="index.php?page=social_inscription">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<label>Nom <input name="nom" required maxlength="100"></label>
<label>Prénom <input name="prenom" required maxlength="100"></label>
<label>Email <input name="email" type="email" required maxlength="150" value="<?= e($email) ?>" <?= !empty($_SESSION['social_new']['email'])?'readonly':'' ?>></label>
<label>Téléphone <input name="telephone" type="tel" required minlength="8" maxlength="20" pattern="[0-9+ ()\-]{8,20}"></label>
<button class="btn">Créer mon compte citoyen</button></form>
<?php } ?>
<a href="index.php?page=signin">Retour à la connexion</a>
</div>

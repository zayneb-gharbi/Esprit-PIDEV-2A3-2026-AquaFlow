<div class="card password-card">
<h1>Changer le mot de passe</h1>
<p class="password-hint">Confirmez votre mot de passe actuel avant d’en choisir un nouveau.</p>
<?php if (!empty($errors['general'])) { ?><p role="alert"><?= e($errors['general']) ?></p><?php } ?>
<form class="password-form" method="post" action="index.php?page=change_password" autocomplete="off">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<div class="password-field"><label for="current_password">Mot de passe actuel</label><input id="current_password" type="password" name="current_password" autocomplete="current-password" required><p class="field-error"><?= e($errors['current_password'] ?? '') ?></p></div>
<div class="password-field"><label for="new_password">Nouveau mot de passe</label><input id="new_password" type="password" name="new_password" autocomplete="new-password" required><p class="field-error"><?= e($errors['new_password'] ?? '') ?></p></div>
<div class="password-field"><label for="confirm_password">Confirmer le nouveau mot de passe</label><input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" required><p class="field-error"><?= e($errors['confirm_password'] ?? '') ?></p></div>
<p class="password-hint">Au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.</p>
<button class="btn" type="submit">Modifier le mot de passe</button>
</form><a class="password-back" href="index.php?page=profile">← Retour au profil</a>
</div>

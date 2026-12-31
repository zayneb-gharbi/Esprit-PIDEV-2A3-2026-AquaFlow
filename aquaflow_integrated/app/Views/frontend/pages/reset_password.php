<div class="card password-card">
<h1>Définir un nouveau mot de passe</h1>
<?php if ($completed) { ?>
<p role="status">Votre mot de passe a été réinitialisé. Vous pouvez maintenant vous connecter.</p>
<a class="btn" href="index.php?page=signin">Se connecter</a>
<?php } elseif ($validationFailed && empty($errors['general'])) { ?>
<p role="alert">Impossible de vérifier ce lien pour le moment. Veuillez réessayer plus tard.</p>
<a class="btn" href="index.php?page=forgot_password">Demander un nouveau lien</a>
<?php } elseif (!$tokenIsValid) { ?>
<p role="alert"><?= e($errors['general'] ?? 'Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouveau lien.') ?></p>
<a class="btn" href="index.php?page=forgot_password">Demander un nouveau lien</a>
<?php } else { ?>
<p class="password-hint">Choisissez un mot de passe sécurisé pour votre compte.</p>
<?php if (!empty($errors['general'])) { ?><p role="alert"><?= e($errors['general']) ?></p><?php } ?>
<form class="password-form" method="post" action="index.php?page=reset_password" autocomplete="off">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<input type="hidden" name="token" value="<?= e($token) ?>">
<div class="password-field"><label for="password">Nouveau mot de passe</label><input id="password" type="password" name="password" autocomplete="new-password" required><p class="field-error"><?= e($errors['password'] ?? '') ?></p></div>
<div class="password-field"><label for="confirm_password">Confirmer le mot de passe</label><input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" required><p class="field-error"><?= e($errors['confirm_password'] ?? '') ?></p></div>
<p class="password-hint">Au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.</p>
<button class="btn" type="submit">Réinitialiser mon mot de passe</button>
</form>
<?php } ?>
<a class="password-back" href="index.php?page=signin">← Retour à la connexion</a>
</div>

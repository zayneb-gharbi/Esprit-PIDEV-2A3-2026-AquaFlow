<div class="card password-card">
<h1>Mot de passe oublié</h1>
<p class="password-hint">Indiquez l’adresse e-mail associée à votre compte.</p>
<?php if ($sent) { ?><p role="status">Si cette adresse correspond à un compte actif, une demande de réinitialisation a été prise en compte. Consultez votre boîte et les courriers indésirables. Si aucun message n’arrive, contactez l’administrateur.</p><?php } ?>
<?php if (!empty($errors['general'])) { ?><p role="alert"><?= e($errors['general']) ?></p><?php } ?>
<?php if (!empty($mailLocal)) { ?><p class="password-hint">Mode de test local : aucun email ne sera envoyé. L’administrateur peut consulter le journal local.</p><?php } ?>
<form class="password-form" method="post" action="index.php?page=forgot_password">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<div class="password-field"><label for="email">Adresse e-mail</label><input id="email" type="email" name="email" value="<?= e($email) ?>" maxlength="150" autocomplete="email" required><p class="field-error"><?= e($errors['email'] ?? '') ?></p></div>
<button class="btn" type="submit">Envoyer le lien</button>
</form><a class="password-back" href="index.php?page=signin">← Retour à la connexion</a>
</div>

<div class="card">
<h1>Vérification en deux étapes</h1>
<p>Entre le code de Google Authenticator ou un code de secours pour accéder à ton compte.</p>
<?php if ($erreur) { ?><p role="alert"><?= e($erreur) ?></p><?php } ?>
<form method="post" action="index.php?page=verification">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<label for="code">Code de vérification</label>
<input id="code" name="code" autocomplete="one-time-code" maxlength="16" required pattern="([0-9]{6}|[a-f0-9]{16})">
<button class="btn" type="submit">Vérifier</button></form>
<a href="index.php?page=signin">Recommencer la connexion</a>
</div>

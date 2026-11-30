<div class="card">
<h1>Sécurité du compte</h1>
<?php if ($erreur) { ?><p role="alert"><?= e($erreur) ?></p><?php } ?>
<?php if ($codes) { ?><h2>Codes de secours</h2><p>Conserve-les dans un endroit privé. Chaque code ne fonctionne qu’une fois.</p><ul><?php foreach ($codes as $code) { ?><li><code><?= e($code) ?></code></li><?php } ?></ul><?php } ?>
<h2>Google Authenticator</h2>
<p><?= $active?'Activé : le code sera demandé à ta prochaine connexion.':'Facultatif : active-le pour protéger tes prochaines connexions.' ?></p>
<form method="post" action="index.php?page=securite">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
<?php if ($active) { ?>
<label for="code">Code actuel ou code de secours</label><input id="code" name="code" required maxlength="16" autocomplete="one-time-code">
<button class="btn" name="action" value="desactiver">Désactiver</button>
<?php } elseif ($setup) { ?>
<p>Dans Google Authenticator, choisis « Ajouter une clé de configuration », nomme le compte AquaFlow et sélectionne « Basée sur l’heure ».</p>
<p>Clé : <code><?= e($setup['secret']) ?></code></p>
<label for="code">Code à six chiffres affiché dans l’application</label><input id="code" name="code" required pattern="[0-9]{6}" maxlength="6" inputmode="numeric" autocomplete="one-time-code">
<button class="btn" name="action" value="activer">Confirmer l’activation</button>
<?php } else { ?><button class="btn" name="action" value="preparer">Configurer Google Authenticator</button><?php } ?>
</form>
<h2>Comptes associés</h2>
<?php foreach (['google'=>'Google','facebook'=>'Facebook'] as $provider=>$label) { ?>
<p><?= e($label) ?> : <?= in_array($provider,$services,true)?'associé':'non associé' ?></p>
<?php if (!in_array($provider,$services,true)) { ?>
<form method="post" action="index.php?page=oauth_start">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="provider" value="<?= e($provider) ?>">
<button class="btn" <?= $providers[$provider]?'':'disabled' ?>>Associer <?= e($label) ?></button></form>
<?php } } ?>
<p>Pour modifier la sécurité, utilise une connexion récente (moins de cinq minutes).</p>
</div>

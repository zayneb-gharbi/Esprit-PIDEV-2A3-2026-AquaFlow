<?php $admin = $espace === 'admin'; $action = $admin ? 'admin.php?a=login' : 'index.php?a=login'; ?>
<p class="eyebrow"><?= $admin ? 'CONSOLE ADMIN' : 'ESPACE CITOYEN' ?></p>
<h1>Connexion</h1>
<?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
<form method="post" action="<?= $action ?>" class="form" novalidate data-validate>
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <label>Adresse e-mail <input name="email" value="<?= e($email) ?>" autocomplete="username" data-rules="required|email"></label>
  <label>Mot de passe <input type="password" name="mot_de_passe" autocomplete="current-password" data-rules="required"></label>
  <button class="btn full">Se connecter</button>
</form>
<?php if (!$admin): ?><p class="alt">Pas encore de compte ? <a href="index.php?a=register">Créer un compte</a></p><?php endif; ?>

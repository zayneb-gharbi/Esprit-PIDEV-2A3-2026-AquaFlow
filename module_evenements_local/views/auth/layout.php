<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre ?? 'Connexion') ?> — NOVA Ville &amp; Eau</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="authpage">
<main class="authcard">
  <div class="brand dark">NOVA<small>VILLE &amp; EAU</small></div>
  <?php if ($f = flash()): ?><div class="alert <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
  <?= $content ?>
</main>
<script src="assets/validate.js" defer></script>
</body>
</html>

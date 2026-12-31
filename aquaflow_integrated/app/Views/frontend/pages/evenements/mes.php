<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="head"><div><p class="eyebrow"><?= espace_libelle() ?></p>
<h1>Mes événements</h1>
<p class="sub">Les événements auxquels vous êtes inscrit(e), avec votre billet.</p></div></div>
<div class="fcards">
<?php foreach ($rows as $r): $r['phase'] = phase($r); require __DIR__ . '/_carte.php'; endforeach; ?>
<?php if (!$rows): ?><div class="empty">Vous n'êtes inscrit(e) à aucun événement.<br><br><a class="btn" href="index.php?page=evenements">Voir les événements</a></div><?php endif; ?>
</div>
</div>

<div class="head"><div><p class="eyebrow">ESPACE CITOYEN</p>
<h1>Mes événements</h1>
<p class="sub">Les événements auxquels vous êtes inscrit(e), avec votre billet.</p></div></div>
<div class="fcards">
<?php foreach ($rows as $r): $r['phase'] = phase($r); require __DIR__ . '/_carte.php'; endforeach; ?>
<?php if (!$rows): ?><div class="empty">Vous n'êtes inscrit(e) à aucun événement.<br><br><a class="btn" href="index.php">Voir les événements</a></div><?php endif; ?>
</div>

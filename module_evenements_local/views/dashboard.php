<?php $admin = Auth::estAdmin(); $u = Auth::user(); ?>
<p class="eyebrow"><?= $admin ? 'ESPACE ADMINISTRATEUR' : 'ESPACE PLOMBIER' ?></p>
<h1>Bonjour, <?= e($u['prenom']) ?></h1>
<p class="sub">Vue d'ensemble de l'activité des événements.</p>
<div class="tiles">
  <div class="tile"><span class="ico">📅</span><div><small>Événements</small><b><?= (int)$st['total'] ?></b></div></div>
  <div class="tile t-warn"><span class="ico">⏳</span><div><small>En attente</small><b><?= (int)$st['attente'] ?></b></div></div>
  <div class="tile t-live"><span class="ico">🔴</span><div><small>En cours</small><b><?= (int)$st['en_cours'] ?></b></div></div>
  <div class="tile"><span class="ico">🗓️</span><div><small>Planifiés</small><b><?= (int)$st['planifies'] ?></b></div></div>
  <div class="tile t-ok"><span class="ico">✅</span><div><small>Terminés</small><b><?= (int)$st['termines'] ?></b></div></div>
  <div class="tile t-bad"><span class="ico">🚫</span><div><small>Annulés</small><b><?= (int)$st['annules'] ?></b></div></div>
  <div class="tile"><span class="ico">🧰</span><div><small>Ressources</small><b><?= (int)$st['ressources'] ?></b></div></div>
  <?php if ($admin): ?>
  <div class="tile"><span class="ico">👥</span><div><small>Participants</small><b><?= (int)$st['personnes'] ?></b></div></div>
  <div class="tile"><span class="ico">💰</span><div><small>Budget ressources</small><b class="money"><?= number_format((float)$st['budget'], 0, ',', ' ') ?> DT</b></div></div>
  <?php else: ?>
  <div class="tile t-bad"><span class="ico">✖</span><div><small>Rejetés</small><b><?= (int)$st['rejetes'] ?></b></div></div>
  <?php endif; ?>
</div>

<div class="cols">
  <section class="panel">
    <?php if ($admin): ?>
      <p class="eyebrow">À TRAITER</p><h2>File d'approbation</h2>
      <?php foreach ($attente as $r): ?>
      <div class="mini en_attente">
        <div><a href="admin.php?c=evenement&a=show&id=<?= $r['id'] ?>"><?= e($r['titre']) ?></a>
          <small><?= e(periode($r)) ?> · proposé par <?= e($r['createur'] ?? '—') ?></small></div>
        <div class="eactions">
          <form method="post" action="admin.php?c=evenement&a=approuver&id=<?= $r['id'] ?>"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="retour" value="dashboard"><button class="btn sm">Approuver</button></form>
          <form method="post" action="admin.php?c=evenement&a=rejeter&id=<?= $r['id'] ?>" onsubmit="return confirm('Rejeter cet événement ?')"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="retour" value="dashboard"><button class="btn sm ghost">Rejeter</button></form>
        </div>
      </div>
      <?php endforeach; if (!$attente): ?><div class="calm"><b>0</b><div><b>Rien en attente</b><small>Toutes les demandes ont été traitées.</small></div></div><?php endif; ?>
    <?php else: ?>
      <p class="eyebrow">MES PROPOSITIONS</p><h2>Mes événements</h2>
      <?php foreach (array_slice($mes, 0, 6) as $r): $ph = phase($r); ?>
      <div class="mini <?= e($ph) ?>"><div><a href="admin.php?c=evenement&a=show&id=<?= $r['id'] ?>"><?= e($r['titre']) ?></a><small><?= e(periode($r)) ?></small></div>
        <span class="badge <?= e($ph) ?>"><?= e(PHASES[$ph]) ?></span></div>
      <?php endforeach; if (!$mes): ?><p class="empty">Vous n'avez pas encore proposé d'événement.</p><?php endif; ?>
      <p><a class="btn" href="admin.php?c=evenement&a=create">+ Proposer un événement</a></p>
    <?php endif; ?>
  </section>

  <section class="panel">
    <p class="eyebrow">AGENDA</p><h2>En cours et prochains</h2>
    <?php foreach (array_merge($encours, $avenir) as $r): $ph = phase($r); ?>
    <div class="mini <?= e($ph) ?>"><div><a href="admin.php?c=evenement&a=show&id=<?= $r['id'] ?>"><?= e($r['titre']) ?></a><small><?= e($r['lieu']) ?> · <?= e(periode($r)) ?></small></div>
      <span class="badge <?= e($ph) ?>"><?= e(PHASES[$ph]) ?></span></div>
    <?php endforeach; if (!$encours && !$avenir): ?><p class="empty">Aucun événement à venir.</p><?php endif; ?>
  </section>
</div>

<?php if ($admin): ?>
<section class="panel">
  <p class="eyebrow">INSCRIPTIONS</p><h2>Dernières inscriptions</h2>
  <?php foreach ($derniers as $p): ?>
  <div class="mini"><div><b><?= e($p['prenom'] . ' ' . $p['nom']) ?></b>
    <small><a class="mail" href="mailto:<?= e($p['email']) ?>"><?= e($p['email']) ?></a> · <?= e($p['telephone']) ?> · <?= e($p['evenement_titre']) ?></small></div>
    <span class="badge"><?= (int)$p['nb_personnes'] ?> pers.</span></div>
  <?php endforeach; if (!$derniers): ?><p class="empty">Aucune inscription.</p><?php endif; ?>
</section>
<?php endif; ?>

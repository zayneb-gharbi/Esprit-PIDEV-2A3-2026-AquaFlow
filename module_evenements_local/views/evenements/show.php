<?php
$ph = phase($ev); $admin = Auth::estAdmin();
$aff = in_array($ev['statut'], ['en_attente', 'rejete'], true) ? $ev['statut'] : $ph;
?>
<div class="frame">
  <div class="frame-head">
    <div><h1><?= e($ev['titre']) ?></h1>
      <p class="muted">Par <?= e($ev['createur'] ?? '—') ?> · <?= e($ev['categorie']) ?></p></div>
    <span class="badge big <?= e($aff) ?>"><?= e(PHASES[$aff] ?? Evenement::STATUTS[$aff] ?? $aff) ?></span>
  </div>
  <div class="infos">
    <div><small>DATE</small><b><?= e(periode($ev)) ?></b></div>
    <div><small>LIEU</small><b><?= e($ev['lieu']) ?></b></div>
    <div><small>CAPACITÉ</small><b><?= (int)$ev['capacite_max'] ?> places</b></div>
    <div><small>DURÉE</small><b><?= e(duree($ev)) ?></b></div>
  </div>
  <p class="dtext"><?= nl2br(e($ev['description'])) ?></p>
  <div class="row">
    <?php if (Auth::peutGererEvenement($ev)): ?><a class="btn ghost" href="admin.php?c=evenement&a=edit&id=<?= $ev['id'] ?>">Modifier</a><?php endif; ?>
    <?php if ($admin && $ev['statut'] === 'en_attente'): ?>
      <form method="post" action="admin.php?c=evenement&a=approuver&id=<?= $ev['id'] ?>"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><button class="btn">Approuver</button></form>
      <form method="post" action="admin.php?c=evenement&a=rejeter&id=<?= $ev['id'] ?>" onsubmit="return confirm('Rejeter cet événement ?')"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><button class="btn ghost">Rejeter</button></form>
    <?php endif; ?>
    <a class="btn ghost" href="admin.php?c=evenement">← Retour</a>
  </div>

  <?php if ($admin): ?>
    <h2>Participants (<?= count($parts) ?>)</h2>
    <?php if ($parts): ?>
    <div class="table-wrap"><table>
      <tr><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Pers.</th><th>Inscrit le</th></tr>
      <?php foreach ($parts as $p): ?>
      <tr><td><?= e($p['prenom'] . ' ' . $p['nom']) ?></td>
        <td><a class="mail" href="mailto:<?= e($p['email']) ?>"><?= e($p['email']) ?></a></td>
        <td><a class="mail" href="tel:<?= e($p['telephone']) ?>"><?= e($p['telephone']) ?></a></td>
        <td><?= (int)$p['nb_personnes'] ?></td><td><?= e(date('d/m/Y H:i', strtotime($p['date_inscription']))) ?></td></tr>
      <?php endforeach; ?></table></div>
    <p><a class="btn ghost" href="admin.php?c=participation&a=export&evenement_id=<?= $ev['id'] ?>">⬇ Exporter en CSV</a></p>
    <?php else: ?><p class="empty">Aucun participant inscrit.</p><?php endif; ?>
  <?php endif; ?>
</div>

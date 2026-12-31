<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php
$ph = phase($ev);
$aff = in_array($ev['statut'], ['en_attente', 'rejete'], true) ? $ev['statut'] : $ph;
?>
<div class="frame">
  <div class="frame-head">
    <div><h1><?= e($ev['titre']) ?></h1>
      <p class="muted">Par <?= e($ev['createur'] ?? '—') ?> · <?= e($ev['categorie']) ?></p></div>
    <span class="badge big <?= e($aff) ?>"><?= e(PHASES[$aff] ?? \App\Models\Evenement::STATUTS[$aff] ?? $aff) ?></span>
  </div>
  <div class="infos">
    <div><small>DATE</small><b><?= e(periode($ev)) ?></b></div>
    <div><small>LIEU</small><b><?= e($ev['lieu']) ?></b></div>
    <div><small>CAPACITÉ</small><b><?= (int)$ev['capacite_max'] ?> places</b></div>
    <div><small>DURÉE</small><b><?= e(duree($ev)) ?></b></div>
  </div>
  <p class="dtext"><?= nl2br(e($ev['description'])) ?></p>
  <?php if (!empty($prep)): ?>
  <div class="prep">
    <h2>Indice de préparation : <?= (int)$prep['score'] ?>/100 <small class="muted">(minimum <?= (int)$prep['seuil'] ?> pour approuver)</small></h2>
    <div style="height:10px;max-width:420px;border-radius:6px;overflow:hidden;background:rgba(127,127,127,.25)"><div style="height:100%;width:<?= (int)$prep['score'] ?>%;background:<?= $prep['score'] >= $prep['seuil'] ? '#22c55e' : '#f59e0b' ?>"></div></div>
    <ul>
      <?php foreach ($prep['details'] as $d): ?><li><?= e($d['label']) ?> : <b><?= (int)$d['pts'] ?>/<?= (int)$d['max'] ?></b></li><?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
  <div class="row">
    <a class="btn ghost" href="index.php?page=admin-evenement-form&id=<?= $ev['id'] ?>">Modifier</a>
    <?php if ($ev['statut'] === 'en_attente'): ?>
      <form method="post" action="index.php?page=admin-evenement-approuver&id=<?= $ev['id'] ?>"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><button class="btn">Approuver</button></form>
      <form method="post" action="index.php?page=admin-evenement-rejeter&id=<?= $ev['id'] ?>" onsubmit="return confirm('Rejeter cet événement ?')"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><button class="btn ghost">Rejeter</button></form>
    <?php endif; ?>
    <a class="btn ghost" href="index.php?page=admin-evenements">← Retour</a>
  </div>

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
    <p><a class="btn ghost" href="index.php?page=admin-participants-export&evenement_id=<?= $ev['id'] ?>">⬇ Exporter vers Excel</a></p>
    <?php else: ?><p class="empty">Aucun participant inscrit.</p><?php endif; ?>
</div>
</div>

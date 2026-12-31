<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="head">
  <div>
    <p class="eyebrow">ESPACE ADMINISTRATEUR</p>
    <h1>Participants</h1>
    <p class="sub">Gérez la liste des participants et suivez leur participation aux événements.</p>
  </div>
  <a class="btn ghost" href="index.php?page=admin-participants-export&evenement_id=<?= (int)$ev ?>">⬇ Exporter vers Excel</a>
</div>
<form class="filters" method="get">
  <input type="hidden" name="page" value="admin-participants">
  <label class="search"><?= icone('recherche') ?><input type="text" name="q" placeholder="Rechercher nom, prénom, e-mail, téléphone" value="<?= e($q) ?>"></label>
  <select name="evenement_id"><option value="0">Tous les événements</option>
    <?php foreach ($events as $e1): ?><option value="<?= $e1['id'] ?>" <?= $ev == $e1['id'] ? 'selected' : '' ?>><?= e($e1['titre']) ?></option><?php endforeach; ?></select>
  <button class="btn dark"><?= icone('filtre') ?> Filtrer</button>
</form>
<?php
$by = [];
foreach ($rows as $r) $by[$r['evenement_id']][] = $r;
foreach ($events as $e1):
    if ($ev && $ev != $e1['id']) continue;
    if (in_array($e1['statut'], ['en_attente', 'rejete'], true)) continue;
    $list = $by[$e1['id']] ?? [];
    if ($q !== '' && !$list) continue;
    $cap = (int)$e1['capacite_max']; $ins = (int)$e1['inscrits']; $ph = phase($e1);
    $pct = $cap ? min(100, (int)round($ins * 100 / $cap)) : 0;
    $bcc = implode(',', array_column($list, 'email'));
?>
<section class="pcard">
  <div class="pcard-head">
    <span class="pavatar"><?= icone('participants') ?></span>
    <div class="pcard-info">
      <h2><a href="index.php?page=admin-evenement&id=<?= $e1['id'] ?>"><?= e($e1['titre']) ?></a></h2>
      <p class="meta"><span><?= icone('calendrier') ?> <?= e(periode($e1)) ?></span><span class="tk"><?= icone('billet') ?> <?= $ins ?>/<?= $cap ?> places</span></p>
      <div class="bar"><span style="width:<?= $pct ?>%"></span></div>
      <?php if ($list): ?><p><a class="mail" href="mailto:?bcc=<?= e($bcc) ?>&subject=<?= rawurlencode(($ph === 'annule' ? 'Annulation : ' : '') . $e1['titre']) ?>"><?= icone('enveloppe') ?> Écrire à tous les participants</a></p><?php endif; ?>
    </div>
    <span class="badge big <?= e($ph) ?>"><?= e(PHASES[$ph]) ?></span>
  </div>
  <?php if ($list): ?>
    <div class="table-wrap ptable"><table>
    <tr><th>Inscrit le</th><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Pers.</th><th>Actions</th></tr>
    <?php foreach ($list as $r): ?>
    <tr><td><?= e(date('d/m/Y H:i', strtotime($r['date_inscription']))) ?></td>
      <td><?= e($r['prenom'] . ' ' . $r['nom']) ?></td>
      <td><a class="mail" href="mailto:<?= e($r['email']) ?>"><?= icone('enveloppe') ?> <?= e($r['email']) ?></a></td>
      <td><a class="mail" href="tel:<?= e($r['telephone']) ?>"><?= icone('telephone') ?> <?= e($r['telephone']) ?></a></td>
      <td><?= (int)$r['nb_personnes'] ?></td>
      <td class="actions"><form method="post" action="index.php?page=admin-participation-supprimer&id=<?= $r['id'] ?>" onsubmit="return confirm('Supprimer cette inscription ?')">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="evenement_id" value="<?= (int)$ev ?>">
        <button class="btn sm ghost dangerline"><?= icone('corbeille') ?> Supprimer</button></form></td></tr>
    <?php endforeach; ?></table></div>
  <?php else: ?><p class="empty">Aucun participant.</p><?php endif; ?>
</section>
<?php endforeach; ?>
</div>

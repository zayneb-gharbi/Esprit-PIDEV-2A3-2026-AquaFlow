<div class="head"><div><p class="eyebrow">ESPACE ADMINISTRATEUR</p><h1>Participants</h1></div>
  <a class="btn ghost" href="admin.php?c=participation&a=export&evenement_id=<?= (int)$ev ?>">⬇ Exporter en CSV</a></div>
<form class="filters" method="get">
  <input type="hidden" name="c" value="participation">
  <input type="text" name="q" placeholder="Rechercher nom, prénom, e-mail, téléphone" value="<?= e($q) ?>">
  <select name="evenement_id"><option value="0">Tous les événements</option>
    <?php foreach ($events as $e1): ?><option value="<?= $e1['id'] ?>" <?= $ev == $e1['id'] ? 'selected' : '' ?>><?= e($e1['titre']) ?></option><?php endforeach; ?></select>
  <button class="btn ghost">Filtrer</button>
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
<section class="frame">
  <div class="frame-head">
    <div><h2><a href="admin.php?c=evenement&a=show&id=<?= $e1['id'] ?>"><?= e($e1['titre']) ?></a></h2>
      <p class="muted"><?= e(periode($e1)) ?> · 🎟️ <?= $ins ?>/<?= $cap ?> places</p>
      <div class="bar"><span style="width:<?= $pct ?>%"></span></div></div>
    <span class="badge big <?= e($ph) ?>"><?= e(PHASES[$ph]) ?></span>
  </div>
  <?php if ($list): ?>
    <p><a class="mail" href="mailto:?bcc=<?= e($bcc) ?>&subject=<?= rawurlencode(($ph === 'annule' ? 'Annulation : ' : '') . $e1['titre']) ?>">✉ Écrire à tous les participants</a></p>
    <div class="table-wrap"><table>
    <tr><th>Inscrit le</th><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Pers.</th><th></th></tr>
    <?php foreach ($list as $r): ?>
    <tr><td><?= e(date('d/m/Y H:i', strtotime($r['date_inscription']))) ?></td>
      <td><?= e($r['prenom'] . ' ' . $r['nom']) ?></td>
      <td><a class="mail" href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></td>
      <td><a class="mail" href="tel:<?= e($r['telephone']) ?>"><?= e($r['telephone']) ?></a></td>
      <td><?= (int)$r['nb_personnes'] ?></td>
      <td class="actions"><form method="post" action="admin.php?c=participation&a=delete&id=<?= $r['id'] ?>" onsubmit="return confirm('Supprimer cette inscription ?')">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="evenement_id" value="<?= (int)$ev ?>">
        <button class="link danger">Supprimer</button></form></td></tr>
    <?php endforeach; ?></table></div>
  <?php else: ?><p class="empty">Aucun participant.</p><?php endif; ?>
</section>
<?php endforeach; ?>

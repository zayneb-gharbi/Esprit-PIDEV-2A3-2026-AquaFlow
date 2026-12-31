<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="head">
  <div>
    <p class="eyebrow">ESPACE ADMINISTRATEUR</p>
    <h1>Événements</h1>
    <p class="sub">Organisez les événements et suivez leur calendrier et leurs inscriptions.</p>
  </div>
  <a class="btn" href="index.php?page=admin-evenement-form">+ Nouvel événement</a>
</div>

<div class="tiles">
  <div class="tile"><span class="ico"><?= icone('agenda') ?></span><div><small>Total événements</small><b><?= (int)$st['total'] ?></b></div></div>
  <div class="tile t-live"><span class="ico"><?= icone('horloge') ?></span><div><small>En cours</small><b><?= (int)$st['en_cours'] ?></b></div></div>
  <div class="tile t-ok"><span class="ico"><?= icone('calendrier') ?></span><div><small>À venir</small><b><?= (int)$st['planifies'] ?></b></div></div>
  <div class="tile"><span class="ico"><?= icone('approbation') ?></span><div><small>Terminés</small><b><?= (int)$st['termines'] ?></b></div></div>
</div>

<form class="filters" method="get">
  <input type="hidden" name="page" value="admin-evenements">
  <label class="search"><?= icone('recherche') ?><input type="text" name="q" placeholder="Rechercher titre ou lieu" value="<?= e($q) ?>"></label>
  <select name="statut"><option value="">Tous les statuts</option>
    <?php foreach (PHASES as $k => $l): ?><option value="<?= $k ?>" <?= $s === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <select name="tri">
    <?php foreach (['date_debut' => 'Date croissante', 'date_desc' => 'Date décroissante', 'titre' => 'Titre', 'capacite_max' => 'Capacité'] as $k => $l): ?>
      <option value="<?= $k ?>" <?= $t === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <button class="btn dark"><?= icone('filtre') ?> Filtrer</button>
</form>

<div class="tcard table-wrap">
<table>
  <tr><th>Événement</th><th>Lieu</th><th>Date</th><th>Inscriptions</th><th>Statut</th><th></th></tr>
<?php foreach ($rows as $r): $ph = phase($r); 
    $cap = (int)$r['capacite_max']; $ins = (int)$r['inscrits']; $pct = $cap ? min(100, (int)round($ins * 100 / $cap)) : 0;
    $aff = in_array($r['statut'], ['en_attente', 'rejete'], true) ? $r['statut'] : $ph; ?>
  <tr>
    <td><div class="cellico"><span class="rowico"><?= icone('calendrier') ?></span><div><a class="t1" href="index.php?page=admin-evenement&id=<?= $r['id'] ?>"><?= e($r['titre']) ?></a>
      <span class="t2"><?= e($r['categorie']) ?> · par <?= e($r['createur'] ?? '—') ?></span></div></div></td>
    <td><?= e($r['lieu']) ?></td>
    <td><?= e(date('d/m/Y', strtotime($r['date_debut']))) ?><span class="t2"><?= e(horaires($r)) ?></span></td>
    <td class="occ"><div class="bar"><span style="width:<?= $pct ?>%"></span></div><small><?= $ins ?> / <?= $cap ?> inscrits</small></td>
    <td><span class="badge <?= e($aff) ?>"><?= e(PHASES[$aff] ?? \App\Models\Evenement::STATUTS[$aff] ?? $aff) ?></span></td>
    <td><div class="actions">
      <a class="btn sm ghost" href="index.php?page=admin-evenement&id=<?= $r['id'] ?>">Détails</a>
        <a class="btn sm ghost" href="index.php?page=admin-evenement-form&id=<?= $r['id'] ?>">Modifier</a>
        <form method="post" action="index.php?page=admin-evenement-supprimer&id=<?= $r['id'] ?>" onsubmit="return confirm('Supprimer cet événement ?')"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><button class="btn sm ghost dangerline">Supprimer</button></form>
      <?php if ($r['statut'] === 'en_attente'): ?>
        <form method="post" action="index.php?page=admin-evenement-approuver&id=<?= $r['id'] ?>"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><button class="btn sm">Approuver</button></form>
        <form method="post" action="index.php?page=admin-evenement-rejeter&id=<?= $r['id'] ?>" onsubmit="return confirm('Rejeter cet événement ?')"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><button class="btn sm ghost">Rejeter</button></form>
      <?php endif; ?>
    </div></td>
  </tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="empty">Aucun événement.</td></tr><?php endif; ?>
</table>
</div>
</div>

<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="head"><div><p class="eyebrow"><?= espace_libelle() ?></p>
<h1>Ressources</h1>
<p class="sub">Retrouvez les ressources prévues pour chaque événement. Cette page est en consultation seule.</p></div></div>
<form class="filters" method="get">
  <input type="hidden" name="page" value="evenements-ressources">
  <label class="search"><?= icone('recherche') ?><input type="text" name="q" placeholder="Rechercher une ressource" value="<?= e($q) ?>"></label>
  <select name="type"><option value="">Tous les types</option>
    <?php foreach (\App\Models\RessourceEvenement::TYPES as $k => $l): ?><option value="<?= $k ?>" <?= $ty === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <select name="evenement_id"><option value="0">Tous les événements</option>
    <?php foreach ($events as $e1): ?><option value="<?= (int)$e1['id'] ?>" <?= $ev == $e1['id'] ? 'selected' : '' ?>><?= e($e1['titre']) ?></option><?php endforeach; ?></select>
  <button class="btn dark"><?= icone('filtre') ?> Filtrer</button>
</form>
<div class="fcards">
<?php foreach ($rows as $r):
    $ph = phase(['statut' => $r['evenement_statut'], 'date_debut' => $r['date_debut'], 'date_fin' => $r['date_fin']]); ?>
  <article class="fcard">
    <div class="fc-top">
      <h3><?= e($r['nom']) ?></h3>
      <span class="badge neutre"><?= ICONES[$r['type']] ?> <?= e(\App\Models\RessourceEvenement::TYPES[$r['type']]) ?></span>
    </div>
    <p class="fc-sub">Événement : <?= e($r['evenement_titre']) ?></p>
    <p class="fc-strong">Quantité : <?= (int)$r['quantite'] ?></p>
    <p class="edesc"><?= e(date('d/m/Y', strtotime($r['date_debut']))) ?> · <?= e(PHASES[$ph]) ?></p>
  </article>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="empty">Aucune ressource trouvée.</p><?php endif; ?>
</div>
</div>

<?php
/* Carte d'événement NOVA ($r avec 'phase' et 'inscrits') — jauge de places et accès au billet */
$reste = max(0, (int)$r['capacite_max'] - (int)$r['inscrits']);
$ouvrable = in_array($r['phase'], ['planifie', 'en_cours'], true);
$ouvert = $ouvrable && $reste > 0;
$j = jauge((int)$r['capacite_max'], (int)$r['inscrits']);
?>
<article class="fcard <?= e($r['phase']) ?>">
  <div class="fc-top">
    <span class="fc-ico"><?= icone('calendrier') ?></span>
    <div class="fc-titre"><h3><?= e($r['titre']) ?></h3>
      <p class="fc-sub"><?= e($r['categorie']) ?> · <?= e(date('d/m/Y', strtotime($r['date_debut']))) ?></p></div>
    <span class="badge <?= e($r['phase']) ?>"><?php if ($r['phase'] === 'en_cours'): ?><i class="dot"></i><?php endif; ?><?= e(PHASES[$r['phase']]) ?></span>
  </div>
  <p class="edesc"><?= e(texte_court($r['description'], 110)) ?></p>
  <ul class="ev-meta">
    <li><?= icone('lieu') ?> <?= e($r['lieu']) ?></li>
    <li><?= icone('horloge') ?> <?= e(horaires($r)) ?></li>
  </ul>
  <?php if ($ouvrable): ?>
    <div class="jauge <?= e($j['classe']) ?>"><div class="bar"><span style="width:<?= $j['pct'] ?>%"></span></div>
      <span class="jtxt"><?= icone('billet') ?> <?= (int)$r['inscrits'] ?>/<?= (int)$r['capacite_max'] ?> · <?= e($j['texte']) ?></span></div>
  <?php else: ?>
    <p class="fc-strong"><?= icone('billet') ?> <?= (int)$r['inscrits'] ?> inscrit<?= $r['inscrits'] > 1 ? 's' : '' ?> sur <?= (int)$r['capacite_max'] ?> places</p>
  <?php endif; ?>
  <?php if (isset($r['mes_places'])): ?><p class="mine">✓ Inscrit(e) : <?= (int)$r['mes_places'] ?> personne<?= $r['mes_places'] > 1 ? 's' : '' ?></p><?php endif; ?>
  <div class="cardbtns">
    <a class="btn ghost" href="index.php?page=evenement&id=<?= $r['id'] ?>">Voir les détails</a>
    <?php if ($ouvert && !isset($r['mes_places'])): ?><a class="btn" href="index.php?page=evenement&id=<?= $r['id'] ?>#inscription">Participer</a><?php endif; ?>
    <?php if (isset($r['mes_places']) && $r['phase'] !== 'annule'): ?><a class="btn" href="index.php?page=evenement-billet&id=<?= $r['id'] ?>"><?= icone('billet') ?> Mon billet</a><?php endif; ?>
  </div>
</article>

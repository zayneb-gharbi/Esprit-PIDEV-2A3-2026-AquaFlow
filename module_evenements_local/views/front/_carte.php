<?php
/* Carte d'événement NOVA ($r avec 'phase' et 'inscrits') */
$reste = max(0, (int)$r['capacite_max'] - (int)$r['inscrits']);
$ouvrable = in_array($r['phase'], ['planifie', 'en_cours'], true);
$ouvert = $ouvrable && $reste > 0;
?>
<article class="fcard <?= e($r['phase']) ?>">
  <div class="fc-top">
    <h3><?= e($r['titre']) ?></h3>
    <span class="badge <?= e($r['phase']) ?>"><?php if ($r['phase'] === 'en_cours'): ?><i class="dot"></i><?php endif; ?><?= e(PHASES[$r['phase']]) ?></span>
  </div>
  <p class="fc-sub"><?= e($r['categorie']) ?> · <?= e(date('d/m/Y', strtotime($r['date_debut']))) ?></p>
  <p class="edesc"><?= e(texte_court($r['description'], 110)) ?></p>
  <ul class="ev-meta">
    <li>📍 <?= e($r['lieu']) ?></li>
    <li>🕒 <?= e(horaires($r)) ?></li>
    <li>👥 <?= (int)$r['capacite_max'] ?> places</li>
    <li>🎟️ <?= $ouvrable ? ($reste > 0 ? $reste . ' restantes' : 'Complet') : (int)$r['inscrits'] . ' inscrits' ?></li>
  </ul>
  <?php if (isset($r['mes_places'])): ?><p class="mine">✓ Inscrit(e) : <?= (int)$r['mes_places'] ?> personne<?= $r['mes_places'] > 1 ? 's' : '' ?></p><?php endif; ?>
  <div class="cardbtns">
    <a class="btn ghost" href="index.php?a=show&id=<?= $r['id'] ?>">Voir les détails</a>
    <?php if ($ouvert && !isset($r['mes_places'])): ?><a class="btn" href="index.php?a=show&id=<?= $r['id'] ?>#inscription">Participer</a><?php endif; ?>
  </div>
</article>

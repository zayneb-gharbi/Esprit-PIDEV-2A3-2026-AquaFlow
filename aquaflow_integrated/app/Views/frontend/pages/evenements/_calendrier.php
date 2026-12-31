<?php
/* Calendrier mensuel partagé (admin et citoyen). Variables : $annee, $mois, $events, $base (URL avec « ? »), $lien (modèle sprintf avec %d) */
$semaines = calendrier_mois($annee, $mois, $events);
$prec = mois_voisin($annee, $mois, -1); $suiv = mois_voisin($annee, $mois, 1);
$aujourdhui = date('Y-m-d');
?>
<div class="cal-nav">
  <a class="btn ghost sm" href="<?= e($base) ?>&mois=<?= $prec ?>">‹ Précédent</a>
  <h2><?= e(MOIS_LONGS[$mois - 1] . ' ' . $annee) ?></h2>
  <a class="btn ghost sm" href="<?= e($base) ?>&mois=<?= $suiv ?>">Suivant ›</a>
  <a class="btn sm" href="<?= e($base) ?>">Aujourd'hui</a>
</div>
<div class="cal-wrap"><div class="cal">
  <?php foreach (JOURS_COURTS as $j): ?><div class="cal-h"><?= $j ?></div><?php endforeach; ?>
  <?php foreach ($semaines as $sem): foreach ($sem as $c): ?>
    <div class="cal-c<?= $c['dans'] ? '' : ' hors' ?><?= $c['date'] === $aujourdhui ? ' auj' : '' ?>">
      <span class="cal-n"><?= $c['num'] ?></span>
      <?php foreach (array_slice($c['events'], 0, 3) as $e1):
          $aff = in_array($e1['statut'], ['en_attente', 'rejete'], true) ? $e1['statut'] : phase($e1); ?>
        <a class="cal-e <?= e($aff) ?>" href="<?= e(sprintf($lien, $e1['id'])) ?>" title="<?= e($e1['titre']) ?>"><?= e(texte_court($e1['titre'], 24)) ?></a>
      <?php endforeach; ?>
      <?php if (count($c['events']) > 3): ?><span class="cal-plus">+<?= count($c['events']) - 3 ?> autre<?= count($c['events']) - 3 > 1 ? 's' : '' ?></span><?php endif; ?>
    </div>
  <?php endforeach; endforeach; ?>
</div></div>
<div class="cal-legende">
  <span><i class="lg planifie"></i>À venir</span><span><i class="lg en_cours"></i>En cours</span><span><i class="lg termine"></i>Terminé</span>
  <span><i class="lg annule"></i>Annulé</span><?php if (!empty($legendeAttente)): ?><span><i class="lg en_attente"></i>En attente</span><?php endif; ?>
</div>

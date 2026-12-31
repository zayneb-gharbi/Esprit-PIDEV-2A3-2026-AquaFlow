<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php
$code = code_billet($moi); $ph = phase($ev);
$n = (int)$moi['nb_personnes'];
?>
<div class="head noprint">
  <div>
    <p class="eyebrow"><?= espace_libelle() ?></p>
    <h1>Mon billet</h1>
    <p class="sub">Votre confirmation d'inscription, à présenter à l'entrée de l'événement.</p>
  </div>
  <div class="row">
    <button type="button" class="btn" onclick="window.print()"><?= icone('imprimer') ?> Imprimer</button>
    <a class="btn ghost" href="index.php?page=mes-evenements">← Mes événements</a>
  </div>
</div>
<div class="billet">
  <div class="billet-main">
    <p class="eyebrow">NOVA · VILLE &amp; EAU</p>
    <h2><?= e($ev['titre']) ?></h2>
    <p class="muted"><?= e($ev['categorie']) ?></p>
    <div class="billet-infos">
      <div><small>DATE</small><b><?= e(date('d/m/Y', strtotime($ev['date_debut']))) ?></b></div>
      <div><small>HORAIRES</small><b><?= e(horaires($ev)) ?></b></div>
      <div><small>LIEU</small><b><?= e($ev['lieu']) ?></b></div>
      <div><small>PARTICIPANT</small><b><?= e($pt['prenom'] . ' ' . $pt['nom']) ?></b></div>
      <div><small>PLACES</small><b><?= $n ?> personne<?= $n > 1 ? 's' : '' ?></b></div>
      <div><small>STATUT</small><b><?= e(PHASES[$ph] ?? '') ?></b></div>
    </div>
  </div>
  <div class="billet-stub">
    <small>CODE DE RÉSERVATION</small>
    <b class="billet-code"><?= e($code) ?></b>
    <?= code_barres($code) ?>
    <small>Inscrit le <?= e(date('d/m/Y', strtotime($moi['date_inscription']))) ?></small>
  </div>
</div>
</div>

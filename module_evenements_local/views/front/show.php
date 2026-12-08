<?php
$ph = phase($ev); $d = strtotime($ev['date_debut']);
$cap = (int)$ev['capacite_max']; $reste = max(0, $cap - $inscrits);
$pct = $cap ? min(100, (int)round($inscrits * 100 / $cap)) : 0;
$ouvrable = in_array($ph, ['planifie', 'en_cours'], true);
$max = max(1, min(5, $reste));
$fe = fn($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : '';
$msgFerme = ['annule' => 'Cet événement est annulé : les inscriptions sont fermées.', 'termine' => 'Cet événement est terminé : les inscriptions sont closes.'];
?>
<a class="back" href="index.php">← Retour aux événements</a>
<div class="dgrid">
  <div>
    <div class="dhead">
      <div>
        <p class="eyebrow"><?= e(mb_strtoupper($ev['categorie'])) ?></p>
        <h1><?= e($ev['titre']) ?></h1>
      </div>
      <span class="badge big <?= e($ph) ?>"><?php if ($ph === 'en_cours'): ?><i class="dot"></i><?php endif; ?><?= e(PHASES[$ph]) ?></span>
    </div>
    <p class="dtext"><?= nl2br(e($ev['description'])) ?></p>

    <div class="infos">
      <div><small>DATE</small><b><?= e(date('d/m/Y', $d)) ?></b></div>
      <div><small>HORAIRES</small><b><?= e(horaires($ev)) ?></b></div>
      <div><small>LIEU</small><b><?= e($ev['lieu']) ?></b></div>
      <div><small>PLACES DISPONIBLES</small><b><?= $reste ?> sur <?= $cap ?></b></div>
    </div>
  </div>

  <aside>
    <div class="scard" id="inscription">
      <div class="shead"><b>Inscription</b><span class="badge <?= e($ph) ?>"><?= e(PHASES[$ph]) ?></span></div>
      <p class="places"><b><?= $inscrits ?> sur <?= $cap ?> places</b></p>
      <div class="bar"><span style="width:<?= $pct ?>%"></span></div>
      <p class="muted small"><?= $reste ?> place<?= $reste > 1 ? 's' : '' ?> restante<?= $reste > 1 ? 's' : '' ?></p>
      <?php if (!empty($err['global'])): ?><div class="warn"><b><?= e($err['global']) ?></b></div><?php endif; ?>

      <?php if ($moi): ?>
        <div class="okbox"><b>✓ Vous êtes inscrit(e)</b><p><?= (int)$moi['nb_personnes'] ?> personne<?= $moi['nb_personnes'] > 1 ? 's' : '' ?> · <a class="mail" href="index.php?a=mes">Mes événements</a></p></div>
      <?php elseif (!$ouvrable): ?>
        <div class="warn"><b><?= e($msgFerme[$ph] ?? 'Inscriptions fermées.') ?></b></div>
      <?php elseif ($reste <= 0): ?>
        <div class="warn"><b>Événement complet.</b></div>
      <?php else: ?>
        <form method="post" action="index.php?a=participer&id=<?= (int)$ev['id'] ?>" class="pform" novalidate data-validate>
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <div class="grid2">
            <label>Prénom
              <input name="prenom" value="<?= e($part->prenom) ?>" maxlength="50" data-rules="required|name|min:2|max:50"><?= $fe('prenom') ?></label>
            <label>Nom
              <input name="nom" value="<?= e($part->nom) ?>" maxlength="50" data-rules="required|name|min:2|max:50"><?= $fe('nom') ?></label>
          </div>
          <label>Adresse e-mail
            <input name="email" type="email" value="<?= e($part->email) ?>" maxlength="120" data-rules="required|email|max:120"><?= $fe('email') ?></label>
          <label>Téléphone
            <input name="telephone" value="<?= e($part->telephone) ?>" placeholder="22 123 456" data-rules="required|phone"><?= $fe('telephone') ?></label>
          <label>Nombre de personnes
            <input type="number" name="nb_personnes" min="1" max="<?= $max ?>" value="<?= max(1, min($nb, $max)) ?>" data-rules="required|int:1:<?= $max ?>"><?= $fe('nb_personnes') ?></label>
          <button class="btn full">Participer</button>
        </form>
      <?php endif; ?>
    </div>
  </aside>
</div>

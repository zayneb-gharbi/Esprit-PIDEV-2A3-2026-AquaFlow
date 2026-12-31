<div class="ev-module">
<?php if (!empty($flash)): ?><div class="alert <?= $flash['type'] === 'error' ? 'err' : 'ok' ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<?php
$ph = phase($ev); $d = strtotime($ev['date_debut']);
$cap = (int)$ev['capacite_max']; $reste = max(0, $cap - $inscrits);
$pct = $cap ? min(100, (int)round($inscrits * 100 / $cap)) : 0;
$ouvrable = in_array($ph, ['planifie', 'en_cours'], true);
$max = max(1, min(5, $reste));
$fe = fn($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : '';
$msgFerme = ['annule' => 'Cet événement est annulé : les inscriptions sont fermées.', 'termine' => 'Cet événement est terminé : les inscriptions sont closes.'];
?>
<a class="back" href="index.php?page=evenements">← Retour aux événements</a>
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
      <?php $j = jauge($cap, $inscrits); ?>
      <p class="places"><b><?= $inscrits ?> sur <?= $cap ?> places</b></p>
      <div class="jauge <?= e($j['classe']) ?>"><div class="bar"><span style="width:<?= $j['pct'] ?>%"></span></div><span class="jtxt"><?= e($j['texte']) ?></span></div>
      <?php if (!empty($err['global'])): ?><div class="warn"><b><?= e($err['global']) ?></b></div><?php endif; ?>

      <?php if ($moi): ?>
        <div class="okbox"><b>✓ Vous êtes inscrit(e)</b><p><?= (int)$moi['nb_personnes'] ?> personne<?= $moi['nb_personnes'] > 1 ? 's' : '' ?> · <a class="mail" href="index.php?page=mes-evenements">Mes événements</a></p><p><a class="btn sm" href="index.php?page=evenement-billet&id=<?= (int)$ev['id'] ?>"><?= icone('billet') ?> Voir mon billet</a></p>
        <?php if ($moi['annulable'] && $ph !== 'termine'): ?>
          <form method="post" action="index.php?page=evenement-annuler&id=<?= (int)$ev['id'] ?>" onsubmit="return confirm('Annuler votre inscription ?')">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <button class="btn sm ghost dangerline">Annuler mon inscription</button>
            <p><small>Possible pendant 24 heures après l'inscription.</small></p>
          </form>
        <?php else: ?><p><small>Annulation fermée.</small></p><?php endif; ?></div>
      <?php elseif (!$ouvrable): ?>
        <div class="warn"><b><?= e($msgFerme[$ph] ?? 'Inscriptions fermées.') ?></b></div>
      <?php elseif ($reste <= 0): ?>
        <div class="warn"><b>Événement complet.</b></div>
      <?php else: ?>
        <form method="post" action="index.php?page=evenement-participer&id=<?= (int)$ev['id'] ?>" class="pform" novalidate data-validate>
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <label>Nombre de personnes
            <input type="number" name="nb_personnes" min="1" max="<?= $max ?>" value="<?= max(1, min($nb, $max)) ?>" data-rules="required|int:1:<?= $max ?>"><?= $fe('nb_personnes') ?></label>
          <button class="btn full">Participer</button>
        </form>
      <?php endif; ?>
    </div>
  </aside>
</div>
</div>
<script src="app/Views/assets/js/evenements.js" defer></script>

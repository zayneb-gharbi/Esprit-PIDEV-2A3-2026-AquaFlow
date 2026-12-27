<div class="zn-module">
<?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php endif; ?>
<div class="page-head">
  <div><p class="eyebrow">Espace citoyen</p><h1>Zones d'intervention</h1>
  <p class="muted">Retrouvez les plombiers de la SONEDE qui interviennent dans chaque zone.</p></div>
</div>

<div class="card">
  <form class="filters" method="get" action="<?= e(BASE_URL) ?>">
    <input type="hidden" name="page" value="zones">
    <input type="search" name="q" placeholder="Rechercher une zone ou un code" value="<?= e($filtres['q']) ?>">
    <select name="gouvernorat">
      <option value="">Tous les gouvernorats</option>
      <?php foreach (gouvernorats() as $g): ?><option <?= $filtres['gouvernorat'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-ghost" type="submit">Filtrer</button>
  </form>
</div>

<?php if (!$zones): ?>
  <div class="card"><p class="empty">Aucune zone active ne correspond à votre recherche.</p></div>
<?php endif; ?>

<div class="zone-grid">
<?php foreach ($zones as $z): $pl = $plombiersParZone[$z['id_zone']] ?? []; ?>
  <article class="card zone-card">
    <header>
      <div><h2><a class="card-link" href="<?= e(zurl('zones', 'show', ['id' => $z['id_zone']])) ?>"><?= e($z['nom']) ?></a></h2><small class="muted"><?= e($z['code']) ?> · <?= e($z['gouvernorat']) ?></small></div>
      <span class="badge b-<?= e($z['priorite']) ?>"><?= e(ucfirst($z['priorite'])) ?></span>
    </header>
    <?php if ($z['description']): ?><p class="muted"><?= e($z['description']) ?></p><?php endif; ?>
    <h3>Plombiers en service (<?= count($pl) ?>)</h3>
    <?php if (!$pl): ?>
      <p class="muted">Aucun plombier affecté pour le moment.</p>
    <?php else: ?>
      <ul class="plist">
        <?php foreach ($pl as $p): ?>
          <li><span class="avatar sm"><?= e(strtoupper(mb_substr($p['plombier_prenom'], 0, 1, 'UTF-8') . mb_substr($p['plombier_nom'], 0, 1, 'UTF-8'))) ?></span>
              <span><strong><?= e($p['plombier_prenom'] . ' ' . $p['plombier_nom']) ?></strong><br><small class="muted">depuis le <?= e(fmt_date($p['date_debut'])) ?></small></span></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
</div>
</div>

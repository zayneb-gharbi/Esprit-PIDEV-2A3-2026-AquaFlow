<?php
$sgRole = $u['role'];
$sgLabels = \App\Controllers\SignalementC::STATUTS;
$sgTotal = array_sum($stats['statuts']);
$sgTitle = $sgRole === 'A' ? 'Tous les signalements' : ($sgRole === 'P' ? 'Mes interventions' : 'Mes signalements');
?>
<section class="card sg-module">
    <div class="sg-heading"><div><span class="sg-eyebrow">SIGNALEMENTS · <?= e($sgRole === 'A' ? 'ADMINISTRATION' : ($sgRole === 'P' ? 'PLOMBIER' : 'CITOYEN')) ?></span><h1><?= e($sgTitle) ?></h1><p><?= $sgRole === 'A' ? 'Attribuez les demandes et suivez leur résolution.' : ($sgRole === 'P' ? 'Retrouvez uniquement les interventions qui vous sont attribuées.' : 'Déclarez un problème et suivez son traitement.') ?></p></div>
    <?php if ($sgRole === 'C') { ?><a class="btn" href="index.php?page=signalement-new">+ Nouveau signalement</a><?php } ?></div>
    <nav class="sg-nav" aria-label="Pages des signalements"><a class="active" href="index.php?page=signalements">Liste</a><a href="index.php?page=signalement-history">Historique</a><?php if ($sgRole !== 'C') { ?><a href="index.php?page=signalement-stats">Statistiques</a><?php } ?><?php if ($sgRole === 'A') { ?><a href="index.php?page=types-signalement">Types de problème</a><?php } ?></nav>
    <?php if (!empty($flash)) { ?><div class="message <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div><?php } ?>
    <div class="sg-kpis"><div><span>Total</span><strong><?= (int) $sgTotal ?></strong></div><?php foreach ($sgLabels as $sgKey => $sgLabel) { ?><div><span><?= e($sgLabel) ?></span><strong><?= (int) ($stats['statuts'][$sgKey] ?? 0) ?></strong></div><?php } ?></div>
    <form method="get" action="index.php" class="sg-filters"><input type="hidden" name="page" value="signalements">
        <label>Ville, adresse ou numéro<input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Ex. : Kelibia ou 12"></label>
        <label>Type<select name="type"><option value="0">Tous les types</option><?php foreach ($types as $sgType) { ?><option value="<?= (int) $sgType['id_type'] ?>" <?= (int) $filters['type'] === (int) $sgType['id_type'] ? 'selected' : '' ?>><?= e($sgType['libelle']) ?></option><?php } ?></select></label>
        <label>Statut<select name="statut"><option value="">Tous les statuts</option><?php foreach ($sgLabels as $sgKey => $sgLabel) { ?><option value="<?= e($sgKey) ?>" <?= $filters['statut'] === $sgKey ? 'selected' : '' ?>><?= e($sgLabel) ?></option><?php } ?></select></label>
        <label>Suivi<select name="tab"><option value="all">Tous</option><option value="open" <?= $filters['tab'] === 'open' ? 'selected' : '' ?>>Non résolus</option><option value="done" <?= $filters['tab'] === 'done' ? 'selected' : '' ?>>Résolus</option></select></label>
        <button type="submit" class="btn">Filtrer</button><a class="sg-textlink" href="index.php?page=signalements">Réinitialiser</a>
    </form>
    <p class="sg-muted"><?= (int) ($totalItems ?? count($list)) ?> résultat(s) · page <?= (int) ($currentPage ?? 1) ?> / <?= (int) ($totalPages ?? 1) ?>.</p>
    <?php if (!$list) { ?><div class="sg-empty">Aucun signalement ne correspond à votre recherche.</div><?php } else { ?>
    <div class="table-wrap"><table class="list sg-table"><thead><tr><th>N° / date</th><th>Problème</th><th>Lieu</th><?php if ($sgRole !== 'C') { ?><th>Citoyen</th><?php } ?><th>Statut</th><th>Plombier</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($list as $sgItem) { ?><tr><td><strong>#<?= (int) $sgItem['id_signalement'] ?></strong><small><?= e($sgItem['date_signalement']) ?></small></td><td><?= e($sgItem['type_libelle']) ?></td><td><strong><?= e($sgItem['ville']) ?></strong><small><?= e($sgItem['adresse']) ?></small></td><?php if ($sgRole !== 'C') { ?><td><?= e($sgItem['prenom'] . ' ' . $sgItem['nom']) ?></td><?php } ?><td><span class="sg-status sg-status-<?= e($sgItem['statut']) ?>"><?= e($sgLabels[$sgItem['statut']] ?? $sgItem['statut']) ?></span></td><td><?= !empty($sgItem['id_plombier']) ? e(trim(($sgItem['plombier_prenom'] ?? '') . ' ' . ($sgItem['plombier_nom'] ?? ''))) : 'Non attribué' ?></td><td><div class="sg-row-actions"><a class="btn" href="index.php?page=signalement&amp;id=<?= (int) $sgItem['id_signalement'] ?>">Détails</a><?php if ($sgRole === 'C' && $sgItem['statut'] === 'a_traiter') { ?><a class="sg-textlink" href="index.php?page=signalement-edit&amp;id=<?= (int) $sgItem['id_signalement'] ?>">Modifier</a><?php } ?></div></td></tr><?php } ?>
    </tbody></table></div><?php } ?>
    <?php if (($totalPages ?? 1) > 1):
        $sgParams = $_GET; unset($sgParams['p']);
        $sgUrl = function($n) use ($sgParams) { return 'index.php?' . http_build_query(array_merge($sgParams, ['p' => $n])); };
    ?>
    <nav class="sg-pagination" aria-label="Pagination des signalements">
        <?php if ($currentPage > 1): ?><a href="<?= e($sgUrl($currentPage - 1)) ?>">Précédent</a><?php endif; ?>
        <?php for ($n = max(1, $currentPage - 2); $n <= min($totalPages, $currentPage + 2); $n++): ?>
            <a class="<?= $n === $currentPage ? 'active' : '' ?>" href="<?= e($sgUrl($n)) ?>" <?= $n === $currentPage ? 'aria-current="page"' : '' ?>><?= $n ?></a>
        <?php endfor; ?>
        <?php if ($currentPage < $totalPages): ?><a href="<?= e($sgUrl($currentPage + 1)) ?>">Suivant</a><?php endif; ?>
    </nav>
    <?php endif; ?>
</section>

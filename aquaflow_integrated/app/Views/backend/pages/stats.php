<?php
// Statistiques des comptes : données fournies par StatsController.
$stats = $stats ?? [];
$total = (int) ($stats['total'] ?? 0);
$citoyens = (int) ($stats['citoyens'] ?? 0);
$plombiers = (int) ($stats['plombiers'] ?? 0);
$actifs = (int) ($stats['actifs'] ?? 0);
$inactifs = (int) ($stats['inactifs'] ?? 0);
$bloques = (int) ($stats['bloques'] ?? 0);
$desactives = (int) ($stats['desactives'] ?? 0);
$actifsPct = $total > 0 ? round(($actifs / $total) * 100) : 0;
$citoyensPct = $total > 0 ? round(($citoyens / $total) * 100) : 0;
$plombiersPct = $total > 0 ? round(($plombiers / $total) * 100) : 0;
?>
<section class="stats-page adm-page">
    <div class="adm-pagehead">
        <div>
            <span class="adm-eyebrow">AQUA FLOW · ADMINISTRATION</span>
            <h1>Statistiques des comptes</h1>
            <p>Composition et état des comptes de votre plateforme.</p>
        </div>
    </div>

    <div class="stats-grid stats-overview">
        <article class="stat-card stat-total"><div class="stat-card-top"><span class="stat-icon">◎</span><span class="stat-caption">TOUS LES COMPTES</span></div><h2><?= $total ?></h2><p>Comptes enregistrés</p></article>
        <article class="stat-card"><div class="stat-card-top"><span class="stat-icon">♙</span><span class="stat-caption">CITOYENS</span></div><h2><?= $citoyens ?></h2><p>Comptes citoyens</p><div class="stat-mini-track"><span style="width:<?= $citoyensPct ?>%"></span></div></article>
        <article class="stat-card"><div class="stat-card-top"><span class="stat-icon">⚒</span><span class="stat-caption">PLOMBIERS</span></div><h2><?= $plombiers ?></h2><p>Comptes plombiers</p><div class="stat-mini-track"><span style="width:<?= $plombiersPct ?>%"></span></div></article>
        <article class="stat-card stat-active"><div class="stat-card-top"><span class="stat-icon">✓</span><span class="stat-caption">COMPTES ACTIFS</span></div><h2><?= $actifs ?></h2><p><?= $actifsPct ?> % du total</p><div class="stat-mini-track"><span style="width:<?= $actifsPct ?>%"></span></div></article>
    </div>

    <div class="stats-detail-grid">
        <article class="stats-panel stats-distribution">
            <div class="stats-panel-heading"><div><span class="stats-panel-kicker">RÉPARTITION</span><h2>État des comptes</h2></div><span class="stats-panel-note">Sur <?= $total ?> comptes</span></div>
            <div class="status-chart-wrap">
                <div class="status-donut" style="--active:<?= $actifsPct ?>"><div><strong><?= $actifsPct ?>%</strong><span>actifs</span></div></div>
                <div class="status-legend">
                    <div><span class="legend-dot legend-green"></span><span>Actifs</span><strong><?= $actifs ?></strong></div>
                    <div><span class="legend-dot legend-gray"></span><span>Inactifs</span><strong><?= $inactifs ?></strong></div>
                    <div><span class="legend-dot legend-orange"></span><span>Bloqués</span><strong><?= $bloques ?></strong></div>
                    <div><span class="legend-dot legend-blue"></span><span>Désactivés</span><strong><?= $desactives ?></strong></div>
                </div>
            </div>
        </article>

        <article class="stats-panel stats-roles">
            <div class="stats-panel-heading"><div><span class="stats-panel-kicker">PROFILS</span><h2>Types de comptes</h2></div></div>
            <div class="role-stat-row"><div class="role-stat-label"><span>Citoyens</span><strong><?= $citoyens ?></strong></div><div class="role-stat-track"><span style="width:<?= $citoyensPct ?>%"></span></div><small><?= $citoyensPct ?> %</small></div>
            <div class="role-stat-row"><div class="role-stat-label"><span>Plombiers</span><strong><?= $plombiers ?></strong></div><div class="role-stat-track role-plumber"><span style="width:<?= $plombiersPct ?>%"></span></div><small><?= $plombiersPct ?> %</small></div>
            <div class="stats-insight"><span>À retenir</span><p><?= $total === 0 ? 'Aucun compte à afficher pour le moment.' : ($citoyens >= $plombiers ? 'Les citoyens représentent la majorité des comptes.' : 'Les plombiers représentent la majorité des comptes.') ?></p></div>
        </article>
    </div>
    <p class="stats-footnote">Les indicateurs sont calculés à partir des comptes citoyens et plombiers enregistrés.</p>
</section>

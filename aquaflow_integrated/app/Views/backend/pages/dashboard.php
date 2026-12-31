<?php
$total = (int) ($stats['total'] ?? 0);
$citoyens = (int) ($stats['citoyens'] ?? 0);
$plombiers = (int) ($stats['plombiers'] ?? 0);
$actifs = (int) ($stats['actifs'] ?? 0);
$bloques = (int) ($stats['bloques'] ?? 0);
$desactives = (int) ($stats['desactives'] ?? 0);
$pending = (int) ($pendingCount ?? 0);
$actifsPct = $total > 0 ? round($actifs * 100 / $total) : 0;
$citoyensPct = $total > 0 ? round($citoyens * 100 / $total) : 0;
$plombiersPct = $total > 0 ? round($plombiers * 100 / $total) : 0;
$bloquesPct = $total > 0 ? round($bloques * 100 / $total) : 0;
$desactivesPct = $total > 0 ? round($desactives * 100 / $total) : 0;
?>
<section class="admin-overview">
    <section class="aq-hero">
    <div class="aq-intro">
        <h1>Bienvenue chez <span>AquaFlow</span></h1>
        <p>Bonjour<?= !empty($user['prenom']) ? ' ' . e($user['prenom']) : '' ?>, voici votre plateforme de gestion de l’eau.</p>
        <a class="aq-bouton" href="index.php?page=global-history">Consulter le journal</a>
    </div>
    <div class="aq-slogan">
        <svg class="aq-feuille" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 46C6 30 16 14 30 12c0 14-4 24-10 34ZM22 46C24 22 40 8 58 6c2 22-10 40-36 40ZM22 46c6-12 16-24 28-32M22 46l-4 12"/></svg>
        <span>Agissons</span><span>ensemble</span>
        <svg class="aq-trait" viewBox="0 0 200 20" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" aria-hidden="true"><path d="M6 16C60 6 130 2 194 5"/></svg>
    </div>
    <nav class="aq-atouts" aria-label="Raccourcis">
        <a href="index.php?page=admin-evenements"><span class="aq-rond"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/></svg></span><span><strong>Événements</strong><small>gérer et approuver</small></span></a>
        <a href="index.php?page=signalements"><span class="aq-rond"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3s-6 6.5-6 11a6 6 0 0 0 12 0c0-4.500-6-11-6-11Z"/></svg></span><span><strong>Signalements</strong><small>attribuer et suivre</small></span></a>
        <a href="index.php?page=factures"><span class="aq-rond"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2ZM9 8h6M9 12h6"/></svg></span><span><strong>Factures</strong><small>créer et consulter</small></span></a>
    </nav>
    </section>
    <?php if (!empty($flash)) { ?>
        <div class="message <?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div>
    <?php } ?>
    <div class="overview-metrics">
        <article class="overview-metric"><div class="metric-top"><span>Comptes</span><span class="metric-icon navy"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6M18 14a5 5 0 0 1 3 4v2"/></svg></span></div><strong><?= $total ?></strong><p>Citoyens et plombiers inscrits</p></article>
        <article class="overview-metric"><div class="metric-top"><span>Citoyens</span><span class="metric-icon teal"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg></span></div><strong><?= $citoyens ?></strong><p><span class="metric-percent"><?= $citoyensPct ?> %</span> des comptes</p></article>
        <article class="overview-metric"><div class="metric-top"><span>Plombiers</span><span class="metric-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/></svg></span></div><strong><?= $plombiers ?></strong><p><span class="metric-percent"><?= $plombiersPct ?> %</span> des comptes</p></article>
        <article class="overview-metric metric-active"><div class="metric-top"><span>Comptes actifs</span><span class="metric-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg></span></div><strong><?= $actifs ?></strong><p><span class="metric-percent"><?= $actifsPct ?> %</span> des comptes peuvent se connecter</p></article>
    </div>
    <div class="overview-panels">
        <article class="overview-panel account-health">
            <header><div><span class="overview-eyebrow">ÉTAT DES ACCÈS</span><h2>Suivi des comptes</h2></div><a href="index.php?page=stats" class="overview-textlink">Voir les statistiques <span aria-hidden="true">↗</span></a></header>
            <div class="health-content">
                <div class="health-ring" style="--share:<?= $actifsPct ?>" role="img" aria-label="<?= $actifsPct ?> pour cent des comptes sont actifs"><div><strong><?= $actifsPct ?><small>%</small></strong><span>comptes actifs</span></div></div>
                <div class="health-legend">
                    <div class="health-row"><div><span><i class="dot green"></i>Actifs</span><strong><?= $actifs ?></strong></div><div class="health-track"><span style="width:<?= $actifsPct ?>%"></span></div></div>
                    <div class="health-row"><div><span><i class="dot amber"></i>Bloqués</span><strong><?= $bloques ?></strong></div><div class="health-track amber"><span style="width:<?= $bloquesPct ?>%"></span></div></div>
                    <div class="health-row"><div><span><i class="dot slate"></i>Désactivés</span><strong><?= $desactives ?></strong></div><div class="health-track slate"><span style="width:<?= $desactivesPct ?>%"></span></div></div>
                </div>
            </div>
            <p class="overview-footnote">Comptes citoyens et plombiers · Données issues de la base de l’application.</p>
        </article>
        <article class="overview-panel approval-panel">
            <span class="overview-eyebrow">VOTRE FILE D’ATTENTE</span>
            <div class="approval-count"><strong><?= $pending ?></strong><span class="approval-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span></div>
            <h2><?= $pending > 0 ? 'Inscription' . ($pending > 1 ? 's' : '') . ' à examiner' : 'Aucune inscription en attente' ?></h2>
            <p><?= $pending > 0 ? 'Des plombiers attendent votre validation pour accéder à leur espace.' : 'Les demandes en attente ont toutes été traitées.' ?></p>
            <a class="approval-button" href="index.php?page=admin">Ouvrir les approbations <span aria-hidden="true">→</span></a>
        </article>
    </div>
    <section class="overview-quicklinks" aria-labelledby="quicklinks-title">
        <div class="quicklinks-heading"><h2 id="quicklinks-title">Votre espace de gestion</h2><span>Les outils du quotidien</span></div>
        <div class="quicklinks-grid">
            <a href="index.php?page=citoyens"><span class="quicklink-letter teal">C</span><span><strong>Gérer les citoyens</strong><small>Consulter, bloquer et exporter</small></span><b aria-hidden="true">↗</b></a>
            <a href="index.php?page=plombiers"><span class="quicklink-letter blue">P</span><span><strong>Gérer les plombiers</strong><small>Profils, zones et coordonnées</small></span><b aria-hidden="true">↗</b></a>
            <a href="index.php?page=global-history"><span class="quicklink-letter navy">J</span><span><strong>Suivre les activités</strong><small>Historique global des actions</small></span><b aria-hidden="true">↗</b></a>
        </div>
    </section>
    <section class="overview-quicklinks" aria-labelledby="signalement-links-title"><div class="quicklinks-heading"><h2 id="signalement-links-title">Gestion des signalements</h2><span>Demandes et interventions</span></div><div class="quicklinks-grid">
        <a href="index.php?page=signalements"><span class="quicklink-letter teal">S</span><span><strong>Suivre les demandes</strong><small>Attribuer, modifier le statut et consulter</small></span><b aria-hidden="true">↗</b></a>
        <a href="index.php?page=types-signalement"><span class="quicklink-letter blue">T</span><span><strong>Types de problème</strong><small>Gérer les catégories proposées</small></span><b aria-hidden="true">↗</b></a>
        <a href="index.php?page=signalement-stats"><span class="quicklink-letter navy">%</span><span><strong>Statistiques signalements</strong><small>Par statut, type et ville</small></span><b aria-hidden="true">↗</b></a>
    </div></section>
</section>

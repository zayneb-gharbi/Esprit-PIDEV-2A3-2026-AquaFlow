<?php
// frontend/pages/dashboard.php : accueil citoyen / plombier (HTML pur)
// variables : $user, $roleLabel, $flash
?>
<?php $estPlombier = ($user['role'] ?? $_SESSION['role'] ?? '') === 'P'; ?>
<section class="aq-hero">
    <div class="aq-intro">
        <h1>Bienvenue chez <span>AquaFlow</span></h1>
        <p>Bonjour <?= e($user['prenom'] ?? '') ?>, chaque goutte compte. <?= $estPlombier ? 'Intervenez, suivez et participez.' : 'Signalez, suivez et participez.' ?></p>
        <details class="aq-mode">
            <summary>Mode d’emploi</summary>
            <ol>
                <?php if ($estPlombier) { ?>
                <li>Consultez vos interventions depuis le menu.</li>
                <li>Suivez le traitement des signalements.</li>
                <li>Participez aux événements ou proposez les vôtres.</li>
                <?php } else { ?>
                <li>Signalez un problème d’eau depuis le menu.</li>
                <li>Suivez vos signalements, compteurs et factures.</li>
                <li>Inscrivez-vous aux événements qui vous intéressent.</li>
                <?php } ?>
            </ol>
        </details>
    </div>
    <div class="aq-slogan">
        <svg class="aq-feuille" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 46C6 30 16 14 30 12c0 14-4 24-10 34ZM22 46C24 22 40 8 58 6c2 22-10 40-36 40ZM22 46c6-12 16-24 28-32M22 46l-4 12"/></svg>
        <span>Agissons</span><span>ensemble</span>
        <svg class="aq-trait" viewBox="0 0 200 20" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" aria-hidden="true"><path d="M6 16C60 6 130 2 194 5"/></svg>
    </div>
    <nav class="aq-atouts" aria-label="Raccourcis">
        <a href="index.php?page=signalements"><span class="aq-rond"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3s-6 6.5-6 11a6 6 0 0 0 12 0c0-4.500-6-11-6-11Z"/></svg></span><span><strong><?= $estPlombier ? 'Interventions' : 'Signalements' ?></strong><small><?= $estPlombier ? 'vos missions' : 'un problème d’eau' ?></small></span></a>
        <a href="index.php?page=evenements"><span class="aq-rond"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/></svg></span><span><strong>Événements</strong><small><?= $estPlombier ? 'participez ou proposez' : 'inscrivez-vous' ?></small></span></a>
        <?php if ($estPlombier) { ?>
        <a href="index.php?page=signalement-stats"><span class="aq-rond"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4v16h16M8 15l3-4 3 2 5-6"/></svg></span><span><strong>Statistiques</strong><small>vos interventions</small></span></a>
        <?php } else { ?>
        <a href="index.php?page=compteurs-stats"><span class="aq-rond"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4v16h16M8 15l3-4 3 2 5-6"/></svg></span><span><strong>Consommation</strong><small>suivez vos relevés</small></span></a>
        <?php } ?>
    </nav>
</section>

<div class="card dashboard-card">

    <?php if (!empty($flash)) { ?>
        <div class="message <?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
    <?php } ?>

    <h2 class="dashboard-section-title">Mes accès</h2>
    <div class="quick-grid">
        <a class="quick-card" href="index.php?page=profile">
            <span class="quick-num">M</span>
            <span><strong>Mon profil</strong><small>Voir mes informations</small></span>
        </a>
        <a class="quick-card" href="index.php?page=profile-edit">
            <span class="quick-num">E</span>
            <span><strong>Modifier mes informations</strong><small>Coordonnées et zone de service</small></span>
        </a>
        <a class="quick-card" href="index.php?page=personal-history">
            <span class="quick-num">H</span>
            <span><strong>Mon historique</strong><small>Mes actions récentes</small></span>
        </a>
    </div>

    <h2 class="dashboard-section-title">Mes signalements et interventions</h2>
    <div class="quick-grid">
        <?php if (($user['role'] ?? $_SESSION['role'] ?? '') === 'C') { ?><a class="quick-card" href="index.php?page=signalement-new"><span class="quick-num">+</span><span><strong>Signaler un problème</strong><small>Décrire un problème d’eau</small></span></a><?php } ?>
        <a class="quick-card" href="index.php?page=signalements"><span class="quick-num">S</span><span><strong><?= ($user['role'] ?? $_SESSION['role'] ?? '') === 'P' ? 'Mes interventions' : 'Mes signalements' ?></strong><small>Consulter les demandes et leur état</small></span></a>
        <a class="quick-card" href="index.php?page=signalement-history"><span class="quick-num">H</span><span><strong>Suivi des signalements</strong><small>Voir les actions de traitement</small></span></a>
        <?php if (($user['role'] ?? $_SESSION['role'] ?? '') === 'P') { ?><a class="quick-card" href="index.php?page=signalement-stats"><span class="quick-num">%</span><span><strong>Mes statistiques</strong><small>Répartition de mes interventions</small></span></a><?php } ?>
    </div>
</div>

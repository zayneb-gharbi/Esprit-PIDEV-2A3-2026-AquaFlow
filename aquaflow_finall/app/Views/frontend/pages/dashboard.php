<?php
// frontend/pages/dashboard.php : accueil citoyen / plombier (HTML pur)
// variables : $user, $roleLabel, $flash
?>
<div class="card dashboard-card">

    <div class="dashboard-hero">
        <div>
            <div class="eyebrow">ESPACE <?= e(strtoupper($roleLabel)) ?></div>
            <h1>Bonjour, <?= e($user['prenom'] ?? '') ?> </h1>
            <p class="sub">Retrouvez vos informations et votre historique.</p>
        </div>
        <span class="status status-<?= e($user['statut'] ?? '') ?>">
            <?= e(['actif' => 'Actif', 'en_attente' => 'En attente', 'bloque' => 'Bloqué', 'desactive' => 'Désactivé'][$user['statut'] ?? ''] ?? ($user['statut'] ?? '')) ?>
        </span>
    </div>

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

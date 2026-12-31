<?php
// sidebar.php : menu lateral BACK-OFFICE (administrateur) - console d'administration.
// $currentPage est fourni par le Controller (voir app/Controllers/Controller.php).
$currentPage = $currentPage ?? 'dashboard';

$navPendingCount = isset($navPendingCount) ? $navPendingCount : 0;

// icones SVG (trait) : pas de dependance externe
$ico = [
    'dashboard' => '<path d="M3 13h8V3H3zM13 21h8V11h-8zM3 21h8v-6H3zM13 3v6h8V3z"/>',
    'stats'     => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    'citoyens'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
    'plombiers' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>',
    'admin'     => '<path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/>',
    'personal-history' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'global-history'   => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
    'profile'   => '<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="11" r="2.2"/><path d="M5.5 17c.6-2 2-3 3.5-3s2.9 1 3.5 3M15 10h3M15 14h3"/>',
    'services' => '<path d="M12 3 4 7v5c0 4 3 7 8 9 5-2 8-5 8-9V7z"/><path d="m8 12 3 3 5-6"/>',
    'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
];
$navIcons = [];
foreach ($ico as $iconKey => $iconPath) {
    $navIcons[$iconKey] = '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $iconPath . '</svg>';
}
?>
<a class="admin-skip" href="#admin-main">Aller au contenu</a>
<aside class="topbar sidebar-nav-wrapper aq-sidebar" aria-label="Navigation administrateur">
    <a class="brand-link" href="index.php?page=dashboard" title="Accueil AquaFlow"><img class="aqua-brand-logo" src="app/Views/assets/images/aqua-logo.webp" alt="Logo AquaFlow"><span>AquaFlow</span></a>
    <span class="console-tag"><span aria-hidden="true">●</span> ESPACE ADMINISTRATEUR</span>
    <nav class="sidebar-nav">
        <span class="nav-group">Pilotage</span>
        <a href="index.php?page=dashboard" class="<?= isActive('dashboard', $currentPage) ?>"><?= $navIcons['dashboard'] ?><span>Tableau de bord</span></a>
        <a href="index.php?page=stats" class="<?= isActive('stats', $currentPage) ?>"><?= $navIcons['stats'] ?><span>Statistiques</span></a>

        <span class="nav-group">Gestion</span>
        <a href="index.php?page=citoyens" class="<?= isActive('citoyens', $currentPage) ?>"><?= $navIcons['citoyens'] ?><span>Citoyens</span></a>
        <a href="index.php?page=plombiers" class="<?= isActive('plombiers', $currentPage) ?>"><?= $navIcons['plombiers'] ?><span>Plombiers</span></a>
        <a href="index.php?page=admin" class="<?= isActive('admin', $currentPage) ?>"><?= $navIcons['admin'] ?><span>Approbations</span><?php if ($navPendingCount > 0) { ?><em class="nav-count"><?= (int) $navPendingCount ?></em><?php } ?></a>

        <span class="nav-group">Événements</span>
        <a href="index.php?page=admin-evenements" class="<?= isActive('admin-evenements', $currentPage) ?>"><?= $navIcons['dashboard'] ?><span>Événements</span></a>
        <a href="index.php?page=admin-evenements-calendrier" class="<?= isActive('admin-evenements-calendrier', $currentPage) ?>"><?= $navIcons['personal-history'] ?><span>Calendrier</span></a>
        <a href="index.php?page=admin-ressources" class="<?= isActive('admin-ressources', $currentPage) ?>"><?= $navIcons['plombiers'] ?><span>Ressources</span></a>
        <a href="index.php?page=admin-participants" class="<?= isActive('admin-participants', $currentPage) ?>"><?= $navIcons['citoyens'] ?><span>Participants</span></a>

        <span class="nav-group">Zones</span>
        <a href="index.php?page=admin-zones" class="<?= isActive('admin-zones', $currentPage) ?>"><?= $navIcons['dashboard'] ?><span>Zones d’intervention</span></a>
        <a href="index.php?page=admin-affectations" class="<?= isActive('admin-affectations', $currentPage) ?>"><?= $navIcons['plombiers'] ?><span>Affectations</span></a>

        <span class="nav-group">Signalements</span>
        <a href="index.php?page=signalements" class="<?= isActive('signalements', $currentPage) ?>"><?= $navIcons['admin'] ?><span>Tous les signalements</span></a>
        <a href="index.php?page=interventions" class="<?= isActive('interventions', $currentPage) ?>"><?= $navIcons['plombiers'] ?><span>Tâches intervention</span></a>
        <a href="index.php?page=types-signalement" class="<?= isActive('types-signalement', $currentPage) ?>"><?= $navIcons['citoyens'] ?><span>Types de problème</span></a>
        <a href="index.php?page=signalement-stats" class="<?= isActive('signalement-stats', $currentPage) ?>"><?= $navIcons['stats'] ?><span>Statistiques signalements</span></a>
        <a href="index.php?page=signalement-history" class="<?= isActive('signalement-history', $currentPage) ?>"><?= $navIcons['personal-history'] ?><span>Suivi des signalements</span></a>

        <span class="nav-group">Compteurs &amp; relevés</span>
        <a href="index.php?page=compteurs-stats" class="<?= isActive('compteurs-stats', $currentPage) ?>"><span>Statistiques consommation</span></a>
        <a href="index.php?page=compteurs" class="<?= isActive('compteurs', $currentPage) ?>"><span>Compteurs</span></a>
        <a href="index.php?page=releves" class="<?= isActive('releves', $currentPage) ?>"><span>Relevés</span></a>

        <span class="nav-group">Facturation</span>
        <a href="index.php?page=factures" class="<?= isActive('factures', $currentPage) ?>"><?= $navIcons['global-history'] ?><span>Gestion des factures</span></a>

        <span class="nav-group">Journal</span>
        <a href="index.php?page=global-history" class="<?= isActive('global-history', $currentPage) ?>"><?= $navIcons['global-history'] ?><span>Historique global</span></a>
        <a href="index.php?page=personal-history" class="<?= isActive('personal-history', $currentPage) ?>"><?= $navIcons['personal-history'] ?><span>Mon historique</span></a>

        <span class="nav-group">Compte</span>
        <a href="index.php?page=profile" class="<?= isActive('profile', $currentPage) ?>"><?= $navIcons['profile'] ?><span>Mon profil</span></a>
        <a href="index.php?page=services" class="<?= isActive('services', $currentPage) ?>"><?= $navIcons['services'] ?><span>Services de connexion</span></a>
        <a href="index.php?page=logout" onclick="return confirm('Êtes-vous sûr de vouloir vous déconnecter ?')"><?= $navIcons['logout'] ?><span>Déconnexion</span></a>
    </nav>
    <div class="admin-sidebar-note"><span>GESTION DES COMPTES</span><p>Un espace dédié au suivi des comptes et des accès.</p></div>
</aside>

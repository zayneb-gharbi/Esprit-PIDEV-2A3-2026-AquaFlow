<?php
// sidebar.php : menu lateral FRONT-OFFICE (citoyen / plombier), meme organisation que la console admin.
$currentPage = $currentPage ?? 'dashboard';
$role = $_SESSION['role'] ?? 'C';   // C = citoyen, P = plombier
// un lien n'apparait que si sa route existe dans index.php (pas de lien mort vers une page 404)

$ico = [
    'dashboard'        => '<path d="M3 13h8V3H3zM13 21h8V11h-8zM3 21h8v-6H3zM13 3v6h8V3z"/>',
    'signaler'         => '<path d="M12 3s6 6.2 6 10.5a6 6 0 0 1-12 0C6 9.2 12 3 12 3z"/><path d="M12 10v4M12 17h.01"/>',
    'mes-signalements' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"/>',
    'interventions'    => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>',
    'personal-history' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'profile'          => '<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="11" r="2.2"/><path d="M5.5 17c.6-2 2-3 3.5-3s2.9 1 3.5 3M15 10h3M15 14h3"/>',
    'logout'           => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
];
$navIcons = [];
foreach ($ico as $iconKey => $iconPath) {
    $navIcons[$iconKey] = '<svg class="nav-ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $iconPath . '</svg>';
}
?>
<aside class="topbar sidebar-nav-wrapper">
    <a class="brand-link aqua-brand" href="index.php?page=dashboard" title="Accueil AquaFlow"><img class="aqua-brand-logo" src="app/Views/assets/images/aqua-logo.webp" alt="Logo AquaFlow"><span>AquaFlow</span></a>
    <span class="console-tag"><?= $role === 'P' ? 'Espace plombier' : 'Espace citoyen' ?></span>
    <nav class="sidebar-nav">
        <span class="nav-group">Mon espace</span>
        <a href="index.php?page=dashboard" class="<?= isActive('dashboard', $currentPage) ?>"><?= $navIcons['dashboard'] ?><span>Accueil</span></a>

        <?php if (in_array($role, ['C', 'P'], true)) { ?>
            <span class="nav-group"><?= $role === 'C' ? 'Signalements' : 'Interventions' ?></span>
            <?php if ($role === 'C') { ?><a href="index.php?page=signalement-new" class="<?= isActive('signalement-new', $currentPage) ?>"><?= $navIcons['signaler'] ?><span>Signaler un problème</span></a><?php } ?>
            <a href="index.php?page=signalements" class="<?= isActive('signalements', $currentPage) ?>"><?= $navIcons['mes-signalements'] ?><span><?= $role === 'C' ? 'Mes signalements' : 'Mes interventions' ?></span></a>
            <?php if ($role === 'P') { ?><a href="index.php?page=interventions" class="<?= isActive('interventions', $currentPage) ?>"><?= $navIcons['interventions'] ?><span>Tâches intervention</span></a><?php } ?>
            <a href="index.php?page=signalement-history" class="<?= isActive('signalement-history', $currentPage) ?>"><?= $navIcons['personal-history'] ?><span>Suivi des signalements</span></a>
            <?php if ($role === 'P') { ?><a href="index.php?page=signalement-stats" class="<?= isActive('signalement-stats', $currentPage) ?>"><?= $navIcons['interventions'] ?><span>Mes statistiques</span></a><?php } ?>
        <?php } ?>

        <?php if ($role === 'C') { ?>
            <span class="nav-group">Compteurs &amp; relevés</span>
            <a href="index.php?page=compteurs-stats" class="<?= isActive('compteurs-stats', $currentPage) ?>"><span>Statistiques consommation</span></a>
            <a href="index.php?page=compteurs" class="<?= isActive('compteurs', $currentPage) ?>"><span>Mes compteurs</span></a>
            <a href="index.php?page=releves" class="<?= isActive('releves', $currentPage) ?>"><span>Mes relevés</span></a>
        <?php } ?>

        <?php if ($role === 'C') { ?>
            <span class="nav-group">Facturation</span>
            <a href="index.php?page=factures" class="<?= isActive('factures', $currentPage) ?>"><?= $navIcons['mes-signalements'] ?><span>Mes factures</span></a>
        <?php } ?>

        <span class="nav-group">Événements</span>
        <a href="index.php?page=evenements" class="<?= isActive('evenements', $currentPage) ?>"><span>Événements</span></a>
        <a href="index.php?page=evenements-calendrier" class="<?= isActive('evenements-calendrier', $currentPage) ?>"><span>Calendrier</span></a>
        <a href="index.php?page=evenements-ressources" class="<?= isActive('evenements-ressources', $currentPage) ?>"><span>Ressources</span></a>
        <a href="index.php?page=mes-evenements" class="<?= isActive('mes-evenements', $currentPage) ?>"><span>Mes événements</span></a>
        <?php if ($role === 'P') { ?><a href="index.php?page=mes-propositions" class="<?= isActive('mes-propositions', $currentPage) ?>"><span>Mes propositions</span></a><?php } ?>

        <span class="nav-group">Zones</span>
        <a href="index.php?page=zones" class="<?= isActive('zones', $currentPage) ?>"><?= $navIcons['dashboard'] ?><span>Zones d’intervention</span></a>

        <span class="nav-group">Journal</span>
        <a href="index.php?page=personal-history" class="<?= isActive('personal-history', $currentPage) ?>"><?= $navIcons['personal-history'] ?><span>Mon historique</span></a>

        <span class="nav-group">Compte</span>
        <a href="index.php?page=profile" class="<?= isActive('profile', $currentPage) ?>"><?= $navIcons['profile'] ?><span>Mon profil</span></a>
        <a href="index.php?page=logout" onclick="return confirm('Êtes-vous sûr de vouloir vous déconnecter ?')"><?= $navIcons['logout'] ?><span>Déconnexion</span></a>
    </nav>
</aside>
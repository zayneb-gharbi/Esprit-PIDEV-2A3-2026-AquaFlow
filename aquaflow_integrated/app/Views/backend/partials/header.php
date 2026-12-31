<?php
// header.php (BACK-OFFICE) : barre du haut de la console admin (aucune logique metier)
$roleLabels  = ['A' => 'Administrateur', 'P' => 'Plombier', 'C' => 'Citoyen'];
$sessionRole = $_SESSION['role'] ?? '';
$fullName    = trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''));
if ($fullName === '') $fullName = 'Mon compte';
$initials    = strtoupper(substr($_SESSION['prenom'] ?? '?', 0, 1) . substr($_SESSION['nom'] ?? '', 0, 1));

$crumbs = [
    'admin-zones' => 'Zones d’intervention', 'admin-affectations' => 'Affectations', 'zones' => 'Zones d’intervention',
    'signalements' => 'Signalements', 'interventions' => 'Tâches intervention', 'types-signalement' => 'Types de problème',
    'signalement-stats' => 'Statistiques signalements', 'signalement-history' => 'Suivi des signalements',
    'services' => 'Services de connexion', 'dashboard' => 'Tableau de bord', 'stats' => 'Statistiques', 'citoyens' => 'Citoyens',
    'plombiers' => 'Plombiers', 'admin' => 'Approbations', 'global-history' => 'Historique global',
    'personal-history' => 'Mon historique', 'profile' => 'Mon profil', 'details' => 'Détails du compte',
    'admin-evenements' => 'Événements', 'admin-evenements-calendrier' => 'Calendrier des événements', 'admin-ressources' => 'Ressources', 'admin-participants' => 'Participants',
    'compteurs-stats' => 'Statistiques consommation', 'compteurs' => 'Compteurs', 'releves' => 'Relevés',
];
$crumb = $crumbs[$currentPage ?? ''] ?? 'Administration';
$pending = (int) ($navPendingCount ?? 0);
$jours = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
$mois  = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
$today = $jours[(int) date('w')] . ' ' . date('j') . ' ' . $mois[(int) date('n') - 1] . ' ' . date('Y');
?>
<header class="page-header admin-topbar">
    <div class="admin-crumb">
        <span class="crumb-root">Administration</span>
        <span class="crumb-sep">/</span>
        <strong><?= e($crumb) ?></strong>
    </div>
    <div class="admin-topbar-right">
        <span class="admin-date"><?= e($today) ?></span>
        <a class="admin-bell<?= $pending > 0 ? ' has-pending' : '' ?>" href="index.php?page=admin" title="<?= $pending ?> compte(s) en attente d'approbation">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg>
            <?php if ($pending > 0) { ?><em><?= $pending ?></em><?php } ?>
        </a>
        <a class="admin-user" href="index.php?page=profile" aria-label="Ouvrir mon profil">
            <span class="admin-avatar"><?= e($initials) ?></span>
            <span class="admin-user-text">
                <span class="page-header-name"><?= e($fullName) ?></span>
                <span class="badge"><?= e($roleLabels[$sessionRole] ?? '') ?></span>
            </span>
        </a>
        <?php if (!empty($_SESSION['id_user'])) { ?><a class="aq-logout" href="index.php?page=logout" title="Déconnexion" onclick="return confirm('Êtes-vous sûr de vouloir vous déconnecter ?')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg><span>Déconnexion</span></a><?php } ?>
    </div>
</header>

<?php
// header.php : barre du haut, identique sur toutes les pages (aucune logique de page)
$roleLabels  = ['A' => 'Administrateur', 'P' => 'Plombier', 'C' => 'Citoyen'];
$sessionRole = $_SESSION['role'] ?? '';
?>
<header class="page-header">
    <span class="page-header-name"><?= e(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''))) ?></span>
    <span class="badge"><?= e($roleLabels[$sessionRole] ?? '') ?></span>
    <?php if (!empty($_SESSION['id_user'])) { ?><a class="aq-logout" href="index.php?page=logout" title="Déconnexion" onclick="return confirm('Êtes-vous sûr de vouloir vous déconnecter ?')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg><span>Déconnexion</span></a><?php } ?>
</header>

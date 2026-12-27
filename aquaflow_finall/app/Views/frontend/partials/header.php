<?php
// header.php : barre du haut, identique sur toutes les pages (aucune logique de page)
$roleLabels  = ['A' => 'Administrateur', 'P' => 'Plombier', 'C' => 'Citoyen'];
$sessionRole = $_SESSION['role'] ?? '';
?>
<header class="page-header">
    <span class="page-header-name"><?= e(trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? ''))) ?></span>
    <span class="badge"><?= e($roleLabels[$sessionRole] ?? '') ?></span>
</header>

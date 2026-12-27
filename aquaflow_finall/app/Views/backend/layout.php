<?php
/**
 * Layout BACK-OFFICE (administrateur)
 * Inclut tous les blocs communs (partials) dans le bon ordre et injecte le
 * contenu propre a chaque page ($content) au milieu.
 *
 * Variables attendues (fournies par Controller::render()) :
 *   $title        string  - titre de l'onglet <title>
 *   $currentPage  string  - cle de la page courante (lien actif du sidebar)
 *   $content      string  - HTML de la page (deja rendu)
 *   $extraScripts string  - JS specifique a la page (optionnel)
 *   $withNav      bool    - afficher sidebar + header + footer ? (false : page de connexion)
 */
require_once __DIR__ . '/partials/head.php';

if ($withNav) {
    require_once __DIR__ . '/partials/sidebar.php';
    ?>
    <main class="page-main" id="admin-main">
        <?php require_once __DIR__ . '/partials/header.php'; ?>

        <div class="admin-content">
            <?= $content ?>
        </div>

        <?php require_once __DIR__ . '/partials/footer.php'; ?>
    </main>
    <?php
} else {
    echo $content;
}

require_once __DIR__ . '/partials/scripts.php';

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="app/Views/assets/css/user.css">
    <link rel="stylesheet" href="app/Views/assets/css/app.css">
    <link rel="stylesheet" href="app/Views/assets/css/nova.css?v=20261207-admin-layout-fix">
    <link rel="stylesheet" href="app/Views/assets/css/sidenav.css">
    <link rel="stylesheet" href="app/Views/assets/css/signalement-pages.css">
    <?php if (!empty($isCompteursModule)): ?>
    <link rel="stylesheet" href="app/Views/assets/css/style.css?v=20261207-admin-layout-fix">
    <?php endif; ?>
    <link rel="stylesheet" href="app/Views/assets/css/interventions.css">
    <?php if (($currentPage ?? '') === 'factures') { ?>
    <link rel="stylesheet" href="app/Views/assets/css/facturation.css">
    <?php } ?>
    <?php if (in_array($currentPage ?? '', ['zones', 'admin-zones', 'admin-affectations'], true)) { ?>
    <link rel="stylesheet" href="app/Views/assets/css/zones.css">
    <?php } ?>
    <?php if (preg_match('/evenement|propositions|^admin-(ressources|participants)$/', $currentPage ?? '')) { ?>
    <link rel="stylesheet" href="app/Views/assets/css/evenements.css">
    <?php } else { ?>
    <link rel="stylesheet" href="app/Views/assets/css/theme.css">
    <?php } ?>
</head>

<body class="has-sidenav" data-page="<?= e($currentPage ?? '') ?>">
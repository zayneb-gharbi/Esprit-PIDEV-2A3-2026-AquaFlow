<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="app/Views/assets/css/user.css">
    <link rel="stylesheet" href="app/Views/assets/css/app.css">
    <link rel="stylesheet" href="app/Views/assets/css/nova.css?v=20261207-admin-layout-fix">
    <link rel="stylesheet" href="app/Views/assets/css/admin.css">
    <link rel="stylesheet" href="app/Views/assets/css/admin-dashboard.css">
    <link rel="stylesheet" href="app/Views/assets/css/signalement-pages.css">
    <link rel="stylesheet" href="app/Views/assets/css/interventions.css">
    <?php if (!empty($isCompteursModule)): ?>
    <link rel="stylesheet" href="app/Views/assets/css/style.css?v=20261207-admin-layout-fix">
    <?php endif; ?>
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

<body class="admin-console" data-page="<?= e($currentPage ?? '') ?>">

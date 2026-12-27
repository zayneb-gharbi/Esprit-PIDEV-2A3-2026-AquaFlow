
<?php
$roleLabels = [
    'C' => 'Citoyen',
    'P' => 'Plombier',
    'A' => 'Administrateur'
];

$role = $user['role'] ?? '';
$statut = $user['statut'] ?? 'Inconnu';

$nomComplet = trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''));
$initiales = strtoupper(
    substr($user['prenom'] ?? '?', 0, 1) .
    substr($user['nom'] ?? '', 0, 1)
);

$fields = [
    'id_user' => ['Identifiant', 'ID'],
    'nom' => ['Nom', 'USER'],
    'prenom' => ['Prénom', 'USER'],
    'email' => ['Adresse e-mail', 'MAIL'],
    'telephone' => ['Téléphone', 'PHONE'],
    'role' => ['Rôle', 'ROLE'],
    'statut' => ['Statut du compte', 'STATUS'],
    'zone_service' => ['Zone de service', 'LOCATION'],
    'experience' => ['Expérience', 'STAR'],
    'date_creation' => ['Date d’inscription', 'CALENDAR']
];

$backPage = $role === 'P' ? 'plombiers' : 'citoyens';
?>

<div class="details-page adm-page">
    <div class="details-card">

        <div class="details-header">

            <div class="details-user">
                <div class="details-avatar">
                    <?= e($initiales) ?>
                </div>

                <div>
                    <h1><?= e($nomComplet ?: 'Compte') ?></h1>
                    <p>Détails et informations du compte AquaFlow</p>
                </div>
            </div>

            <div class="details-badges">
                <span class="details-badge">
                    <?= e($roleLabels[$role] ?? $role) ?>
                </span>

                <span class="details-badge <?= strtolower($statut) !== 'actif' ? 'inactive' : '' ?>">
                    <?= e(ucfirst($statut)) ?>
                </span>
            </div>

        </div>

        <h2 class="details-section-title">
            Informations personnelles
        </h2>

        <div class="details-grid">

            <?php foreach ($fields as $key => $field) { ?>

                <?php
                $value = $user[$key] ?? '—';

                if ($key === 'role') {
                    $value = $roleLabels[$value] ?? $value;
                }
                ?>

                <div class="details-item">
                    <span class="details-label">
                        <?= e($field[0]) ?>
                    </span>

                    <span class="details-value">
                        <?= e((string)($value ?: '—')) ?>
                    </span>
                </div>

            <?php } ?>

        </div>

        <div class="details-footer">

            <p>
                AquaFlow · Gestion des comptes
            </p>

            <a class="details-back"
               href="index.php?page=<?= e($backPage) ?>">
                ← Retour à la liste
            </a>

        </div>

    </div>
</div>

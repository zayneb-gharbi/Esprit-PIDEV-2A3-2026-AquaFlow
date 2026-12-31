<?php
// frontoffice/pages/intervention_detail.php : une intervention et ses rapports (HTML pur)
// variables : $u, $intervention, $rapports, $statuts, $flash
$i = $intervention;
?>
<div class="card intervention-module">

    <div class="table-head">
        <h1>Intervention #<?= (int) $i['id_intervention'] ?> — <?= e($i['titre']) ?></h1>
        <div class="actions">
            <a class="btn-light" href="index.php?page=interventions">Retour à la liste</a>
            <?php if ($u['role'] == 'A') { ?>
                <a class="btn" href="index.php?page=intervention-edit&amp;id=<?= (int) $i['id_intervention'] ?>">Modifier</a>
            <?php } ?>
        </div>
    </div>

    <?php if (!empty($flash)) { ?>
        <div class="message <?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
    <?php } ?>

    <table class="info">
        <tr><th>Statut</th><td><?= e($statuts[$i['statut']] ?? $i['statut']) ?></td></tr>
        <tr><th>Date de l'intervention</th><td><?= e($i['date_intervention']) ?></td></tr>
        <tr>
            <th>Plombier affecté</th>
            <td><?= $i['id_plombier'] ? e($i['plombier_prenom'] . ' ' . $i['plombier_nom']) : 'Non affecté' ?></td>
        </tr>
        <tr>
            <th>Signalement</th>
            <td><?= $i['id_signalement'] ? '#' . (int) $i['id_signalement'] . ' (' . e($i['signalement_ville']) . ')' : '—' ?></td>
        </tr>
        <tr><th>Description</th><td><?= nl2br(e($i['description'])) ?></td></tr>
        <tr><th>Matériel prévu</th><td><?= e($i['materiel_prevu'] ?? '—') ?></td></tr>
        <tr><th>Créée le</th><td><?= e($i['date_creation']) ?></td></tr>
    </table>

</div>

<div class="card intervention-module">

    <div class="table-head">
        <h2>Rapports d'intervention (<?= count($rapports) ?>)</h2>
        <a class="btn" href="index.php?page=rapport-new&amp;id=<?= (int) $i['id_intervention'] ?>">Ajouter un rapport</a>
    </div>

    <?php if (empty($rapports)) { ?>
        <div class="empty">Aucun rapport pour cette intervention.</div>
    <?php } else { ?>
        <div class="table-wrap">
            <table class="list">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Auteur</th>
                        <th>Compte rendu des travaux</th>
                        <th>Matériel</th>
                        <th>Durée</th>
                        <?php if ($u['role'] == 'A') { ?>
                            <th>Action</th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rapports as $r) { ?>
                        <tr>
                            <td><?= e($r['date_rapport']) ?></td>
                            <td><?= $r['id_user'] ? e($r['auteur_prenom'] . ' ' . $r['auteur_nom']) : 'Compte supprimé' ?></td>
                            <td><?= nl2br(e($r['description_travaux'])) ?></td>
                            <td><?= e($r['materiel_utilise'] ?? '') ?></td>
                            <td><?= (int) $r['duree_minutes'] ?> min</td>
                            <?php if ($u['role'] == 'A') { ?>
                                <td>
                                    <div class="actions">
                                        <a class="btn-light" href="index.php?page=rapport-edit&amp;id=<?= (int) $r['id_rapport'] ?>">Modifier</a>
                                        <form method="post" action="index.php?page=rapport-delete"
                                              data-confirm="Supprimer ce rapport ?">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                            <input type="hidden" name="id_rapport" value="<?= (int) $r['id_rapport'] ?>">
                                            <input type="hidden" name="id_intervention" value="<?= (int) $i['id_intervention'] ?>">
                                            <button type="submit" class="btn-outline-danger">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            <?php } ?>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>

</div>

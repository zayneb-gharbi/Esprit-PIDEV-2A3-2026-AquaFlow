<?php
// frontoffice/pages/interventions_list.php : liste des interventions (HTML pur)
// admin : toutes les interventions ; plombier : les siennes
// variables : $u, $interventions, $statuts, $flash
?>
<div class="card intervention-module">

    <div class="table-head">
        <h1><?= $u['role'] == 'A' ? 'Interventions' : 'Mes interventions' ?></h1>
        <input type="text" id="search" placeholder="Rechercher une intervention...">
        <?php if ($u['role'] == 'A') { ?>
            <a class="btn" href="index.php?page=intervention-new">Nouvelle intervention</a>
        <?php } ?>
    </div>

    <?php if (!empty($flash)) { ?>
        <div class="message <?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
    <?php } ?>

    <?php if (empty($interventions)) { ?>
        <div class="empty">Aucune intervention.</div>
    <?php } else { ?>
        <div class="table-wrap">
            <table class="list" id="interventionsTable">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Titre</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <?php if ($u['role'] == 'A') { ?>
                            <th>Plombier</th>
                        <?php } ?>
                        <th>Signalement</th>
                        <th>Rapports</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($interventions as $i) { ?>
                        <tr>
                            <td>#<?= (int) $i['id_intervention'] ?></td>
                            <td><?= e($i['titre']) ?></td>
                            <td><?= e($i['date_intervention']) ?></td>
                            <td>
                                <span class="status <?= $i['statut'] == 'terminee' ? '' : 'inactive' ?>">
                                    <?= e($statuts[$i['statut']] ?? $i['statut']) ?>
                                </span>
                            </td>
                            <?php if ($u['role'] == 'A') { ?>
                                <td>
                                    <?php if ($i['id_plombier']) { ?>
                                        <?= e($i['plombier_prenom'] . ' ' . $i['plombier_nom']) ?>
                                    <?php } else { ?>
                                        Non affecté
                                    <?php } ?>
                                </td>
                            <?php } ?>
                            <td>
                                <?php if ($i['id_signalement']) { ?>
                                    #<?= (int) $i['id_signalement'] ?> (<?= e($i['signalement_ville']) ?>)
                                <?php } else { ?>
                                    —
                                <?php } ?>
                            </td>
                            <td><?= (int) $i['nb_rapports'] ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn" href="index.php?page=intervention&amp;id=<?= (int) $i['id_intervention'] ?>">Détails</a>
                                    <?php if ($u['role'] == 'A') { ?>
                                        <a class="btn-light" href="index.php?page=intervention-edit&amp;id=<?= (int) $i['id_intervention'] ?>">Modifier</a>
                                        <form method="post" action="index.php?page=intervention-delete"
                                              data-confirm="Supprimer cette intervention et ses rapports ?">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                            <input type="hidden" name="id_intervention" value="<?= (int) $i['id_intervention'] ?>">
                                            <button type="submit" class="btn-outline-danger">Supprimer</button>
                                        </form>
                                    <?php } ?>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>

</div>

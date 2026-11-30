<div class="card">
<h1>Détails de l’utilisateur</h1>
<dl>
<?php foreach (['id_user'=>'Identifiant','nom'=>'Nom','prenom'=>'Prénom','email'=>'Email','telephone'=>'Téléphone','role'=>'Rôle','statut'=>'Statut','zone_service'=>'Zone de service','experience'=>'Expérience','date_creation'=>'Inscription'] as $key=>$label) { ?>
<dt><?= e($label) ?></dt><dd><?= e($user[$key]??'—') ?></dd>
<?php } ?>
</dl><a class="btn" href="index.php?page=<?= $user['role']==='P'?'plombiers':'citoyens' ?>">Retour à la liste</a>
</div>

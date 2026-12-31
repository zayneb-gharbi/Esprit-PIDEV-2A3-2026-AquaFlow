<section class="adm-page">
    <div class="adm-pagehead">
        <div><span class="adm-eyebrow">CONFIGURATION</span><h1>Services de connexion</h1><p>Vérifiez les liens de retour et le fonctionnement des emails.</p></div>
    </div>
    <?php if ($message !== '') { ?><div class="message" role="status"><?= e($message) ?></div><?php } ?>
    <article class="adm-panel" style="padding:24px;margin-bottom:20px">
        <h2>Adresse du site</h2>
        <p style="overflow-wrap:anywhere"><?= e($baseUrl !== '' ? $baseUrl : 'Adresse non configurée') ?></p>
        <p>En local, l’adresse suit le dossier réellement ouvert. Pour une adresse fixe ou un hébergement, renseignez <code>base_url</code> dans <code>config/auth.local.php</code>.</p>
    </article>
    <div class="adm-grid-2">
        <article class="adm-panel" style="padding:24px">
            <h2>Google</h2>
            <p><?= $providers['google'] ? 'Identifiants renseignés. Leur acceptation par Google reste à tester.' : 'Identifiant ou clé manquante : compléter config/auth.local.php.' ?></p>
            <label for="google-callback">URI de redirection autorisée à enregistrer dans Google Cloud</label>
            <input id="google-callback" readonly value="<?= e($callbacks['google']) ?>" style="width:100%;margin:12px 0" onclick="this.select()">
            <p>L’adresse complète doit être identique, y compris le dossier, le protocole et <code>provider=google</code>.</p>
        </article>
        <article class="adm-panel" style="padding:24px">
            <h2>Facebook</h2>
            <p><?= $providers['facebook'] ? 'Identifiants renseignés. Leur acceptation par Meta reste à tester.' : 'Identifiant ou clé manquante. Remplacer toute valeur REPLACE_WITH… par la vraie clé dans config/auth.local.php.' ?></p>
            <?php if ($isHttps) { ?>
                <label for="facebook-callback">URI de redirection OAuth valide à enregistrer dans Meta</label>
                <input id="facebook-callback" readonly value="<?= e($callbacks['facebook']) ?>" style="width:100%;margin:12px 0" onclick="this.select()">
            <?php } else { ?>
                <p class="message">Ouvrez d’abord le site avec une adresse HTTPS fonctionnelle. Son lien de retour apparaîtra ici.</p>
            <?php } ?>
            <p>La permission de base est <code>public_profile</code>. L’email Facebook est facultatif ; il peut être complété dans AquaFlow lors de l’inscription.</p>
        </article>
    </div>
    <article class="adm-panel" style="padding:24px;margin-top:20px">
        <h2>Emails et mot de passe oublié</h2>
        <p>Mode : <strong><?= e($mailMode) ?></strong> · Serveur : <?= e($mailHost) ?> · Port : <?= $mailPort ?></p>
        <?php if ($mailMode === 'local') { ?><p class="message">Mode local : les messages sont écrits dans storage/mails.log ; aucun email n’est envoyé.</p><?php } ?>
        <?php foreach ($mailErrors as $error) { ?><p role="alert"><?= e($error) ?></p><?php } ?>
        <p>Un lien de réinitialisation concerne uniquement un compte actif enregistré avec cette adresse dans la base MySQL. Les anciens comptes ne sont pas présents automatiquement dans une base neuve.</p>
        <p>Configuration : <code>config/mail.local.php</code>. Avec Gmail, utiliser votre adresse expéditrice et un mot de passe d’application valide, lié à ce même compte.</p>
        <form method="post" action="index.php?page=services">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="test-mail">
            <button class="btn" type="submit">Envoyer un test à mon adresse admin</button>
        </form>
        <p>Le test utilise uniquement l’adresse de votre compte administrateur connecté.</p>
        <?php if ($lastMail) { ?>
            <h3>Dernier envoi</h3><p><?= e($lastMail['time'] ?? '') ?></p>
            <p role="status"><?= e($lastMail['message'] ?? '') ?></p>
        <?php } else { ?><p>Aucun résultat d’envoi enregistré sur cette installation.</p><?php } ?>
    </article>
</section>

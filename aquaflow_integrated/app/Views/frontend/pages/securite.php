
<?php
$googleLinked = in_array('google', $services, true);
$facebookLinked = in_array('facebook', $services, true);
?>

<div class="security-page">

    <div class="security-heading">
        <div>
            <span class="security-kicker">PROTECTION DE VOTRE COMPTE</span>
            <h1>Sécurité du compte</h1>
            <p>Gérez vos méthodes de vérification et vos comptes associés.</p>
        </div>
    </div>

    <?php if (!empty($erreur)) { ?>
        <div class="security-alert" role="alert">
            <span>!</span>
            <?= e($erreur) ?>
        </div>
    <?php } ?>

    <?php if (!empty($codes)) { ?>
        <div class="security-backup">
            <div class="security-section-icon">!</div>
            <div>
                <h3>Vos codes de secours</h3>
                <p>Conservez ces codes dans un endroit sûr. Chaque code ne fonctionne qu'une seule fois.</p>
                <div class="security-codes">
                    <?php foreach ($codes as $code) { ?>
                        <code><?= e($code) ?></code>
                    <?php } ?>
                </div>
            </div>
        </div>
    <?php } ?>

    <div class="security-grid">

        <!-- GOOGLE AUTHENTICATOR -->
        <section class="security-card">

            <div class="security-card-heading">
                <div class="security-icon security-icon-green">
                </div>
                <div>
                    <h2>Google Authenticator</h2>
                    <p>Double authentification</p>
                </div>
            </div>

            <div class="security-status">
                <span class="security-dot <?= $active ? 'is-active' : 'is-inactive' ?>"></span>
                <?= $active ? 'Protection activée' : 'Protection désactivée' ?>
            </div>

            <p class="security-description">
                <?= $active
                    ? 'Votre compte est protégé par une vérification supplémentaire à chaque connexion.'
                    : 'Ajoutez une couche de sécurité supplémentaire à votre compte grâce à une application d’authentification.'
                ?>
            </p>

            <form method="post" action="index.php?page=securite" class="security-form">

                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                <?php if ($active) { ?>

                    <div class="security-instructions">
                        <strong>Désactiver la protection</strong>
                        <p>Entrez le code actuel de votre application ou un code de secours.</p>
                    </div>

                    <label for="security-code">Code de vérification</label>

                    <input
                        class="security-input"
                        id="security-code"
                        name="code"
                        required
                        maxlength="16"
                        autocomplete="one-time-code"
                        placeholder="Entrez votre code"
                    >

                    <button class="security-btn security-btn-danger"
                            type="submit" name="action" value="desactiver">
                        Désactiver la protection
                    </button>

                <?php } elseif ($setup) { ?>

                    <div class="security-instructions">
                        <strong>Étape 1 : Configurez votre application</strong>
                        <p>Dans Google Authenticator, choisissez « Ajouter une clé de configuration », nommez le compte AquaFlow et sélectionnez « Basée sur l’heure ».</p>
                    </div>

                    <label>Votre clé secrète</label>

                    <div class="security-secret">
                        <code><?= e($setup['secret']) ?></code>
                    </div>

                    <div class="security-instructions">
                        <strong>Étape 2 : Vérifiez votre code</strong>
                        <p>Entrez le code à six chiffres affiché dans votre application.</p>
                    </div>

                    <label for="security-code">Code de vérification</label>

                    <input
                        class="security-input"
                        id="security-code"
                        name="code"
                        required
                        pattern="[0-9]{6}"
                        maxlength="6"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        placeholder="000000"
                    >

                    <button class="security-btn" type="submit"
                            name="action" value="activer">
                        Confirmer l'activation →
                    </button>

                <?php } else { ?>

                    <div class="security-instructions">
                        <strong>Comment ça fonctionne ?</strong>
                        <p>Une application génère un code temporaire que vous devrez saisir lors de votre connexion.</p>
                    </div>

                    <button class="security-btn" type="submit"
                            name="action" value="preparer">
                        Configurer Google Authenticator →
                    </button>

                <?php } ?>

            </form>

            <div class="security-card-footer">
                <span>Protection supplémentaire de votre compte</span>
            </div>

        </section>


        <!-- COMPTES ASSOCIES -->
        <section class="security-card">

            <div class="security-card-heading">
                <div class="security-icon security-icon-blue">
                    <span>↗</span>
                </div>
                <div>
                    <h2>Comptes associés</h2>
                    <p>Connexion avec vos réseaux sociaux</p>
                </div>
            </div>

            <p class="security-description">
                Associez vos comptes Google ou Facebook pour faciliter vos prochaines connexions à AquaFlow.
            </p>

            <!-- GOOGLE -->
            <div class="linked-account">

                <div class="linked-account-info">
                    <div class="linked-brand google-brand">G</div>
                    <div>
                        <strong>Google</strong>
                        <span>Compte Google</span>
                    </div>
                </div>

                <div class="linked-account-action">

                    <?php if ($googleLinked) { ?>

                        <span class="linked-status linked-status-active">
                            <span></span> Associé
                        </span>

                    <?php } else { ?>

                        <span class="linked-status linked-status-inactive">
                            Non associé
                        </span>

                        <form method="post" action="index.php?page=oauth_start">
                            <input type="hidden" name="csrf_token"
                                   value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="provider" value="google">

                            <button class="security-link-btn"
                                type="submit"
                                <?= !($providers['google'] ?? false) ? 'disabled' : '' ?>>
                                Associer
                            </button>
                        </form>

                    <?php } ?>

                </div>

            </div>


            <!-- FACEBOOK -->
            <div class="linked-account">

                <div class="linked-account-info">
                    <div class="linked-brand facebook-brand">f</div>
                    <div>
                        <strong>Facebook</strong>
                        <span>Compte Facebook</span>
                    </div>
                </div>

                <div class="linked-account-action">

                    <?php if ($facebookLinked) { ?>

                        <span class="linked-status linked-status-active">
                            <span></span> Associé
                        </span>

                    <?php } else { ?>

                        <span class="linked-status linked-status-inactive">
                            Non associé
                        </span>

                        <form method="post" action="index.php?page=oauth_start">
                            <input type="hidden" name="csrf_token"
                                   value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="provider" value="facebook">

                            <button class="security-link-btn"
                                type="submit"
                                <?= !($providers['facebook'] ?? false) ? 'disabled' : '' ?>>
                                Associer
                            </button>
                        </form>

                    <?php } ?>

                </div>

            </div>

            <div class="security-info">
                <span>i</span>
                <p>Pour modifier vos paramètres de sécurité, utilisez une connexion récente (moins de cinq minutes).</p>
            </div>

            <div class="security-card-footer">
                <span>Vos comptes restent protégés</span>
            </div>

        </section>

    </div>

</div>

<?php
// frontend/pages/signin.php : page de connexion + creation de compte (HTML pur)
// variables : $activeView ('login'|'register'), $alert (message general), $loginErrors, $registerErrors,
//             $oldIdentifier, $old (valeurs deja saisies a l'inscription)
// Chaque erreur de champ s'affiche dans le <p class="field-error"> juste sous le champ concerne.
$activeView     = $activeView ?? 'login';
$alert          = $alert ?? ['text' => '', 'type' => 'error'];
$loginErrors    = $loginErrors ?? [];
$registerErrors = $registerErrors ?? [];
$oldIdentifier  = $oldIdentifier ?? '';
$old            = $old ?? [];
$oldRole        = ($old['role'] ?? 'civilian') === 'plumber' ? 'plumber' : 'civilian';

// classe "has-error" (bordure rouge) du champ si le serveur a renvoye une erreur pour lui
$governorates = [
    'Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Zaghouan', 'Bizerte',
    'Beja', 'Jendouba', 'Le Kef', 'Siliana', 'Sousse', 'Monastir', 'Mahdia',
    'Sfax', 'Kairouan', 'Kasserine', 'Sidi Bouzid', 'Gabes', 'Medenine',
    'Tataouine', 'Gafsa', 'Tozeur', 'Kebili'
];
?>
<main class="page-container">

        <!-- LEFT SIDE -->
        <section class="visual-section">

            <div class="brand">
                <img class="login-brand-logo" src="app/Views/assets/images/aqua-logo.webp" alt="Logo AquaFlow"><span class="brand-link">AquaFlow<small>Gestion intelligente de l’eau</small></span>
            </div>

            <div class="visual-content">
                <h1>Chaque goutte<br>compte<span>.</span></h1>

                <p>
                    Gérez les ressources en eau, signalez les problèmes de plomberie
                    et contribuez à un avenir plus durable.
                </p>

                <div class="water-illustration">
                    <div class="water-circle circle-one"></div>
                    <div class="water-circle circle-two"></div>
                    <div class="water-circle circle-three"></div>

                    <div class="water-label">
                        <span class="water-dot"></span>
                        L'EAU, C'EST LA VIE
                    </div>
                </div>
            </div>

            <div class="visual-footer">
                <span>© 2026 AQUA FLOW</span>
                <span>Économiser l'eau, sécuriser demain.</span>
            </div>

        </section>


        <!-- RIGHT SIDE -->
        <section class="auth-section">

            <div class="auth-wrapper">

                <!-- LOGIN FORM -->
                <div class="form-view <?= $activeView == 'login' ? 'active' : '' ?>" id="loginView">

<?php if ($activeView==='login') { ?>
                <div class="social-login" aria-label="Connexion avec un réseau social">
                    <?php foreach (authProviders() as $provider=>$available) { ?>
                    <form method="post" action="index.php?page=oauth_start">
                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="provider" value="<?= e($provider) ?>">
                        <button class="social-btn social-<?= e($provider) ?>" type="submit" <?= $available?'':'disabled title="Configurez les identifiants OAuth pour activer ce service"' ?>>
                            <span class="social-mark"><?= $provider === 'google' ? 'G' : 'f' ?></span>Continuer avec <?= e(ucfirst($provider)) ?>
                        </button>
                    </form>
                    <?php } ?>
                </div>
                <?php } ?>

                    <div class="form-heading">
                        <span class="welcome-tag">BON RETOUR</span>
                        <h2>Connectez-vous à votre compte</h2>
                        <p>Saisissez vos identifiants pour continuer.</p>
                    </div>

                    <!-- message general (jeton invalide, compte cree...) : en haut du formulaire -->
                    <div id="loginAlert"
                         class="message form-alert <?= ($activeView == 'login' && $alert['text'] !== '') ? e($alert['type']) : '' ?>"
                         role="alert"><?= $activeView == 'login' ? e($alert['text']) : '' ?></div>

                    <form id="loginForm" action="index.php?page=signin" method="POST" novalidate>

                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                        <div class="form-group">
                            <label for="loginIdentifier">
                                E-mail ou téléphone
                            </label>

                            <input
                                type="text"
                                id="loginIdentifier"
                                name="identifiant"
                                class="<?= isset($loginErrors['identifiant']) ? 'has-error' : '' ?>"
                                value="<?= e($oldIdentifier) ?>"
                                placeholder="Saisissez votre e-mail ou téléphone"
                            >
                            <p class="field-error" id="loginIdentifierError"><?= e($loginErrors['identifiant'] ?? '') ?></p>
                        </div>

                        <div class="form-group">

                            <div class="label-row">
                                <label for="loginPassword">Mot de passe</label>
                                <a class="text-btn" href="index.php?page=forgot_password">Mot de passe oublié ?</a>
                            </div>

                            <div class="password-wrapper">
                                <input
                                    type="password"
                                    id="loginPassword"
                                    name="password"
                                    class="<?= isset($loginErrors['password']) ? 'has-error' : '' ?>"
                                    placeholder="Saisissez votre mot de passe"
                                >

                                <button type="button"
                                    class="toggle-password"
                                    data-target="loginPassword">
                                    Afficher
                                </button>
                            </div>
                            <p class="field-error" id="loginPasswordError"><?= e($loginErrors['password'] ?? '') ?></p>

                        </div>

                        <button type="submit" class="primary-btn">
                            Se connecter <span>→</span>
                        </button>

                    </form>

                    <div class="form-divider">
                        <span>OU</span>
                    </div>

                    <p class="switch-text">
                        Vous n'avez pas de compte ?

                        <button type="button"
                            class="text-btn"
                            id="showRegister">
                            Créer un compte
                        </button>
                    </p>

                    <div class="security-note">
                        <span>◆</span>
                        Vos informations sont protégées et sécurisées.
                    </div>

                </div>


                <!-- REGISTRATION FORM -->
                <div class="form-view <?= $activeView == 'register' ? 'active' : '' ?>" id="registerView">

                    <div class="form-heading">
                        <span class="welcome-tag">REJOIGNEZ AQUA FLOW</span>
                        <h2>Créez votre compte</h2>
                        <p>Faites la différence, une goutte à la fois.</p>
                    </div>

                    <!-- message general (jeton invalide, echec de l'inscription...) : en haut du formulaire -->
                    <div id="registerAlert"
                         class="message form-alert <?= ($activeView == 'register' && $alert['text'] !== '') ? e($alert['type']) : '' ?>"
                         role="alert"><?= $activeView == 'register' ? e($alert['text']) : '' ?></div>

                    <form id="registerForm" action="index.php?page=signup" method="POST" novalidate>

                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                        <!-- ROLE SELECTION -->
                        <label class="role-label">
                            Je souhaite m'inscrire en tant que :
                        </label>

                        <div class="role-options">

                            <label class="role-card <?= $oldRole == 'civilian' ? 'selected' : '' ?>">

                                <input type="radio"
                                    name="role"
                                    value="civilian"
                                    <?= $oldRole == 'civilian' ? 'checked' : '' ?>>

                                <span class="role-icon">♙</span>

                                <span class="role-name">
                                    Citoyen
                                </span>

                                <span class="role-description">
                                    Signaler des problèmes
                                </span>

                            </label>

                            <label class="role-card <?= $oldRole == 'plumber' ? 'selected' : '' ?>">

                                <input type="radio"
                                    name="role"
                                    value="plumber"
                                    <?= $oldRole == 'plumber' ? 'checked' : '' ?>>

                                <span class="role-icon">⚒</span>

                                <span class="role-name">
                                    Plombier
                                </span>

                                <span class="role-description">
                                    Gérer les interventions
                                </span>

                            </label>

                        </div>


                        <!-- FIRST NAME AND LAST NAME -->
                        <div class="form-grid">

                            <div class="form-group">
                                <label for="firstName">
                                    Prénom
                                </label>

                                <input
                                    type="text"
                                    id="firstName"
                                    name="first_name"
                                    class="<?= isset($registerErrors['first_name']) ? 'has-error' : '' ?>"
                                    value="<?= e($old['first_name'] ?? '') ?>"
                                    placeholder="Prénom"
                                >
                                <p class="field-error" id="firstNameError"><?= e($registerErrors['first_name'] ?? '') ?></p>
                            </div>

                            <div class="form-group">
                                <label for="lastName">
                                    Nom
                                </label>

                                <input
                                    type="text"
                                    id="lastName"
                                    name="last_name"
                                    class="<?= isset($registerErrors['last_name']) ? 'has-error' : '' ?>"
                                    value="<?= e($old['last_name'] ?? '') ?>"
                                    placeholder="Nom"
                                >
                                <p class="field-error" id="lastNameError"><?= e($registerErrors['last_name'] ?? '') ?></p>
                            </div>

                        </div>


                        <!-- EMAIL -->
                        <div class="form-group">

                            <label for="registerEmail">
                                Adresse e-mail
                            </label>

                            <input
                                type="text"
                                id="registerEmail"
                                name="email"
                                class="<?= isset($registerErrors['email']) ? 'has-error' : '' ?>"
                                value="<?= e($old['email'] ?? '') ?>"
                                placeholder="example@email.com"
                            >
                            <p class="field-error" id="registerEmailError"><?= e($registerErrors['email'] ?? '') ?></p>

                        </div>


                        <!-- PHONE -->
                        <div class="form-group">

                            <label for="registerPhone">
                                Numéro de téléphone
                            </label>

                            <input
                                type="text"
                                id="registerPhone"
                                name="phone"
                                class="<?= isset($registerErrors['phone']) ? 'has-error' : '' ?>"
                                value="<?= e($old['phone'] ?? '') ?>"
                                placeholder="+216 XX XXX XXX"
                            >
                            <p class="field-error" id="registerPhoneError"><?= e($registerErrors['phone'] ?? '') ?></p>

                        </div>


                        <!-- PLUMBER SPECIFIC FIELDS -->
                        <div id="plumberFields" class="<?= $oldRole == 'plumber' ? '' : 'hidden' ?>">

                            <!-- GOVERNORATE DROPDOWN -->
                            <div class="form-group">

                                <label for="serviceArea">
                                    Zone de service
                                </label>

                                <select id="serviceArea" name="service_area" class="<?= isset($registerErrors['service_area']) ? 'has-error' : '' ?>">

                                    <option value="">
                                        Sélectionnez votre gouvernorat
                                    </option>

                                    <?php foreach ($governorates as $governorate) { ?>
                                        <option value="<?= e($governorate) ?>" <?= ($old['service_area'] ?? '') === $governorate ? 'selected' : '' ?>><?= e($governorate) ?></option>
                                    <?php } ?>

                                </select>
                                <p class="field-error" id="serviceAreaError"><?= e($registerErrors['service_area'] ?? '') ?></p>

                            </div>


                            <!-- EXPERIENCE -->
                            <div class="form-group">

                                <label for="experience">
                                    Années d'expérience
                                </label>

                                <input
                                    type="text"
                                    id="experience"
                                    name="experience"
                                    class="<?= isset($registerErrors['experience']) ? 'has-error' : '' ?>"
                                    value="<?= e($old['experience'] ?? '') ?>"
                                    placeholder="ex. 5"
                                >
                                <p class="field-error" id="experienceError"><?= e($registerErrors['experience'] ?? '') ?></p>

                            </div>

                        </div>


                        <!-- PASSWORD -->
                        <div class="form-group">

                            <label for="registerPassword">
                                Mot de passe
                            </label>

                            <div class="password-wrapper">

                                <input
                                    type="password"
                                    id="registerPassword"
                                    name="password"
                                    class="<?= isset($registerErrors['password']) ? 'has-error' : '' ?>"
                                    placeholder="Créez un mot de passe"
                                >

                                <button type="button"
                                    class="toggle-password"
                                    data-target="registerPassword">
                                    Afficher
                                </button>

                            </div>
                            <p class="field-error" id="registerPasswordError"><?= e($registerErrors['password'] ?? '') ?></p>

                        </div>


                        <!-- CONFIRM PASSWORD -->
                        <div class="form-group">

                            <label for="confirmPassword">
                                Confirmer le mot de passe
                            </label>

                            <input
                                type="password"
                                id="confirmPassword"
                                name="confirm_password"
                                class="<?= isset($registerErrors['confirm_password']) ? 'has-error' : '' ?>"
                                placeholder="Confirmez votre mot de passe"
                            >
                            <p class="field-error" id="confirmPasswordError"><?= e($registerErrors['confirm_password'] ?? '') ?></p>

                        </div>


                        <button type="submit" class="primary-btn">
                            Créer un compte <span>→</span>
                        </button>

                    </form>


                    <p class="switch-text register-switch">

                        Vous avez déjà un compte ?

                        <button type="button"
                            class="text-btn"
                            id="showLogin">
                            Se connecter
                        </button>

                    </p>

                </div>

            </div>

        </section>

    </main>


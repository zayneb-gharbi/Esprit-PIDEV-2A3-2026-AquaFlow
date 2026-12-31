// GET ELEMENTS

const loginView = document.getElementById("loginView");
const registerView = document.getElementById("registerView");

const showRegister = document.getElementById("showRegister");
const showLogin = document.getElementById("showLogin");

const loginForm = document.getElementById("loginForm");
const registerForm = document.getElementById("registerForm");

// message general d'un formulaire (en haut) : jeton invalide, compte cree...
const loginAlert = document.getElementById("loginAlert");
const registerAlert = document.getElementById("registerAlert");

const plumberFields = document.getElementById("plumberFields");


// FIELD ERRORS
// Chaque champ a un <p class="field-error" id="{idDuChamp}Error"> juste sous lui :
// l'erreur s'affiche donc sous le champ concerne, jamais en bas de la page.

function setFieldError(inputId, text) {

    const input = document.getElementById(inputId);
    const error = document.getElementById(inputId + "Error");

    if (error) {
        error.textContent = text;
    }

    if (input) {
        input.classList.add("has-error");
    }

}


function clearFieldError(inputId) {

    const input = document.getElementById(inputId);
    const error = document.getElementById(inputId + "Error");

    if (error) {
        error.textContent = "";
    }

    if (input) {
        input.classList.remove("has-error");
    }

}


function clearAllFieldErrors() {

    document.querySelectorAll(".auth-wrapper .field-error").forEach(function (error) {
        error.textContent = "";
    });

    document.querySelectorAll(".auth-wrapper .has-error").forEach(function (input) {
        input.classList.remove("has-error");
    });

}


// MESSAGE GENERAL (en haut du formulaire)

function clearAlerts() {

    [loginAlert, registerAlert].forEach(function (alertBox) {

        if (alertBox) {
            alertBox.textContent = "";
            alertBox.className = "message form-alert";
        }

    });

}


// quand l'utilisateur corrige un champ, son erreur disparait

document.querySelectorAll(
    ".auth-wrapper input:not([type='radio']), .auth-wrapper select"
).forEach(function (field) {

    const clear = function () {
        clearFieldError(field.id);
    };

    field.addEventListener("input", clear);
    field.addEventListener("change", clear);

});


// SWITCH BETWEEN LOGIN AND REGISTER

showRegister.addEventListener("click", function () {

    loginView.classList.remove("active");
    registerView.classList.add("active");

    clearAlerts();
    clearAllFieldErrors();

    window.scrollTo({ top: 0, behavior: "smooth" });

});


showLogin.addEventListener("click", function () {

    registerView.classList.remove("active");
    loginView.classList.add("active");

    clearAlerts();
    clearAllFieldErrors();

    window.scrollTo({ top: 0, behavior: "smooth" });

});


// PASSWORD VISIBILITY

const passwordButtons = document.querySelectorAll(".toggle-password");

passwordButtons.forEach(function (button) {

    button.addEventListener("click", function () {

        const inputId = button.dataset.target;
        const passwordInput = document.getElementById(inputId);

        if (passwordInput.type === "password") {

            passwordInput.type = "text";
            button.textContent = "Masquer";

        } else {

            passwordInput.type = "password";
            button.textContent = "Afficher";

        }

    });

});


// ROLE SELECTION

const roleCards = document.querySelectorAll(".role-card");
const roleInputs = document.querySelectorAll('input[name="role"]');

roleInputs.forEach(function (input) {

    input.addEventListener("change", function () {

        roleCards.forEach(function (card) {
            card.classList.remove("selected");
        });

        input.closest(".role-card").classList.add("selected");


        if (input.value === "plumber") {

            plumberFields.classList.remove("hidden");

        } else {

            plumberFields.classList.add("hidden");

            // champs plombier caches : on efface leurs erreurs
            clearFieldError("serviceArea");
            clearFieldError("experience");

        }

        clearAlerts();

    });

});


// VALIDATION FUNCTIONS


// CHECK FIRST NAME AND LAST NAME
// Only English letters A-Z and a-z are accepted.

function validateName(name) {

    const namePattern = /^[a-zA-Z]+$/;

    return namePattern.test(name);

}


// CHECK EMAIL

function validateEmail(email) {

    const emailPattern =
        /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;

    return emailPattern.test(email);

}


// CHECK TUNISIAN PHONE NUMBER

function validatePhone(phone) {

    const cleanPhone = phone.replace(/[\s-]/g, "");

    const phonePattern = /^(?:\+216|00216)?[2-9][0-9]{7}$/;

    return phonePattern.test(cleanPhone);

}


// CHECK PASSWORD

function validatePassword(password) {

    const passwordPattern =
        /^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9]).{8,}$/;

    return passwordPattern.test(password);

}


// Place le curseur dans le premier champ en erreur

function focusFirstError(inputIds) {

    for (let i = 0; i < inputIds.length; i++) {

        const input = document.getElementById(inputIds[i]);

        if (input && input.classList.contains("has-error")) {
            input.focus();
            return;
        }

    }

}


// LOGIN FORM

loginForm.addEventListener("submit", function (event) {

    event.preventDefault();

    clearAlerts();
    clearAllFieldErrors();

    const identifier =
        document.getElementById("loginIdentifier").value.trim();

    const password =
        document.getElementById("loginPassword").value;

    let valid = true;


    // CHECK EMPTY FIELDS (une erreur sous chaque champ vide)

    if (identifier === "") {

        setFieldError(
            "loginIdentifier",
            "Veuillez saisir votre e-mail ou votre numéro de téléphone."
        );

        valid = false;

    }

    if (password === "") {

        setFieldError(
            "loginPassword",
            "Veuillez saisir votre mot de passe."
        );

        valid = false;

    }

    if (!valid) {

        focusFirstError(["loginIdentifier", "loginPassword"]);

        return;

    }


    // clean spaces/dashes (phones are saved without them), then send to PHP

    document.getElementById("loginIdentifier").value =
        identifier.replace(/[\s-]/g, "");

    loginForm.submit();

});


// REGISTRATION FORM

registerForm.addEventListener("submit", function (event) {

    event.preventDefault();

    clearAlerts();
    clearAllFieldErrors();


    // GET VALUES

    const firstName =
        document.getElementById("firstName").value.trim();

    const lastName =
        document.getElementById("lastName").value.trim();

    const email =
        document.getElementById("registerEmail").value.trim();

    const phone =
        document.getElementById("registerPhone").value.trim();

    const password =
        document.getElementById("registerPassword").value;

    const confirmPassword =
        document.getElementById("confirmPassword").value;

    const selectedRole =
        document.querySelector('input[name="role"]:checked').value;

    const fieldOrder = [
        "firstName",
        "lastName",
        "registerEmail",
        "registerPhone",
        "serviceArea",
        "experience",
        "registerPassword",
        "confirmPassword"
    ];

    let valid = true;


    // CHECK FIRST NAME

    if (firstName === "") {

        setFieldError("firstName", "Le prénom est obligatoire.");
        valid = false;

    } else if (!validateName(firstName)) {

        setFieldError(
            "firstName",
            "Le prénom doit contenir uniquement des lettres anglaises (A-Z)."
        );
        valid = false;

    }


    // CHECK LAST NAME

    if (lastName === "") {

        setFieldError("lastName", "Le nom est obligatoire.");
        valid = false;

    } else if (!validateName(lastName)) {

        setFieldError(
            "lastName",
            "Le nom doit contenir uniquement des lettres anglaises (A-Z)."
        );
        valid = false;

    }


    // CHECK EMAIL

    if (email === "") {

        setFieldError("registerEmail", "L'adresse e-mail est obligatoire.");
        valid = false;

    } else if (!validateEmail(email)) {

        setFieldError(
            "registerEmail",
            "Veuillez saisir une adresse e-mail valide."
        );
        valid = false;

    }


    // CHECK PHONE NUMBER

    if (phone === "") {

        setFieldError("registerPhone", "Le numéro de téléphone est obligatoire.");
        valid = false;

    } else if (!validatePhone(phone)) {

        setFieldError(
            "registerPhone",
            "Veuillez saisir un numéro de téléphone tunisien valide."
        );
        valid = false;

    }


    // PLUMBER VALIDATION

    if (selectedRole === "plumber") {

        const serviceArea =
            document.getElementById("serviceArea").value;

        const experience =
            document.getElementById("experience").value.trim();


        // CHECK GOVERNORATE

        if (serviceArea === "") {

            setFieldError(
                "serviceArea",
                "Veuillez sélectionner votre zone de service."
            );
            valid = false;

        }


        // CHECK EXPERIENCE

        if (experience === "") {

            setFieldError(
                "experience",
                "Veuillez saisir vos années d'expérience."
            );
            valid = false;

        } else if (!/^(0|[1-9][0-9]?)$/.test(experience) || Number(experience) > 70) {

            setFieldError(
                "experience",
                "L'expérience doit être un nombre entier entre 0 et 70."
            );
            valid = false;

        }

    }   // end of plumber validation


    // CHECK PASSWORD

    if (password === "") {

        setFieldError("registerPassword", "Le mot de passe est obligatoire.");
        valid = false;

    } else if (!validatePassword(password)) {

        setFieldError(
            "registerPassword",
            "Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial."
        );
        valid = false;

    }


    // CHECK PASSWORD CONFIRMATION

    if (confirmPassword === "") {

        setFieldError("confirmPassword", "Veuillez confirmer votre mot de passe.");
        valid = false;

    } else if (password !== confirmPassword) {

        setFieldError(
            "confirmPassword",
            "Les mots de passe ne correspondent pas."
        );
        valid = false;

    }


    if (!valid) {

        focusFirstError(fieldOrder);

        return;

    }


    // EVERYTHING IS VALID: clean the phone number, then send the form to PHP

    document.getElementById("registerPhone").value =
        phone.replace(/[\s-]/g, "");

    registerForm.submit();

});

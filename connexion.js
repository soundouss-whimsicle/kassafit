/**
 * Valide le formulaire de connexion avant son envoi à connexion.php.
 */

const formulaireConnexion = document.getElementById("connexion");
const messageErreur = document.getElementById("erreur");

/* ===== Validation de l'email ===== */

function estEmailValide(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

/* ===== Vérification du formulaire ===== */

function verifierFormulaire() {
    const email = document.getElementById("email").value.trim();
    const mdp = document.getElementById("password").value;

    if (email === "" || mdp === "") {
        return "Remplis tous les champs.";
    }

    if (!estEmailValide(email)) {
        return "L'adresse e-mail n'est pas valide.";
    }

    return "";
}

/* ===== Envoi du formulaire ===== */

formulaireConnexion.addEventListener("submit", (event) => {
    const erreur = verifierFormulaire();

    if (erreur !== "") {
        event.preventDefault();
        messageErreur.textContent = erreur;
    } else {
        messageErreur.textContent = "";
    }
});

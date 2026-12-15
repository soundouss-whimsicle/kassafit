/**
 * ============================================================
 * Fichier : inscription.js
 * Rôle    : validation JavaScript du formulaire d'INSCRIPTION
 *           (#inscription) avant l'envoi à inscription.php.
 * Page    : Creation_de_compte.html
 * ============================================================
 */

/* ============================================================
 * 1. ÉLÉMENTS DE LA PAGE
 * ============================================================ */

const formulaire = document.getElementById("inscription");
const message = document.getElementById("erreur-inscription");

/* ============================================================
 * 2. FONCTIONS UTILITAIRES
 * ============================================================ */

// Vrai si la valeur est vide (espaces ignorés).
function estVide(valeur) {
    return valeur.trim() === "";
}

// Vrai si l'adresse e-mail a un format valide.
function estEmailValide(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

/* ============================================================
 * 3. VÉRIFICATION DU FORMULAIRE
 * ============================================================ */

// Retourne un message d'erreur, ou une chaîne vide si tout est correct.
function verifierFormulaire() {
    const prenom = document.getElementById("prenom").value;
    const nom = document.getElementById("nom").value;
    const email = document.getElementById("email").value;
    const mdp = document.getElementById("nouveau-mdp").value;
    const confirmation = document.getElementById("confirmation").value;
    const conditions = document.getElementById("conditions").checked;

    if (estVide(prenom) || estVide(nom) || estVide(email) || estVide(mdp)) {
        return "Remplis tous les champs obligatoires.";
    }
    if (!estEmailValide(email)) {
        return "L'adresse e-mail n'est pas valide.";
    }
    if (mdp.length < 8) {
        return "Le mot de passe doit contenir au moins 8 caractères.";
    }
    if (mdp !== confirmation) {
        return "Les deux mots de passe ne sont pas identiques.";
    }
    if (!conditions) {
        return "Tu dois accepter les conditions d'utilisation.";
    }
    return "";
}

/* ============================================================
 * 4. ÉVÉNEMENT : ENVOI DU FORMULAIRE
 * ============================================================ */

formulaire.addEventListener("submit", function (e) {
    const erreur = verifierFormulaire();

    if (erreur !== "") {
        // Erreur : on bloque l'envoi et on affiche le message.
        e.preventDefault();
        message.textContent = erreur;
    } else {
        message.textContent = "";
    }
});

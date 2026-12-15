/* Vérifie le formulaire d'inscription avant son envoi à inscription.php. */

/* ============================================================
 * 1. ÉLÉMENTS DE LA PAGE
 * ============================================================ */

const formulaire = document.getElementById("inscription");
const message = document.getElementById("erreur-inscription");

/* ============================================================
 * 2. FONCTIONS UTILITAIRES
 * ============================================================ */

// Reçoit un texte et indique s'il ne contient que des espaces ou rien.
function estVide(valeur) {
    return valeur.trim() === "";
}

// Reçoit une adresse e-mail et indique si son format est valide.
function estEmailValide(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

/* ============================================================
 * 3. VÉRIFICATION DU FORMULAIRE
 * ============================================================ */

// Lit les champs et renvoie un message d'erreur ou une chaîne vide.
function verifierFormulaire() {
    const prenom = document.getElementById("prenom").value;
    const nom = document.getElementById("nom").value;
    const email = document.getElementById("email").value;
    const motDePasse = document.getElementById("nouveau-mdp").value;
    const confirmation = document.getElementById("confirmation").value;
    const conditions = document.getElementById("conditions").checked;

    if (estVide(prenom) || estVide(nom) || estVide(email) || estVide(motDePasse)) {
        return "Remplis tous les champs obligatoires.";
    }
    if (!estEmailValide(email)) {
        return "L'adresse e-mail n'est pas valide.";
    }
    if (motDePasse.length < 8) {
        return "Le mot de passe doit contenir au moins 8 caractères.";
    }
    if (motDePasse !== confirmation) {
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

formulaire.addEventListener("submit", function (evenement) {
    const erreur = verifierFormulaire();

    if (erreur !== "") {
        // Erreur : on bloque l'envoi et on affiche le message.
        evenement.preventDefault();
        message.textContent = erreur;
    } else {
        message.textContent = "";
    }
});

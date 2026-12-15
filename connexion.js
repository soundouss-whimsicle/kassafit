/* Vérifie les champs du formulaire de connexion avant son envoi. */

const formulaireConnexion = document.getElementById('connexion');
const messageErreur = document.getElementById('erreur');

// Reçoit une adresse e-mail et indique si son format est valide.
function estEmailValide(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

// Lit le formulaire et renvoie un message si une valeur est incorrecte.
function verifierFormulaire() {
    const email = document.getElementById('email').value.trim();
    const motDePasse = document.getElementById('password').value;

    if (email === '' || motDePasse === '') {
        return 'Remplis tous les champs.';
    }

    if (!estEmailValide(email)) {
        return "L'adresse e-mail n'est pas valide.";
    }

    return '';
}

// Bloque l'envoi seulement si le formulaire contient une erreur.
formulaireConnexion.addEventListener('submit', function (evenement) {
    const erreur = verifierFormulaire();

    if (erreur !== '') {
        evenement.preventDefault();
        messageErreur.textContent = erreur;
    } else {
        messageErreur.textContent = '';
    }
});

/**
 * ============================================================
 * Fichier : panier.js
 * Rôle    : page panier (lecture du localStorage, quantités,
 *           suppression, totaux et frais de livraison).
 * Page    : panier.html
 * Règle   : livraison gratuite dès 500 DH, sinon 35 DH.
 * ============================================================
 */

/* ============================================================
 * 1. ÉLÉMENTS DE LA PAGE
 * ============================================================ */

const panierVide = document.querySelector("#panierVide");
const tablePanier = document.querySelector("#tablePanier");
const listeProduits = document.querySelector("#listeProduits");
const prixTotal = document.querySelector("#prixTotal");
const totalProduits = document.querySelector("#totalProduits");
const fraisLivraison = document.querySelector("#fraisLivraison");
const compteurPanier = document.querySelector("#badgePanier");

/* ============================================================
 * 2. COMPTEUR DU PANIER
 * ============================================================ */

// Affiche le nombre total d'articles dans le badge du panier.
function afficherCompteur() {
    let panier = JSON.parse(localStorage.getItem("panier")) || [];
    let nombreArticles = 0;

    for (let i = 0; i < panier.length; i++) {
        nombreArticles += Number(panier[i].quantite) || 0;
    }

    if (compteurPanier) compteurPanier.textContent = nombreArticles;
}

afficherCompteur();

/* ============================================================
 * 3. DONNÉES DU PANIER
 * ============================================================ */

// Récupère le panier enregistré.
let panier = JSON.parse(localStorage.getItem("panier")) || [];

// Initialise les totaux.
let total = 0;
let totalFinal = 0;
let livraison = 0;

// Affiche le tableau ou le message « panier vide ».
if (panier.length === 0) {
    tablePanier.hidden = true;
    panierVide.hidden = false;
} else {
    tablePanier.hidden = false;
    panierVide.hidden = true;
}

/* ============================================================
 * 4. LIGNES DU PANIER
 * ============================================================ */

for (let i = 0; i < panier.length; i++) {

    // --- Création de la ligne et de ses cellules ---
    const ligne = document.createElement("tr");

    const celluleNom = document.createElement("td");
    const cellulePrix = document.createElement("td");
    const celluleQuantite = document.createElement("td");
    const celluleSousTotal = document.createElement("td");
    const celluleAction = document.createElement("td");

    const boutonSupprimer = document.createElement("button");

    // --- Sélecteur de quantité (1 à 10) ---
    const selectQuantite = document.createElement("select");
    selectQuantite.setAttribute("aria-label", `Quantité de ${panier[i].nom}`);
    for (let quantite = 1; quantite <= 10; quantite++) {
        const option = document.createElement("option");
        option.value = quantite;
        option.textContent = quantite;
        option.selected = quantite === Number(panier[i].quantite);
        selectQuantite.appendChild(option);
    }
    celluleQuantite.appendChild(selectQuantite);

    // --- Image et nom du produit ---
    const imageProduit = document.createElement("img");
    imageProduit.src = panier[i].image || "images/image-presentation.png";
    imageProduit.alt = panier[i].nom;
    imageProduit.width = 70;
    celluleNom.appendChild(imageProduit);

    const nomEtVariantes = document.createElement("div");
    const nom = document.createElement("strong");
    nom.textContent = panier[i].nom;
    nomEtVariantes.appendChild(nom);

    const couleur = document.createElement("p");
    couleur.textContent = `Couleur : ${panier[i].couleur || "Non précisée"}`;
    nomEtVariantes.appendChild(couleur);

    const taille = document.createElement("p");
    taille.textContent = `Taille : ${panier[i].taille || "Non précisée"}`;
    nomEtVariantes.appendChild(taille);
    celluleNom.appendChild(nomEtVariantes);

    // --- Remplissage des autres cellules ---
    cellulePrix.textContent = panier[i].prix + " DH";

    // --- Sous-total de la ligne ---
    let sousTotalCourant = Number(panier[i].prix) * Number(panier[i].quantite);
    const sousTotal = sousTotalCourant;
    celluleSousTotal.textContent = sousTotal + " DH";

    // Additionne les sous-totaux.
    total += sousTotal;

    // --- Changement de quantité : recalcule la ligne et les totaux ---
    selectQuantite.addEventListener("change", () => {
        panier[i].quantite = Number(selectQuantite.value);
        localStorage.setItem("panier", JSON.stringify(panier));
        afficherCompteur();

        const nouveauSousTotal = Number(panier[i].prix) * panier[i].quantite;
        celluleSousTotal.textContent = nouveauSousTotal + " DH";
        total += nouveauSousTotal - sousTotalCourant;
        sousTotalCourant = nouveauSousTotal;

        livraison = total >= 500 ? 0 : 35;
        totalProduits.textContent = total + " DH";
        fraisLivraison.textContent = livraison + " DH";
        prixTotal.textContent = (total + livraison) + " DH";
    });

    // --- Icône et gestion de la suppression ---
    boutonSupprimer.innerHTML = '<i class="fa-solid fa-trash"></i>';
    celluleAction.appendChild(boutonSupprimer);

    boutonSupprimer.addEventListener("click", () => {
        panier.splice(i, 1);
        localStorage.setItem("panier", JSON.stringify(panier));
        location.reload();
    });

    // --- Assemblage de la ligne et ajout au tableau ---
    ligne.appendChild(celluleNom);
    ligne.appendChild(cellulePrix);
    ligne.appendChild(celluleQuantite);
    ligne.appendChild(celluleSousTotal);
    ligne.appendChild(celluleAction);

    listeProduits.appendChild(ligne);
}

/* ============================================================
 * 5. TOTAUX
 * ============================================================ */

// Frais de livraison : gratuits dès 500 DH.
if (total >= 500) {
    livraison = 0;
} else {
    livraison = 35;
}

// Total final.
totalFinal = total + livraison;

// Affichage des montants.
totalProduits.textContent = total + " DH";
fraisLivraison.textContent = livraison + " DH";
prixTotal.textContent = totalFinal + " DH";

/**
 * ============================================================
 * Fichier : panier.js
 * Rôle    : page panier (lecture du localStorage, quantités,
 *           suppression, totaux et frais de livraison).
 * Page    : panier.html
 * Règle   : livraison gratuite dès 500 DH, sinon 35 DH.
 * ============================================================
 */

const REMISE_POURCENTAGE = 20;
const SEUIL_REMISE_QUANTITE = 2;

/* ============================================================
 * 1. ÉLÉMENTS DE LA PAGE
 * ============================================================ */

const panierVide = document.querySelector("#panierVide");
const tablePanier = document.querySelector("#tablePanier");
const listeProduits = document.querySelector("#listeProduits");
const prixTotal = document.querySelector("#prixTotal");
const totalProduits = document.querySelector("#totalProduits");
const montantRemise = document.querySelector("#montantRemise");
const fraisLivraison = document.querySelector("#fraisLivraison");
const compteurPanier = document.querySelector("#badgePanier");
const panier = JSON.parse(localStorage.getItem("panier")) || [];

/* ============================================================
 * 2. COMPTEUR DU PANIER
 * ============================================================ */

// Affiche le nombre total d'articles dans le badge du panier.
function afficherCompteur() {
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

const lignesPanier = [];

// Recalcule les remises par produit, en regroupant toutes ses variantes.
function afficherTotaux() {
    const quantitesParProduit = {};
    for (let i = 0; i < panier.length; i++) {
        const idProduit = String(panier[i].id);
        quantitesParProduit[idProduit] = (quantitesParProduit[idProduit] || 0)
            + Number(panier[i].quantite);
    }

    let total = 0;
    let economie = 0;
    for (let i = 0; i < lignesPanier.length; i++) {
        const lignePanier = lignesPanier[i];
        const quantite = Number(lignePanier.article.quantite);
        const prixNormal = Number(lignePanier.article.prix);
        const remiseActive = quantitesParProduit[String(lignePanier.article.id)] >= SEUIL_REMISE_QUANTITE;
        const prixUnitaire = remiseActive
            ? Math.round((prixNormal * (1 - REMISE_POURCENTAGE / 100) + Number.EPSILON) * 100) / 100
            : prixNormal;
        const sousTotal = Math.round((prixUnitaire * quantite + Number.EPSILON) * 100) / 100;

        lignePanier.cellulePrix.replaceChildren();
        if (remiseActive) {
            const prixBarre = document.createElement("s");
            prixBarre.textContent = prixNormal + " DH";
            lignePanier.cellulePrix.appendChild(prixBarre);
            lignePanier.cellulePrix.appendChild(document.createTextNode(" "));

            const prixRemise = document.createElement("strong");
            prixRemise.textContent = prixUnitaire + " DH";
            lignePanier.cellulePrix.appendChild(prixRemise);
            lignePanier.cellulePrix.appendChild(document.createTextNode(" "));

            const etiquetteRemise = document.createElement("small");
            etiquetteRemise.textContent = `-${REMISE_POURCENTAGE}%`;
            lignePanier.cellulePrix.appendChild(etiquetteRemise);
            economie += (prixNormal - prixUnitaire) * quantite;
        } else {
            lignePanier.cellulePrix.textContent = prixNormal + " DH";
        }

        lignePanier.celluleSousTotal.textContent = sousTotal + " DH";
        total += sousTotal;
    }

    total = Math.round((total + Number.EPSILON) * 100) / 100;
    economie = Math.round((economie + Number.EPSILON) * 100) / 100;
    const livraison = total >= 500 ? 0 : 35;
    totalProduits.textContent = total + " DH";
    montantRemise.textContent = economie + " DH";
    fraisLivraison.textContent = livraison + " DH";
    prixTotal.textContent = (total + livraison) + " DH";
}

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

for (let index = 0; index < panier.length; index++) {
    const article = panier[index];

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
    for (let quantite = 1; quantite <= 10; quantite++) {
        const option = document.createElement("option");
        option.value = quantite;
        option.textContent = quantite;
        option.selected = quantite === Number(article.quantite);
        selectQuantite.appendChild(option);
    }
    celluleQuantite.appendChild(selectQuantite);

    // --- Image et nom du produit ---
    const imageProduit = document.createElement("img");
    imageProduit.src = article.image || "images/image-presentation.png";
    imageProduit.alt = article.nom;
    imageProduit.width = 70;
    celluleNom.appendChild(imageProduit);

    const nomEtVariantes = document.createElement("div");
    const nom = document.createElement("strong");
    nom.textContent = article.nom;
    nomEtVariantes.appendChild(nom);

    const couleur = document.createElement("p");
    couleur.textContent = `Couleur : ${article.couleur || "Non précisée"}`;
    nomEtVariantes.appendChild(couleur);

    const taille = document.createElement("p");
    taille.textContent = `Taille : ${article.taille || "Non précisée"}`;
    nomEtVariantes.appendChild(taille);
    celluleNom.appendChild(nomEtVariantes);

    lignesPanier.push({
        article: article,
        cellulePrix: cellulePrix,
        celluleSousTotal: celluleSousTotal
    });

    // --- Changement de quantité : recalcule la ligne et les totaux ---
    selectQuantite.addEventListener('change', function () {
        article.quantite = Number(selectQuantite.value);
        localStorage.setItem("panier", JSON.stringify(panier));
        afficherCompteur();
        afficherTotaux();
    });

    // --- Icône et gestion de la suppression ---
    boutonSupprimer.innerHTML = '<i class="fa-solid fa-trash"></i>';
    celluleAction.appendChild(boutonSupprimer);

    boutonSupprimer.addEventListener('click', function () {
        const indexArticle = panier.indexOf(article);
        const indexLigne = lignesPanier.findIndex(function (lignePanier) {
            return lignePanier.article === article;
        });
        if (indexArticle === -1 || indexLigne === -1) return;

        panier.splice(indexArticle, 1);
        lignesPanier[indexLigne].element.remove();
        lignesPanier.splice(indexLigne, 1);
        localStorage.setItem("panier", JSON.stringify(panier));
        afficherCompteur();
        tablePanier.hidden = panier.length === 0;
        panierVide.hidden = panier.length !== 0;
        boutonCheckout.hidden = panier.length === 0;
        afficherTotaux();
    });

    // --- Assemblage de la ligne et ajout au tableau ---
    ligne.appendChild(celluleNom);
    ligne.appendChild(cellulePrix);
    ligne.appendChild(celluleQuantite);
    ligne.appendChild(celluleSousTotal);
    ligne.appendChild(celluleAction);
    lignesPanier[lignesPanier.length - 1].element = ligne;

    listeProduits.appendChild(ligne);
}

/* ============================================================
 * 5. TOTAUX
 * ============================================================ */

// Affiche les prix initiaux, les remises et les totaux.
afficherTotaux();

/* ============================================================
 * 6. PAIEMENT DÉMO ET CONFIRMATION DE COMMANDE
 * ============================================================ */

const boutonCheckout = document.querySelector("#ouvrirCheckout");
const panneauCheckout = document.querySelector("#checkoutPanel");
const formulaireCheckout = document.querySelector("#checkoutForm");
const messageCheckout = document.querySelector("#checkoutMessage");
const lienConnexionCheckout = document.querySelector("#checkoutLogin");
const confirmationCommande = document.querySelector("#confirmationCommande");
const referenceCommande = document.querySelector("#referenceCommande");
const boutonConfirmerPaiement = document.querySelector("#confirmerPaiement");

boutonCheckout.hidden = panier.length === 0;

boutonCheckout.addEventListener('click', async function () {
    panneauCheckout.hidden = false;
    messageCheckout.textContent = "";
    lienConnexionCheckout.hidden = true;

    try {
        const reponse = await fetch("panier_commande.php?action=profil");
        const resultat = await reponse.json();
        if (!reponse.ok) {
            messageCheckout.textContent = resultat.message || "Impossible de vérifier votre compte.";
            lienConnexionCheckout.hidden = reponse.status !== 401;
            panneauCheckout.scrollIntoView({ behavior: "smooth", block: "start" });
            return;
        }
        document.querySelector("#nomClient").value = resultat.nom;
        document.querySelector("#emailClient").value = resultat.email || "";
    } catch {
        messageCheckout.textContent = "Le serveur est inaccessible. Réessayez plus tard.";
    }

    panneauCheckout.scrollIntoView({ behavior: "smooth", block: "start" });
});

formulaireCheckout.addEventListener('submit', async function (evenement) {
    evenement.preventDefault();
    messageCheckout.textContent = "";
    lienConnexionCheckout.hidden = true;

    const panierActuel = JSON.parse(localStorage.getItem('panier')) || [];
    if (panierActuel.length === 0) {
        messageCheckout.textContent = "Votre panier est vide.";
        return;
    }

    boutonConfirmerPaiement.disabled = true;
    try {
        const paiementChoisi = formulaireCheckout.querySelector('input[name="paiement"]:checked');
        let typePaiement = '';
        if (paiementChoisi) {
            typePaiement = paiementChoisi.value;
        }

        const reponse = await fetch("panier_commande.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                nom: document.querySelector("#nomClient").value,
                adresse: document.querySelector("#adresseLivraison").value,
                telephone: document.querySelector("#telephoneClient").value,
                paiement: typePaiement,
                panier: panierActuel
            })
        });
        const resultat = await reponse.json();

        if (!reponse.ok || resultat.success !== true) {
            messageCheckout.textContent = resultat.message || "La commande n'a pas pu être enregistrée.";
            lienConnexionCheckout.hidden = reponse.status !== 401;
            return;
        }

        // Le navigateur ne vide le panier qu'après la confirmation du serveur.
        localStorage.removeItem('panier');
        while (listeProduits.firstChild) {
            listeProduits.removeChild(listeProduits.firstChild);
        }
        tablePanier.hidden = true;
        panierVide.hidden = false;
        boutonCheckout.hidden = true;
        panneauCheckout.hidden = true;
        compteurPanier.textContent = "0";
        referenceCommande.textContent = resultat.reference;
        confirmationCommande.hidden = false;
        confirmationCommande.scrollIntoView({ behavior: "smooth", block: "center" });
    } catch {
        messageCheckout.textContent = "Le serveur est inaccessible. Votre panier a été conservé ; réessayez.";
    } finally {
        boutonConfirmerPaiement.disabled = false;
    }
});

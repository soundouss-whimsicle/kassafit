/**
 * ============================================================
 * Fichier : fiche-produit.js
 * Rôle    : fiche d'un produit (infos, couleur, taille, quantité)
 *           et ajout au panier (localStorage).
 * Page    : fiche-produit.html?id=...
 * Dépend  : chargerProduits() de catalogue.js
 * ============================================================
 */

/* ============================================================
 * 1. ÉLÉMENTS DE LA PAGE
 * ============================================================ */

const image = document.querySelector("#imageProduit");
const imageSecours = image.getAttribute("src");
const erreurCouleur = document.querySelector("#erreurCouleur");
const erreurTaille = document.querySelector("#erreurTaille");

const quantite = document.querySelector("#quantite");
const form = document.querySelector("#form");
const plus = document.querySelector("#plus");
const moins = document.querySelector("#moins");

const nomProduit = document.querySelector("#nomProduit");
const prixProduit = document.querySelector("#prixProduit");
const compteurPanier = document.querySelector("#badgePanier");
const descriptionProduit = document.querySelector("#descriptionProduit");
const disponibiliteProduit = document.querySelector("#disponibiliteProduit");

/* ============================================================
 * 2. ÉTAT DE LA PAGE
 * ============================================================ */

let produitSelectionne = null;
let stockTailleSelectionnee = 0;

/* ============================================================
 * 3. CHARGEMENT ET AFFICHAGE DU PRODUIT
 * ============================================================ */

// Charge le produit demandé dans l'URL, par exemple fiche-produit.html?id=1.
const identifiantDemande = new URLSearchParams(window.location.search).get("id");

chargerProduits().then(function (produits) {
    for (let i = 0; i < produits.length; i++) {
        if (String(produits[i].id) === identifiantDemande) {
            produitSelectionne = produits[i];
            break;
        }
    }

    // Produit absent : message et bouton désactivé.
    if (!produitSelectionne) {
        nomProduit.textContent = "Produit introuvable";
        descriptionProduit.textContent = "Choisissez un produit depuis une page de catégorie.";
        form.querySelector('button[type="submit"]').disabled = true;
        return;
    }

    // Infos générales.
    nomProduit.textContent = produitSelectionne.nom;
    prixProduit.textContent = produitSelectionne.prix;
    descriptionProduit.textContent = produitSelectionne.description;
    image.src = produitSelectionne.image;
    image.alt = produitSelectionne.nom;
    quantite.max = Math.min(produitSelectionne.stock, 10);

    // --- Boutons radio des couleurs et des tailles ---
    function ajouterOptions(conteneur, nomChamp, options) {
        conteneur.replaceChildren();
        for (let index = 0; index < options.length; index++) {
            const valeur = options[index];
            const etiquette = document.createElement("label");
            const choix = document.createElement("input");
            choix.type = "radio";
            choix.name = nomChamp;
            choix.value = valeur;
            choix.id = `${nomChamp}-${index}`;
            etiquette.htmlFor = choix.id;

            if (nomChamp === "taille") {
                // Met à jour la disponibilité de chaque taille selon la couleur.
                choix.disabled = true;
                const stock = document.createElement("span");
                stock.className = "stockTaille";
                stock.textContent = "(choisissez une couleur)";
                etiquette.appendChild(choix);
                etiquette.appendChild(document.createTextNode(` ${valeur} `));
                etiquette.appendChild(stock);
            } else {
                etiquette.appendChild(choix);
                etiquette.appendChild(document.createTextNode(` ${valeur} `));
            }
            conteneur.appendChild(etiquette);
        }
    }

    ajouterOptions(document.querySelector("#optionsCouleur"), "couleur", produitSelectionne.couleurs);
    ajouterOptions(document.querySelector("#optionsTaille"), "taille", produitSelectionne.tailles);

    const boutonAjouter = form.querySelector('button[type="submit"]');
    const stocksParCouleur = produitSelectionne.stocksParCouleur || {};
    const imagesParCouleur = produitSelectionne.imagesParCouleur || {};
    let premiereCouleurDisponible = '';
    let toutesLesVariantesSontIndisponibles = true;
    for (let i = 0; i < produitSelectionne.couleurs.length; i++) {
        const couleur = produitSelectionne.couleurs[i];
        const stocks = stocksParCouleur[couleur] || {};

        for (let j = 0; j < produitSelectionne.tailles.length; j++) {
            const taille = produitSelectionne.tailles[j];
            if (Number(stocks[taille] || 0) > 0) {
                toutesLesVariantesSontIndisponibles = false;
                if (premiereCouleurDisponible === '') {
                    premiereCouleurDisponible = couleur;
                }
            }
        }
    }

    // Coche par défaut la première couleur qui possède au moins une taille en stock.
    if (premiereCouleurDisponible !== '') {
        const choixCouleurs = document.querySelectorAll('input[name="couleur"]');
        for (let i = 0; i < choixCouleurs.length; i++) {
            if (choixCouleurs[i].value === premiereCouleurDisponible) {
                choixCouleurs[i].checked = true;
                break;
            }
        }
    }

    // --- Mise à jour du stock selon la couleur et la taille choisies ---
    const choixTailles = document.querySelectorAll('input[name="taille"]');

    function mettreAJourStockTaille() {
        const couleurChoisie = document.querySelector('input[name="couleur"]:checked');
        if (couleurChoisie) {
            const sourcesPossibles = [
                imagesParCouleur[couleurChoisie.value],
                produitSelectionne.image,
                imageSecours
            ];
            const sourcesImage = [];

            for (let i = 0; i < sourcesPossibles.length; i++) {
                const source = sourcesPossibles[i];
                if (source && !sourcesImage.includes(source)) {
                    sourcesImage.push(source);
                }
            }

            let indexImage = 1;
            image.onerror = function () {
                if (indexImage < sourcesImage.length) {
                    image.src = sourcesImage[indexImage];
                    indexImage++;
                }
            };
            if (sourcesImage.length > 0) {
                image.src = sourcesImage[0];
            }

        }

        let stocksCouleur = {};
        if (couleurChoisie) {
            stocksCouleur = stocksParCouleur[couleurChoisie.value] || {};
        }

        // Active ou désactive chaque taille selon son stock.
        for (let i = 0; i < choixTailles.length; i++) {
            const choix = choixTailles[i];
            const stock = Number(stocksCouleur[choix.value] || 0);
            choix.disabled = !couleurChoisie || stock <= 0;
            const etiquette = choix.closest("label");
            if (!couleurChoisie) {
                etiquette.querySelector(".stockTaille").textContent = "(choisissez une couleur)";
            } else if (stock > 0) {
                etiquette.querySelector(".stockTaille").textContent = `(stock : ${stock})`;
            } else {
                etiquette.querySelector(".stockTaille").textContent = "(indisponible)";
            }
            if (choix.disabled && choix.checked) choix.checked = false;
        }

        // Quantité maximale selon le stock de la taille choisie.
        const tailleChoisie = document.querySelector('input[name="taille"]:checked');
        stockTailleSelectionnee = 0;
        if (tailleChoisie) {
            stockTailleSelectionnee = Number(stocksCouleur[tailleChoisie.value] || 0);
        }
        quantite.max = stockTailleSelectionnee > 0 ? Math.min(stockTailleSelectionnee, 10) : 1;
        if (stockTailleSelectionnee === 0) quantite.value = 1;
        if (Number(quantite.value) > Number(quantite.max)) quantite.value = quantite.max;

        // Le stock absent dans le JSON est traité comme zéro.
        // Bouton « Ajouter au panier » et message de disponibilité.
        boutonAjouter.disabled = toutesLesVariantesSontIndisponibles || stockTailleSelectionnee <= 0;
        if (toutesLesVariantesSontIndisponibles) {
            disponibiliteProduit.textContent = "Disponibilité : toutes les variantes sont épuisées";
        } else if (stockTailleSelectionnee > 0) {
            disponibiliteProduit.textContent = `Disponibilité : en stock (${stockTailleSelectionnee})`;
        } else {
            disponibiliteProduit.textContent = "Disponibilité : choisissez une couleur et une taille en stock";
        }
    }

    const choixCouleurs = document.querySelectorAll('input[name="couleur"]');
    for (let i = 0; i < choixCouleurs.length; i++) {
        choixCouleurs[i].addEventListener('change', mettreAJourStockTaille);
    }
    for (let i = 0; i < choixTailles.length; i++) {
        choixTailles[i].addEventListener('change', mettreAJourStockTaille);
    }
    mettreAJourStockTaille();
}).catch(function (erreur) {
    console.error("Impossible de charger la fiche produit :", erreur);
    nomProduit.textContent = "Impossible de charger le produit";
    descriptionProduit.textContent = "Réessayez plus tard.";
    form.querySelector('button[type="submit"]').disabled = true;
});

/* ============================================================
 * 4. COMPTEUR DU PANIER (au chargement)
 * ============================================================ */

// Affiche le total d'articles déjà présent dans le panier.
const panierInitial = JSON.parse(localStorage.getItem('panier')) || [];
let totalArticles = 0;
for (let i = 0; i < panierInitial.length; i++) {
    totalArticles += Number(panierInitial[i].quantite) || 0;
}
compteurPanier.textContent = totalArticles;

/* ============================================================
 * 5. AJOUT AU PANIER (envoi du formulaire)
 * ============================================================ */

form.addEventListener('submit', function (evenement) {

    erreurCouleur.textContent = "";
    erreurTaille.textContent = "";

    const couleur = document.querySelector('input[name="couleur"]:checked');
    const taille = document.querySelector('input[name="taille"]:checked');

    // --- Validation : couleur et taille obligatoires ---
    if (couleur === null) {
        erreurCouleur.textContent = "Vous devez choisir une couleur";
    }

    if (taille === null) {
        erreurTaille.textContent = "Vous devez choisir une taille";
    }

    if (couleur === null || taille === null) {
        evenement.preventDefault();
        return;
    }

    // Enregistre le produit dans le panier du navigateur.
    evenement.preventDefault();

    // Construit l'objet produit.
    const produit = {
        id: produitSelectionne.id,
        nom: nomProduit.textContent,
        image: produitSelectionne.image,
        prix: Number(prixProduit.textContent),
        couleur: couleur.value,
        taille: taille.value,
        quantite: Number(quantite.value)
    };

    // Récupère le panier existant, ajoute le produit, puis l'enregistre.
    const panier = JSON.parse(localStorage.getItem('panier')) || [];
    panier.push(produit);
    localStorage.setItem('panier', JSON.stringify(panier));

    // Calcule et affiche le nombre d'articles.
    let nombreArticles = 0;
    for (let i = 0; i < panier.length; i++) {
        nombreArticles += panier[i].quantite;
    }
    compteurPanier.textContent = nombreArticles;
});

/* ============================================================
 * 6. QUANTITÉ (+ / -)
 * ============================================================ */

// Bouton +
plus.addEventListener('click', function () {
    if (produitSelectionne && Number(quantite.value) < Math.min(stockTailleSelectionnee, 10)) {
        quantite.value = Number(quantite.value) + 1;
    }
});

// Bouton -
moins.addEventListener('click', function () {
    if (Number(quantite.value) > 1) {
        quantite.value = Number(quantite.value) - 1;
    }
});

/* ============================================================
 * 7. ZOOM DE L'IMAGE
 * ============================================================ */

image.addEventListener('mouseover', function () {
    image.classList.add("zoom");
});

image.addEventListener('mouseout', function () {
    image.classList.remove("zoom");
});

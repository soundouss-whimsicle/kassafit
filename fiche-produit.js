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
const idProduit = document.querySelector("#idProduit");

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

chargerProduits().then((produits) => {
    produitSelectionne = produits.find((produit) => String(produit.id) === identifiantDemande);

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
    idProduit.value = produitSelectionne.id;
    quantite.max = Math.min(produitSelectionne.stock, 10);

    // --- Boutons radio des couleurs et des tailles ---
    const ajouterOptions = (conteneur, nomChamp, options) => {
        conteneur.replaceChildren();
        options.forEach((valeur, index) => {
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
                etiquette.append(choix, ` ${valeur} `, stock);
            } else {
                etiquette.append(choix, ` ${valeur} `);
            }
            conteneur.appendChild(etiquette);
        });
    };

    ajouterOptions(document.querySelector("#optionsCouleur"), "couleur", produitSelectionne.couleurs);
    ajouterOptions(document.querySelector("#optionsTaille"), "taille", produitSelectionne.tailles);

    const boutonAjouter = form.querySelector('button[type="submit"]');
    const stocksParCouleur = produitSelectionne.stocksParCouleur || {};
    const imagesParCouleur = produitSelectionne.imagesParCouleur || {};
    const premiereCouleurDisponible = produitSelectionne.couleurs.find((couleur) => {
        const stocks = stocksParCouleur[couleur] || {};
        return produitSelectionne.tailles.some((taille) => Number(stocks[taille] || 0) > 0);
    });

    // Coche par défaut la première couleur qui possède au moins une taille en stock.
    if (premiereCouleurDisponible) {
        const choixCouleur = Array.from(document.querySelectorAll('input[name="couleur"]'))
            .find((choix) => choix.value === premiereCouleurDisponible);
        if (choixCouleur) choixCouleur.checked = true;
    }

    // --- Mise à jour du stock selon la couleur et la taille choisies ---
    const mettreAJourStockTaille = () => {
        const couleurChoisie = document.querySelector('input[name="couleur"]:checked');
        if (couleurChoisie) {
            const imagesSecours = [produitSelectionne.image, imageSecours]
                .filter((chemin, index, chemins) => chemin && chemins.indexOf(chemin) === index);
            const sourcesImage = [imagesParCouleur[couleurChoisie.value], ...imagesSecours]
                .filter((chemin, index, chemins) => chemin && chemins.indexOf(chemin) === index);
            let indexImage = 0;

            const essayerImageSuivante = () => {
                if (indexImage < sourcesImage.length) {
                    image.src = sourcesImage[indexImage++];
                }
            };

            image.onerror = essayerImageSuivante;
            essayerImageSuivante();
        }

        const stocksCouleur = couleurChoisie
            ? stocksParCouleur[couleurChoisie.value] || {}
            : {};

        // Active ou désactive chaque taille selon son stock.
        document.querySelectorAll('input[name="taille"]').forEach((choix) => {
            const stock = Number(stocksCouleur[choix.value] || 0);
            choix.disabled = !couleurChoisie || stock <= 0;
            const etiquette = choix.closest("label");
            etiquette.querySelector(".stockTaille").textContent = !couleurChoisie
                ? "(choisissez une couleur)"
                : stock > 0 ? `(stock : ${stock})` : "(indisponible)";
            if (choix.disabled && choix.checked) choix.checked = false;
        });

        // Quantité maximale selon le stock de la taille choisie.
        const tailleChoisie = document.querySelector('input[name="taille"]:checked');
        stockTailleSelectionnee = tailleChoisie
            ? Number(stocksCouleur[tailleChoisie.value] || 0)
            : 0;
        quantite.max = stockTailleSelectionnee > 0 ? Math.min(stockTailleSelectionnee, 10) : 1;
        if (stockTailleSelectionnee === 0) quantite.value = 1;
        if (Number(quantite.value) > Number(quantite.max)) quantite.value = quantite.max;

        // Le stock absent dans le JSON est traité comme zéro.
        const toutesLesVariantesSontIndisponibles = !produitSelectionne.couleurs.some((couleur) => {
            const stocks = stocksParCouleur[couleur] || {};
            return produitSelectionne.tailles.some((taille) => Number(stocks[taille] || 0) > 0);
        });

        // Bouton « Ajouter au panier » et message de disponibilité.
        boutonAjouter.disabled = toutesLesVariantesSontIndisponibles || stockTailleSelectionnee <= 0;
        if (toutesLesVariantesSontIndisponibles) {
            disponibiliteProduit.textContent = "Disponibilité : toutes les variantes sont épuisées";
        } else if (stockTailleSelectionnee > 0) {
            disponibiliteProduit.textContent = `Disponibilité : en stock (${stockTailleSelectionnee})`;
        } else {
            disponibiliteProduit.textContent = "Disponibilité : choisissez une couleur et une taille en stock";
        }
    };

    document.querySelectorAll('input[name="couleur"]').forEach((choix) => {
        choix.addEventListener("change", mettreAJourStockTaille);
    });
    document.querySelectorAll('input[name="taille"]').forEach((choix) => {
        choix.addEventListener("change", mettreAJourStockTaille);
    });
    mettreAJourStockTaille();
}).catch((erreur) => {
    console.error("Impossible de charger la fiche produit :", erreur);
    nomProduit.textContent = "Impossible de charger le produit";
    descriptionProduit.textContent = "Réessayez plus tard.";
    form.querySelector('button[type="submit"]').disabled = true;
});

/* ============================================================
 * 4. COMPTEUR DU PANIER (au chargement)
 * ============================================================ */

// Affiche le total d'articles déjà présent dans le panier.
let panierInitial = JSON.parse(localStorage.getItem("panier")) || [];
let totalArticles = panierInitial.reduce((total, produit) => total + (Number(produit.quantite) || 0), 0);
compteurPanier.textContent = totalArticles;

/* ============================================================
 * 5. AJOUT AU PANIER (envoi du formulaire)
 * ============================================================ */

form.addEventListener("submit", (event) => {

    erreurCouleur.textContent = "";
    erreurTaille.textContent = "";

    const couleur = document.querySelector('input[name="couleur"]:checked');
    const taille = document.querySelector('input[name="taille"]:checked');

    // --- Validation : couleur et taille obligatoires ---
    let valide = true;

    if (couleur === null) {
        valide = false;
        erreurCouleur.textContent = "Vous devez choisir une couleur";
    }

    if (taille === null) {
        valide = false;
        erreurTaille.textContent = "Vous devez choisir une taille";
    }

    if (valide === false) {
        event.preventDefault();
        return;
    }

    // Empêche temporairement l'envoi vers PHP.
    event.preventDefault();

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
    let panier = JSON.parse(localStorage.getItem("panier")) || [];
    panier.push(produit);
    localStorage.setItem("panier", JSON.stringify(panier));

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
plus.addEventListener("click", () => {
    if (produitSelectionne && Number(quantite.value) < Math.min(stockTailleSelectionnee, 10)) {
        quantite.value = Number(quantite.value) + 1;
    }
});

// Bouton -
moins.addEventListener("click", () => {
    if (Number(quantite.value) > 1) {
        quantite.value = Number(quantite.value) - 1;
    }
});

/* ============================================================
 * 7. ZOOM DE L'IMAGE
 * ============================================================ */

image.addEventListener("mouseover", () => {
    image.classList.add("zoom");
});

image.addEventListener("mouseout", () => {
    image.classList.remove("zoom");
});

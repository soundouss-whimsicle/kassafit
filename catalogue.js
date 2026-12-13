/**
 * ============================================================
 * Fichier : catalogue.js
 * Rôle    : affiche les produits sur l'accueil et sur les pages
 *           Sets / Tops / Bottoms (cartes, recherche, filtres).
 * Données : produits.php (JSON)
 * Pages   : Acceuil.html, sets.html, tops.html, bottoms.html,
 *           fiche-produit.html (fonction chargerProduits() seulement)
 * ============================================================
 */

/* ============================================================
 * 1. CHARGEMENT DES PRODUITS
 * ============================================================ */

// Demande à PHP la liste des produits au format JSON.
async function chargerProduits() {
    const reponse = await fetch("produits.php");
    const contenu = await reponse.text();
    let produits;

    // Lit le texte avant de le convertir en JSON.
    try {
        produits = JSON.parse(contenu);
    } catch {
        // Ne montre pas le contenu brut de PHP, qui pourrait contenir des détails internes.
        throw new Error("Réponse JSON invalide de produits.php.");
    }

    if (!reponse.ok) {
        const detail = produits.erreur || "Erreur inconnue";
        throw new Error(`Erreur HTTP ${reponse.status} : ${detail}`);
    }

    if (!Array.isArray(produits)) {
        throw new Error("La réponse PHP n'est pas une liste de produits.");
    }

    // PDO peut renvoyer les nombres sous forme de texte : on les convertit.
    const produitsNormalises = produits.map((produit) => ({
        ...produit,
        id: Number(produit.id),
        prix: Number(produit.prix),
        stock: Number(produit.stock),
        couleurs: Array.isArray(produit.couleurs) ? produit.couleurs : [],
        tailles: Array.isArray(produit.tailles) ? produit.tailles : []
    }));

    // Vérifie que chaque produit a la structure attendue.
    const structureValide = produitsNormalises.every((produit) =>
        Number.isInteger(produit.id)
        && Number.isFinite(produit.prix)
        && Number.isFinite(produit.stock)
        && typeof produit.nom === "string"
        && typeof produit.categorie === "string"
        && typeof produit.image === "string"
        && Array.isArray(produit.couleurs)
        && Array.isArray(produit.tailles)
    );

    if (!structureValide) {
        throw new Error("Les données reçues ne correspondent pas aux produits attendus.");
    }

    return produitsNormalises;
}

/* ============================================================
 * 2. AFFICHAGE DES CARTES PRODUITS
 * ============================================================ */

// Crée la carte (article) d'un produit.
function creerCarteProduit(produit) {
    const article = document.createElement("article");

    const image = document.createElement("img");
    image.src = produit.image;
    image.alt = produit.nom;

    const nom = document.createElement("h3");
    nom.textContent = produit.nom;

    const prix = document.createElement("p");
    prix.textContent = `Prix : ${produit.prix} DH`;

    const categorie = document.createElement("p");
    categorie.textContent = `Catégorie : ${produit.categorie}`;

    const description = document.createElement("p");
    description.textContent = produit.description || "Description non disponible.";

    const disponibilite = document.createElement("p");
    disponibilite.textContent = produit.stock > 0
        ? "Disponibilité : en stock"
        : "Disponibilité : épuisé";

    const lien = document.createElement("a");
    lien.href = `fiche-produit.html?id=${encodeURIComponent(produit.id)}`;
    lien.textContent = "Voir le produit";

    article.append(image, nom, prix, categorie, description, disponibilite, lien);
    return article;
}

// Réutilise les cartes du catalogue pour remplir une section donnée.
function afficherProduitsDansSection(section, produits, messageVide) {
    // Efface les anciennes cartes et les anciens messages.
    section.querySelectorAll("article, .messageCatalogue").forEach((element) => element.remove());

    // Aucun produit : affiche le message (s'il y en a un).
    if (produits.length === 0) {
        if (!messageVide) return;
        const paragraphe = document.createElement("p");
        paragraphe.className = "messageCatalogue";
        paragraphe.textContent = messageVide;
        paragraphe.setAttribute("aria-live", "polite");
        section.appendChild(paragraphe);
        return;
    }

    produits.forEach((produit) => section.appendChild(creerCarteProduit(produit)));
}

/* ============================================================
 * 3. RECHERCHE ET CATÉGORIES
 * ============================================================ */

// Met le texte en minuscules, sans accents ni espaces en trop.
function normaliserTexteRecherche(texte) {
    return texte
        .toLocaleLowerCase("fr")
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        // Réduit les espaces répétés et enlève ceux placés au début ou à la fin.
        .replace(/\s+/g, " ")
        .trim();
}

// Associe le nom de catégorie de la base à celui des sections (Ensembles / Hauts / Bas).
function categoriePourSection(categorie) {
    const categorieNormalisee = normaliserTexteRecherche(categorie || "").trim();
    if (["ensembles", "ensemble", "sets", "set"].includes(categorieNormalisee)) return "Ensembles";
    if (["hauts", "haut", "tops", "top"].includes(categorieNormalisee)) return "Hauts";
    if (["bas", "bottoms", "bottom"].includes(categorieNormalisee)) return "Bas";
    return categorie;
}

// Indique si un produit correspond au texte recherché.
function produitCorrespondAuTerme(produit, terme) {
    const texteProduit = normaliserTexteRecherche([
        produit.nom,
        produit.description || "",
        produit.categorie,
        categoriePourSection(produit.categorie),
        ...produit.couleurs
    ].join(" "));

    return texteProduit.includes(terme);
}

/* ============================================================
 * 4. INITIALISATION DES PAGES
 * ============================================================ */

document.addEventListener("DOMContentLoaded", async () => {
    // Affiche aussi le nombre d'articles dans les en-têtes du catalogue.
    const badgePanier = document.querySelector("#badgePanier");
    if (badgePanier) {
        const panier = JSON.parse(localStorage.getItem("panier")) || [];
        let nombreArticles = 0;
        for (let i = 0; i < panier.length; i++) {
            nombreArticles += Number(panier[i].quantite) || 0;
        }
        badgePanier.textContent = nombreArticles;
    }

    // Nom du fichier de la page courante (ex. « tops.html »).
    const fichier = location.pathname.split("/").pop().toLowerCase();
    const categoriesParPage = {
        "tops.html": "Hauts",
        "bottoms.html": "Bas",
        "sets.html": "Ensembles"
    };

    /* ---------- 4.1 Page d'accueil ---------- */
    // Affiche jusqu'à trois vrais produits de chaque catégorie.
    if (fichier === "acceuil.html") {
        const sectionsAccueil = [
            ["Ensembles", document.querySelector("#nouveauxEnsembles")],
            ["Hauts", document.querySelector("#nouveauxHauts")],
            ["Bas", document.querySelector("#nouveauxBas")]
        ];
        const formulaireRecherche = document.querySelector("#formRecherche");
        const champRecherche = document.querySelector("#rechercheProduits");
        const boutonRecherche = document.querySelector("#boutonRecherche");

        try {
            const produits = await chargerProduits();

            // Affiche les nouveautés, ou les résultats de la recherche.
            const afficherAccueil = () => {
                const terme = normaliserTexteRecherche(champRecherche.value.trim());
                const resultats = terme
                    ? produits.filter((produit) => produitCorrespondAuTerme(produit, terme))
                    : null;

                sectionsAccueil.forEach(([categorie, section], index) => {
                    if (!section) return;
                    const titre = section.querySelector("h2");
                    titre.textContent = terme ? "Résultats" : [
                        "Nouveau ensembles", "Nouveaux hauts", "Nouveaux bas"
                    ][index];

                    const selection = terme
                        ? resultats.filter((produit) => categoriePourSection(produit.categorie) === categorie)
                        : produits.filter((produit) => categoriePourSection(produit.categorie) === categorie).slice(0, 3);
                    section.hidden = Boolean(terme && resultats.length > 0 && selection.length === 0);
                    afficherProduitsDansSection(
                        section,
                        selection,
                        terme ? "" : "Aucun produit n'est disponible dans cette catégorie."
                    );
                });

                // Recherche sans résultat : un seul message, dans la première section.
                if (terme && resultats.length === 0 && sectionsAccueil[0][1]) {
                    sectionsAccueil.slice(1).forEach(([, section]) => {
                        if (section) section.hidden = true;
                    });
                    afficherProduitsDansSection(
                        sectionsAccueil[0][1],
                        [],
                        "Aucun produit trouvé pour cette recherche."
                    );
                } else if (!terme) {
                    sectionsAccueil.forEach(([, section]) => {
                        if (section) section.hidden = false;
                    });
                }
            };

            // Événements de recherche.
            champRecherche.addEventListener("input", afficherAccueil);
            formulaireRecherche.addEventListener("submit", (event) => {
                event.preventDefault();
                afficherAccueil();
            });
            boutonRecherche.addEventListener("click", (event) => {
                event.preventDefault();
                afficherAccueil();
            });
            afficherAccueil();
        } catch (erreur) {
            console.error("Impossible de charger les produits de l'accueil :", erreur);
            sectionsAccueil.forEach(([, section]) => {
                if (section) {
                    afficherProduitsDansSection(
                        section,
                        [],
                        "Impossible de charger les produits. Réessayez plus tard."
                    );
                }
            });
        }
        return;
    }

    /* ---------- 4.2 Pages catégories ---------- */
    // La fiche produit utilise aussi chargerProduits(), mais n'initialise pas le catalogue.
    if (!Object.prototype.hasOwnProperty.call(categoriesParPage, fichier)) return;

    const categoriePage = categoriesParPage[fichier];
    const section = document.querySelector(".catalogue-layout section");
    if (!section) return;

    // Éléments de la page.
    const titre = section.querySelector("h2");
    const titreCategorie = titre.textContent;
    const formulaireRecherche = document.querySelector("#formRecherche");
    const champRecherche = document.querySelector("#rechercheProduits");
    const boutonRecherche = document.querySelector("#boutonRecherche");
    const filtreCategorie = document.querySelector("#filtreCategorie");
    const prixMinimum = document.querySelector("#prixMinimum");
    const prixMaximum = document.querySelector("#prixMaximum");
    const optionsTailles = document.querySelector("#optionsTaillesFiltres");
    const boutonReinitialiser = document.querySelector("#reinitialiserFiltres");

    const afficherMessage = (message) => {
        afficherProduitsDansSection(section, [], message);
    };

    // Chargement des produits.
    let produits;
    try {
        produits = await chargerProduits();
    } catch (erreur) {
        console.error("Impossible de charger le catalogue :", erreur);
        afficherMessage("Impossible de charger les produits. Réessayez plus tard.");
        return;
    }

    if (produits.length === 0) {
        afficherMessage("Aucun produit n'est disponible pour le moment.");
        return;
    }

    // --- Cases à cocher des tailles (venues des données reçues de PHP) ---
    const ordreTailles = ["XS", "S", "M", "L", "XL", "XXL"];
    const taillesDisponibles = [...new Set(produits.flatMap((produit) => produit.tailles))];
    const taillesTriees = [
        ...ordreTailles.filter((taille) => taillesDisponibles.includes(taille)),
        ...taillesDisponibles.filter((taille) => !ordreTailles.includes(taille))
    ];

    optionsTailles.replaceChildren();
    taillesTriees.forEach((taille) => {
        const etiquette = document.createElement("label");
        const choix = document.createElement("input");
        choix.type = "checkbox";
        choix.name = "tailleFiltre";   
        choix.value = taille;
        etiquette.append(choix, ` ${taille}`);
        optionsTailles.appendChild(etiquette);
    });

    // Affiche une liste de produits (titre « Résultats » si une recherche/un filtre est actif).
    const afficherProduits = (liste, rechercheActive = false) => {
        titre.textContent = rechercheActive ? "Résultats" : titreCategorie;
        afficherProduitsDansSection(section, liste, "Aucun produit trouvé.");
    };

    // --- Application des filtres ---
    // Distingue le choix explicite « Toutes les catégories » du filtre initial de la page.
    let categorieModifiee = false;

    const appliquerFiltres = () => {
        const terme = normaliserTexteRecherche(champRecherche.value.trim());
        const categorieChoisie = filtreCategorie.value;
        const minimum = prixMinimum.value === "" ? null : Number(prixMinimum.value);
        const maximum = prixMaximum.value === "" ? null : Number(prixMaximum.value);
        const taillesChoisies = [...optionsTailles.querySelectorAll('input[name="tailleFiltre"]:checked')]
            .map((choix) => choix.value);
        const filtresActifs = Boolean(
            terme || categorieChoisie || minimum !== null || maximum !== null || taillesChoisies.length
        );

        let resultats = produits;

        // Au premier affichage et après réinitialisation, chaque page garde sa catégorie.
        // Quand aucun filtre n'est actif, on revient à la catégorie de cette page.
        if (!filtresActifs && !categorieModifiee) {
            resultats = resultats.filter((produit) => categoriePourSection(produit.categorie) === categoriePage);
        } else if (categorieChoisie) {
            // Accepte les noms normalisés (Tops/Hauts, Sets/Ensembles) du catalogue.
            resultats = resultats.filter((produit) => categoriePourSection(produit.categorie) === categorieChoisie);
        }

        // Recherche par texte.
        if (terme) {
            resultats = resultats.filter((produit) => produitCorrespondAuTerme(produit, terme));
        }

        // Filtres de prix et de taille.
        if (minimum !== null) resultats = resultats.filter((produit) => produit.prix >= minimum);
        if (maximum !== null) resultats = resultats.filter((produit) => produit.prix <= maximum);
        if (taillesChoisies.length) {
            resultats = resultats.filter((produit) =>
                taillesChoisies.some((taille) => produit.tailles.includes(taille))
            );
        }

        afficherProduits(resultats, filtresActifs);
    };

    // Affichage initial : seulement les produits de la catégorie de la page.
    afficherProduits(produits.filter((produit) => categoriePourSection(produit.categorie) === categoriePage));

    // --- Événements : recherche ---
    champRecherche.addEventListener("input", () => {
        appliquerFiltres();
    });
    formulaireRecherche.addEventListener("submit", (event) => {
        event.preventDefault();
        appliquerFiltres();
    });
    boutonRecherche.addEventListener("click", (event) => {
        event.preventDefault();
        appliquerFiltres();
    });

    // --- Événements : filtres ---
    [filtreCategorie, prixMinimum, prixMaximum, optionsTailles].forEach((element) => {
        element.addEventListener("input", () => {
            if (element === filtreCategorie) categorieModifiee = true;
            appliquerFiltres();
        });
        element.addEventListener("change", () => {
            if (element === filtreCategorie) categorieModifiee = true;
            appliquerFiltres();
        });
    });

    // --- Événement : réinitialisation des filtres ---
    boutonReinitialiser.addEventListener("click", () => {
        champRecherche.value = "";
        filtreCategorie.value = "";
        categorieModifiee = false;
        prixMinimum.value = "";
        prixMaximum.value = "";
        optionsTailles.querySelectorAll("input").forEach((choix) => { choix.checked = false; });
        afficherProduits(produits.filter((produit) => categoriePourSection(produit.categorie) === categoriePage));
    });
});

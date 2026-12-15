/**
 * ============================================================
 * Fichier : catalogue.js
 * Rôle    : affiche les produits sur l'accueil et sur les pages
 *           Sets / Tops / Bottoms (cartes, recherche, filtres).
 * Données : produits.php (JSON)
 * Pages   : Acceuil.php, sets.html, tops.html, bottoms.html,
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
    const produitsNormalises = [];
    for (let i = 0; i < produits.length; i++) {
        const produit = produits[i];
        produit.id = Number(produit.id);
        produit.prix = Number(produit.prix);
        produit.stock = Number(produit.stock);

        if (!Array.isArray(produit.couleurs)) {
            produit.couleurs = [];
        }
        if (!Array.isArray(produit.tailles)) {
            produit.tailles = [];
        }

        // Vérifie les champs utilisés par les cartes et les filtres.
        if (!Number.isInteger(produit.id)
            || !Number.isFinite(produit.prix)
            || !Number.isFinite(produit.stock)
            || typeof produit.nom !== 'string'
            || typeof produit.categorie !== 'string'
            || typeof produit.image !== 'string') {
            throw new Error('Les données reçues ne correspondent pas aux produits attendus.');
        }

        produitsNormalises.push(produit);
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

    article.appendChild(image);
    article.appendChild(nom);
    article.appendChild(prix);
    article.appendChild(categorie);
    article.appendChild(description);
    article.appendChild(disponibilite);
    article.appendChild(lien);
    return article;
}

// Réutilise les cartes du catalogue pour remplir une section donnée.
function afficherProduitsDansSection(section, produits, messageVide) {
    // Efface les anciennes cartes et les anciens messages.
    const anciensElements = section.querySelectorAll('article, .messageCatalogue');
    for (let i = 0; i < anciensElements.length; i++) {
        anciensElements[i].remove();
    }

    // Aucun produit : affiche le message (s'il y en a un).
    if (produits.length === 0) {
        if (!messageVide) return;
        const paragraphe = document.createElement("p");
        paragraphe.className = "messageCatalogue";
        paragraphe.textContent = messageVide;
        section.appendChild(paragraphe);
        return;
    }

    for (let i = 0; i < produits.length; i++) {
        section.appendChild(creerCarteProduit(produits[i]));
    }
}

/* ============================================================
 * 3. RECHERCHE ET CATÉGORIES
 * ============================================================ */

// Met le texte en minuscules, sans accents ni espaces en trop.
function normaliserTexteRecherche(texte) {
    let texteNormalise = texte.toLocaleLowerCase('fr');
    texteNormalise = texteNormalise.normalize('NFD');
    texteNormalise = texteNormalise.replace(/[\u0300-\u036f]/g, '');
    texteNormalise = texteNormalise.replace(/\s+/g, ' ').trim();
    return texteNormalise;
}

// Associe le nom de catégorie de la base à celui des sections (Ensembles / Hauts / Bas).
function categoriePourSection(categorie) {
    const categorieNormalisee = normaliserTexteRecherche(categorie || "");
    if (categorieNormalisee === 'ensembles' || categorieNormalisee === 'ensemble'
        || categorieNormalisee === 'sets' || categorieNormalisee === 'set') {
        return 'Ensembles';
    }
    if (categorieNormalisee === 'hauts' || categorieNormalisee === 'haut'
        || categorieNormalisee === 'tops' || categorieNormalisee === 'top') {
        return 'Hauts';
    }
    if (categorieNormalisee === 'bas' || categorieNormalisee === 'bottoms'
        || categorieNormalisee === 'bottom') {
        return 'Bas';
    }
    return categorie;
}

// Indique si un produit correspond au texte recherché.
function produitCorrespondAuTerme(produit, terme) {
    let texteProduit = produit.nom + ' ';
    texteProduit += (produit.description || '') + ' ';
    texteProduit += produit.categorie + ' ';
    texteProduit += categoriePourSection(produit.categorie) + ' ';

    for (let i = 0; i < produit.couleurs.length; i++) {
        texteProduit += produit.couleurs[i] + ' ';
    }

    return normaliserTexteRecherche(texteProduit).includes(terme);
}

/* ============================================================
 * 4. INITIALISATION DES PAGES
 * ============================================================ */

document.addEventListener('DOMContentLoaded', async function () {
    // Affiche aussi le nombre d'articles dans les en-têtes du catalogue.
    const badgePanier = document.querySelector("#badgePanier");
    if (badgePanier) {
        const panier = JSON.parse(localStorage.getItem('panier')) || [];
        let nombreArticles = 0;
        for (let i = 0; i < panier.length; i++) {
            nombreArticles += Number(panier[i].quantite) || 0;
        }
        badgePanier.textContent = nombreArticles;
    }

    // Nom du fichier de la page courante (ex. « tops.html »).
    const fichier = location.pathname.split("/").pop().toLowerCase();
    let categoriePage = '';
    if (fichier === 'tops.html') {
        categoriePage = 'Hauts';
    } else if (fichier === 'bottoms.html') {
        categoriePage = 'Bas';
    } else if (fichier === 'sets.html') {
        categoriePage = 'Ensembles';
    }

    /* ---------- 4.1 Page d'accueil ---------- */
    // Affiche jusqu'à trois vrais produits de chaque catégorie.
    if (fichier === "acceuil.php") {
        const nomsCategories = ['Ensembles', 'Hauts', 'Bas'];
        const titresSections = ['Nouveau ensembles', 'Nouveaux hauts', 'Nouveaux bas'];
        const sectionsAccueil = [
            document.querySelector('#nouveauxEnsembles'),
            document.querySelector('#nouveauxHauts'),
            document.querySelector('#nouveauxBas')
        ];
        const formulaireRecherche = document.querySelector("#formRecherche");
        const champRecherche = document.querySelector("#rechercheProduits");
        const boutonRecherche = document.querySelector("#boutonRecherche");

        try {
            const produits = await chargerProduits();

            // Affiche les nouveautés, ou les résultats de la recherche.
            function afficherAccueil() {
                const terme = normaliserTexteRecherche(champRecherche.value);
                const resultatsTexte = [];

                if (terme !== '') {
                    for (let i = 0; i < produits.length; i++) {
                        if (produitCorrespondAuTerme(produits[i], terme)) {
                            resultatsTexte.push(produits[i]);
                        }
                    }
                }

                for (let index = 0; index < sectionsAccueil.length; index++) {
                    const section = sectionsAccueil[index];
                    if (!section) {
                        continue;
                    }

                    const categorie = nomsCategories[index];
                    const selection = [];
                    const listeAParcourir = terme === '' ? produits : resultatsTexte;

                    // L'accueil montre trois produits par catégorie sans recherche.
                    for (let i = 0; i < listeAParcourir.length; i++) {
                        const produit = listeAParcourir[i];
                        if (categoriePourSection(produit.categorie) === categorie
                            && (terme !== '' || selection.length < 3)) {
                            selection.push(produit);
                        }
                    }

                    section.querySelector('h2').textContent = terme !== ''
                        ? 'Résultats'
                        : titresSections[index];
                    section.hidden = terme !== ''
                        && resultatsTexte.length > 0
                        && selection.length === 0;
                    afficherProduitsDansSection(
                        section,
                        selection,
                        terme !== '' ? '' : "Aucun produit n'est disponible dans cette catégorie."
                    );
                }

                // Recherche sans résultat : un seul message, dans la première section.
                if (terme !== '' && resultatsTexte.length === 0 && sectionsAccueil[0]) {
                    for (let i = 1; i < sectionsAccueil.length; i++) {
                        if (sectionsAccueil[i]) {
                            sectionsAccueil[i].hidden = true;
                        }
                    }
                    afficherProduitsDansSection(
                        sectionsAccueil[0],
                        [],
                        'Aucun produit trouvé pour cette recherche.'
                    );
                } else if (terme === '') {
                    for (let i = 0; i < sectionsAccueil.length; i++) {
                        if (sectionsAccueil[i]) {
                            sectionsAccueil[i].hidden = false;
                        }
                    }
                }
            }

            // Événements de recherche.
            champRecherche.addEventListener('input', afficherAccueil);
            formulaireRecherche.addEventListener('submit', function (evenement) {
                evenement.preventDefault();
                afficherAccueil();
            });
            boutonRecherche.addEventListener('click', function (evenement) {
                evenement.preventDefault();
                afficherAccueil();
            });
            afficherAccueil();
        } catch (erreur) {
            console.error("Impossible de charger les produits de l'accueil :", erreur);
            for (let i = 0; i < sectionsAccueil.length; i++) {
                if (sectionsAccueil[i]) {
                    afficherProduitsDansSection(
                        sectionsAccueil[i],
                        [],
                        'Impossible de charger les produits. Réessayez plus tard.'
                    );
                }
            }
        }
        return;
    }

    /* ---------- 4.2 Pages catégories ---------- */
    // La fiche produit utilise aussi chargerProduits(), mais n'initialise pas le catalogue.
    if (categoriePage === '') return;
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

    function afficherMessage(message) {
        afficherProduitsDansSection(section, [], message);
    }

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
    const ordreTailles = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
    const taillesDisponibles = [];
    const taillesTriees = [];

    for (let i = 0; i < produits.length; i++) {
        for (let j = 0; j < produits[i].tailles.length; j++) {
            const taille = produits[i].tailles[j];
            if (!taillesDisponibles.includes(taille)) {
                taillesDisponibles.push(taille);
            }
        }
    }

    for (let i = 0; i < ordreTailles.length; i++) {
        if (taillesDisponibles.includes(ordreTailles[i])) {
            taillesTriees.push(ordreTailles[i]);
        }
    }
    for (let i = 0; i < taillesDisponibles.length; i++) {
        if (!ordreTailles.includes(taillesDisponibles[i])) {
            taillesTriees.push(taillesDisponibles[i]);
        }
    }

    optionsTailles.replaceChildren();
    for (let i = 0; i < taillesTriees.length; i++) {
        const taille = taillesTriees[i];
        const etiquette = document.createElement("label");
        const choix = document.createElement("input");
        choix.type = "checkbox";
        choix.name = "tailleFiltre";   
        choix.value = taille;
        etiquette.appendChild(choix);
        etiquette.appendChild(document.createTextNode(` ${taille}`));
        optionsTailles.appendChild(etiquette);
    }

    // Affiche une liste de produits (titre « Résultats » si une recherche/un filtre est actif).
    function afficherProduits(liste, rechercheActive) {
        titre.textContent = rechercheActive ? "Résultats" : titreCategorie;
        afficherProduitsDansSection(section, liste, "Aucun produit trouvé.");
    }

    // --- Application des filtres ---
    // Distingue le choix explicite « Toutes les catégories » du filtre initial de la page.
    let categorieModifiee = false;

    function appliquerFiltres() {
        const terme = normaliserTexteRecherche(champRecherche.value);
        const categorieChoisie = filtreCategorie.value;
        const minimum = prixMinimum.value === '' ? null : Number(prixMinimum.value);
        const maximum = prixMaximum.value === '' ? null : Number(prixMaximum.value);
        const casesTaille = optionsTailles.querySelectorAll('input[name="tailleFiltre"]:checked');
        const taillesChoisies = [];
        for (let i = 0; i < casesTaille.length; i++) {
            taillesChoisies.push(casesTaille[i].value);
        }

        const filtresActifs = terme !== '' || categorieChoisie !== ''
            || minimum !== null || maximum !== null || taillesChoisies.length > 0;
        const resultats = [];

        // Vérifie chaque produit et garde seulement ceux qui passent les filtres.
        for (let i = 0; i < produits.length; i++) {
            const produit = produits[i];
            const categorie = categoriePourSection(produit.categorie);

            if (!filtresActifs && !categorieModifiee && categorie !== categoriePage) {
                continue;
            }
            if (categorieChoisie !== '' && categorie !== categorieChoisie) {
                continue;
            }
            if (terme !== '' && !produitCorrespondAuTerme(produit, terme)) {
                continue;
            }
            if (minimum !== null && produit.prix < minimum) {
                continue;
            }
            if (maximum !== null && produit.prix > maximum) {
                continue;
            }

            let tailleCorrespond = taillesChoisies.length === 0;
            for (let j = 0; j < taillesChoisies.length; j++) {
                if (produit.tailles.includes(taillesChoisies[j])) {
                    tailleCorrespond = true;
                }
            }
            if (!tailleCorrespond) {
                continue;
            }

            resultats.push(produit);
        }
        afficherProduits(resultats, filtresActifs);
    }

    // Affichage initial : seulement les produits de la catégorie de la page.
    const produitsDeLaCategorie = [];
    for (let i = 0; i < produits.length; i++) {
        if (categoriePourSection(produits[i].categorie) === categoriePage) {
            produitsDeLaCategorie.push(produits[i]);
        }
    }
    afficherProduits(produitsDeLaCategorie, false);

    // --- Événements : recherche ---
    champRecherche.addEventListener('input', function () {
        appliquerFiltres();
    });
    formulaireRecherche.addEventListener('submit', function (evenement) {
        evenement.preventDefault();
        appliquerFiltres();
    });
    boutonRecherche.addEventListener('click', function (evenement) {
        evenement.preventDefault();
        appliquerFiltres();
    });

    // --- Événements : filtres ---
    filtreCategorie.addEventListener('change', function () {
        categorieModifiee = true;
        appliquerFiltres();
    });
    optionsTailles.addEventListener('change', appliquerFiltres);
    prixMinimum.addEventListener('input', appliquerFiltres);
    prixMaximum.addEventListener('input', appliquerFiltres);

    // --- Événement : réinitialisation des filtres ---
    boutonReinitialiser.addEventListener('click', function () {
        champRecherche.value = '';
        filtreCategorie.value = '';
        categorieModifiee = false;
        prixMinimum.value = '';
        prixMaximum.value = '';
        const casesTaille = optionsTailles.querySelectorAll('input');
        for (let i = 0; i < casesTaille.length; i++) {
            casesTaille[i].checked = false;
        }
        appliquerFiltres();
    });
});

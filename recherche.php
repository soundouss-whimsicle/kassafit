<?php
require_once __DIR__ . '/config.php';

// Lit le mot recherché dans l'URL.
$mot = isset($_GET['mot']) && is_string($_GET['mot']) ? trim($_GET['mot']) : '';

// Prépare la recherche sur le nom du produit.
$sql = 'SELECT p.id_produit, p.nom_produit, p.description, p.prix, p.image,
               c.nom_categorie, COALESCE(SUM(tp.quantite_stock), 0) AS stock
        FROM produit AS p
        INNER JOIN categorie AS c ON p.id_categorie = c.id_categorie
        LEFT JOIN taille_produit AS tp ON tp.id_produit = p.id_produit';

if ($mot !== '') {
    $sql .= ' WHERE p.nom_produit LIKE ?';
}
$sql .= ' GROUP BY p.id_produit, p.nom_produit, p.description, p.prix,
                   p.image, c.nom_categorie
          ORDER BY p.id_produit';

$requete = $bdd->prepare($sql);
if ($mot !== '') {
    $requete->execute(['%' . $mot . '%']);
} else {
    $requete->execute();
}
$produits = $requete->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Recherche - KASSAFIT</title>
        <link rel="stylesheet" href="style2.css">
    </head>
    <body>
        <div>Livraison gratuite dès 500 DH d'achat !</div>

        <header>
            <a href="Acceuil.php"><img src="images/logoo.png" alt="logo KASSAH" width="100" height="auto"></a>
            <form id="formRecherche" method="get" action="recherche.php">
                <input type="search" id="rechercheProduits" name="mot" placeholder="Rechercher"
                    value="<?= htmlspecialchars($mot, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" id="boutonRecherche" aria-label="Rechercher">
                    <img src="images/avatar-recherche.png" alt="" width="24" height="24">
                </button>
            </form>
            <div class="actionsAccueil">
                <a href="Authentification.html"><img src="images/avatar-utilisateur.png" alt="avatar de l'utilisateur" width="24" height="24" class="avatar"></a>
                <a href="panier.html"><img src="images/avatar-panier.png" alt="avatar du panier" width="24" height="24" class="avatar"><span id="badgePanier" class="badge-panier">0</span></a>
            </div>
        </header>

        <nav>
            <p>Menu</p>
            <ul>
                <li><a href="Acceuil.php">Accueil</a></li>
                <li>Catégories</li>
                <li><a href="sets.html">Sets</a></li>
                <li><a href="tops.html">Tops</a></li>
                <li><a href="bottoms.html">Bottoms</a></li>
            </ul>
        </nav>

        <main class="catalogue-layout">
            <section>
                <h2>Résultats pour « <?= htmlspecialchars($mot, ENT_QUOTES, 'UTF-8') ?> »</h2>
                <?php if (count($produits) === 0) { ?>
                    <p class="messageCatalogue">Aucun produit trouvé</p>
                <?php } else { ?>
                    <?php foreach ($produits as $produit) { ?>
                        <?php
                        $image = !empty($produit['image'])
                            ? $produit['image']
                            : 'images/image-presentation.png';
                        ?>
                        <article>
                            <img src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($produit['nom_produit'], ENT_QUOTES, 'UTF-8') ?>">
                            <h3><?= htmlspecialchars($produit['nom_produit'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p>Prix : <?= htmlspecialchars((string) $produit['prix'], ENT_QUOTES, 'UTF-8') ?> DH</p>
                            <p>Catégorie : <?= htmlspecialchars($produit['nom_categorie'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p><?= htmlspecialchars($produit['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                            <p>Disponibilité : <?= (int) $produit['stock'] > 0 ? 'en stock' : 'épuisé' ?></p>
                            <a href="fiche-produit.html?id=<?= (int) $produit['id_produit'] ?>">Voir le produit</a>
                        </article>
                    <?php } ?>
                <?php } ?>
            </section>
        </main>

        <footer>
            <a href="Acceuil.php">Aide</a>
            <p>Trouvez nous sur:</p>
            <img src="images/instagram.png" alt="avatar d'Instagram" width="24" height="24">
            <img src="images/facebook.png" alt="avatar de Facebook" width="24" height="24">
            <img src="images/tiktok.png" alt="avatar de TikTok" width="24" height="24">
            <p>&copy; 2024 KASSAFIT. Tous droits réservés.</p>
        </footer>
        <script src="catalogue.js" defer></script>
    </body>
</html>

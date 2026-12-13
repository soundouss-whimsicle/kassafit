<?php
/**
 * ============================================================
 * Fichier : produits.php
 * Rôle    : API JSON des produits (catalogue complet, ou un seul
 *           produit avec ?id=...), avec couleurs, tailles et stocks.
 * Utilise : config.php
 * Appelé  : par catalogue.js (fetch) et fiche-produit.js.
 * ============================================================
 */

// Indique au navigateur que la réponse est du JSON encodé en UTF-8.
header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/config.php';

    // --- Requête principale ---------------------------------
    // Regroupe les couleurs et les stocks avant de les joindre pour éviter les doublons.
    $sql = 'SELECT
                p.id_produit AS id,
                p.nom_produit AS nom,
                p.description,
                p.prix,
                p.image,
                p.promotion,
                c.nom_categorie AS categorie,
                COALESCE(couleurs.liste, "") AS couleurs,
                COALESCE(tailles.liste, "") AS tailles,
                COALESCE(tailles.stock_total, 0) AS stock,
                COALESCE(tailles.stocks, "") AS stocks_tailles
            FROM produit AS p
            INNER JOIN categorie AS c ON p.id_categorie = c.id_categorie
            LEFT JOIN (
                SELECT cp.id_produit,
                       GROUP_CONCAT(DISTINCT co.nom_couleur ORDER BY co.nom_couleur SEPARATOR "||") AS liste
                FROM couleur_produit AS cp
                INNER JOIN couleur AS co ON cp.id_couleur = co.id_couleur
                GROUP BY cp.id_produit
            ) AS couleurs ON couleurs.id_produit = p.id_produit
            LEFT JOIN (
                SELECT par_taille.id_produit,
                       SUM(par_taille.stock_taille) AS stock_total,
                       GROUP_CONCAT(par_taille.taille ORDER BY par_taille.taille SEPARATOR "||") AS liste,
                       GROUP_CONCAT(CONCAT(par_taille.taille, ":", par_taille.stock_taille)
                                    ORDER BY par_taille.taille SEPARATOR "||") AS stocks
                FROM (
                    SELECT id_produit, taille, SUM(quantite_stock) AS stock_taille
                    FROM taille_produit
                    GROUP BY id_produit, taille
                ) AS par_taille
                GROUP BY par_taille.id_produit
            ) AS tailles ON tailles.id_produit = p.id_produit';

    // --- Un seul produit ou tout le catalogue ---------------
    // La fiche produit demande un seul identifiant ; sinon, le catalogue reçoit toute la liste.
    if (isset($_GET['id'])) {
        $idProduit = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if ($idProduit === false || $idProduit === null || $idProduit < 1) {
            http_response_code(400);
            echo json_encode(['erreur' => 'Identifiant de produit invalide.']);
            exit;
        }
        $sql .= ' WHERE p.id_produit = :id';
    }
    $sql .= ' ORDER BY p.id_produit';

    if (isset($idProduit)) {
        // Requête préparée (cours) : l'identifiant vient de l'URL.
        $requete = $bdd->prepare($sql);
        $requete->execute(['id' => $idProduit]);
    } else {
        // Requête sans variable (cours) : récupère tout le catalogue.
        $requete = $bdd->query($sql);
    }
    $lignes = $requete->fetchAll(PDO::FETCH_ASSOC);
    // closeCursor() (cours) : libère le résultat principal avant la requête des stocks.
    $requete->closeCursor();

    // --- Stocks par couleur et par taille -------------------
    // Requête sans variable (cours) : récupère le stock de chaque combinaison couleur/taille.
    $reqStocksParCouleur = $bdd->query(
        'SELECT cp.id_produit, co.nom_couleur, cp.image, tp.taille,
                SUM(tp.quantite_stock) AS stock
         FROM couleur_produit AS cp
         INNER JOIN couleur AS co ON cp.id_couleur = co.id_couleur
         LEFT JOIN taille_produit AS tp ON tp.id_couleur_produit = cp.id
         GROUP BY cp.id_produit, co.id_couleur, co.nom_couleur, cp.image, tp.taille
         ORDER BY cp.id_produit, co.nom_couleur, tp.taille'
    );
    $stocksParProduit = [];
    $imagesParProduit = [];
    while ($stockLigne = $reqStocksParCouleur->fetch(PDO::FETCH_ASSOC)) {
        $idProduitLigne = $stockLigne['id_produit'];
        $nomCouleur = $stockLigne['nom_couleur'];
        $imagesParProduit[$idProduitLigne][$nomCouleur] = $stockLigne['image'] ?? '';

        if ($stockLigne['taille'] !== null) {
            $stocksParProduit[$idProduitLigne][$nomCouleur][$stockLigne['taille']]
                = (int) $stockLigne['stock'];
        }
    }
    $reqStocksParCouleur->closeCursor();

    // --- Mise en forme du JSON ------------------------------
    // Garde tailles comme une liste de noms pour rester compatible avec catalogue.js.
    $produits = array_map(function (array $ligne) use ($stocksParProduit, $imagesParProduit): array {
        $taillesAvecStock = [];
        foreach (array_filter(explode('||', $ligne['stocks_tailles'])) as $stockTaille) {
            [$taille, $quantite] = explode(':', $stockTaille, 2);
            $taillesAvecStock[] = ['taille' => $taille, 'stock' => (int) $quantite];
        }

        return [
            'id'               => (int) $ligne['id'],
            'nom'              => $ligne['nom'],
            'description'      => $ligne['description'] ?? '',
            'prix'             => (float) $ligne['prix'],
            'image'            => $ligne['image'] ?? '',
            'promotion'        => $ligne['promotion'],
            'categorie'        => $ligne['categorie'],
            'couleurs'         => array_values(array_filter(explode('||', $ligne['couleurs']))),
            'tailles'          => array_values(array_filter(explode('||', $ligne['tailles']))),
            'taillesAvecStock' => $taillesAvecStock,
            'stocksParCouleur' => $stocksParProduit[$ligne['id']] ?? [],
            'imagesParCouleur' => $imagesParProduit[$ligne['id']] ?? [],
            'stock'            => (int) $ligne['stock'],
        ];
    }, $lignes);

    // --- Envoi de la réponse --------------------------------
    if (isset($idProduit)) {
        if (count($produits) === 0) {
            http_response_code(404);
            echo json_encode(['erreur' => 'Produit introuvable.']);
            exit;
        }
        echo json_encode($produits[0], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        echo json_encode($produits, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (Throwable $e) {
    // Erreur générique (cours) : le détail reste dans le journal PHP uniquement.
    error_log('Erreur dans produits.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'erreur' => 'Impossible de récupérer les produits.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

<?php
/**
 * ============================================================
 * Fichier : ajouter_produit.php
 * Rôle    : formulaire + traitement d'ajout d'un produit
 *           (produit, couleurs, et un stock par taille et couleur).
 * Utilise : verif_admin.php, config.php, categories_admin.php,
 *           header_admin.php, footer_admin.php
 * ============================================================
 */

// --- Sécurité et configuration --------------------------------
// require : contrôle l'accès avant le HTML de la page.
require __DIR__ . '/verif_admin.php';
require_once __DIR__ . '/config.php';

// --- Valeurs par défaut du formulaire -------------------------
$tailles          = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
$erreur           = '';
$nom              = '';
$description      = '';
$prix             = '';
$image            = '';
$stockInitial     = $_POST['stock'] ?? '30';
$categorieChoisie = $_POST['id_categorie'] ?? '';
$couleursChoisies = $_POST['couleurs'] ?? [];

// --- Traitement du formulaire (POST) --------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Récupération des champs.
    $nom              = trim($_POST['nom'] ?? '');
    $description      = trim($_POST['description'] ?? '');
    $prix             = trim($_POST['prix'] ?? '');
    $image            = trim($_POST['image'] ?? '');
    $categorieChoisie = $_POST['id_categorie'] ?? '';
    $stockInitial     = $_POST['stock'] ?? '';
    $couleursChoisies = $_POST['couleurs'] ?? [];
    if (!is_array($couleursChoisies)) {
        $couleursChoisies = [];
    }

    // --- Validation PHP (cours) : vérifie les valeurs avant de les enregistrer ---
    if ($nom === '') {
        $erreur = 'Le nom du produit est obligatoire.';
    } elseif (!is_numeric($prix) || (float) $prix <= 0) {
        $erreur = 'Le prix doit être un nombre supérieur à 0.';
    } elseif (filter_var($stockInitial, FILTER_VALIDATE_INT) === false || (int) $stockInitial < 0) {
        $erreur = 'Le stock doit être un nombre entier supérieur ou égal à 0.';
    } elseif (filter_var($categorieChoisie, FILTER_VALIDATE_INT) === false || (int) $categorieChoisie < 1) {
        $erreur = 'Choisissez une catégorie valide.';
    } elseif (count($couleursChoisies) === 0) {
        $erreur = 'Choisissez au moins une couleur.';
    }

    // --- Enregistrement en base -----------------------------
    if ($erreur === '') {
        try {
            // Requête préparée (cours) : vérifie la catégorie envoyée par le formulaire.
            $reqCategorie = $bdd->prepare('SELECT id_categorie FROM categorie WHERE id_categorie = ?');
            $reqCategorie->execute([(int) $categorieChoisie]);
            $categorieExiste = $reqCategorie->fetch(PDO::FETCH_ASSOC);
            $reqCategorie->closeCursor();

            // Vérifie que chaque couleur choisie existe.
            $idsCouleurs = [];
            $reqCouleur = $bdd->prepare('SELECT id_couleur FROM couleur WHERE id_couleur = ?');
            foreach (array_unique($couleursChoisies) as $idCouleur) {
                $idCouleurValide = filter_var($idCouleur, FILTER_VALIDATE_INT);
                if ($idCouleurValide === false || $idCouleurValide < 1) {
                    continue;
                }
                $reqCouleur->execute([$idCouleurValide]);
                if ($reqCouleur->fetch(PDO::FETCH_ASSOC)) {
                    $idsCouleurs[] = (int) $idCouleur;
                }
                $reqCouleur->closeCursor();
            }

            if (!$categorieExiste || count($idsCouleurs) !== count(array_unique($couleursChoisies))) {
                $erreur = 'La catégorie ou une couleur choisie est invalide.';
            } else {
                // Transaction (cours) : annule tout si l'ajout d'une variante échoue.
                $bdd->beginTransaction();

                // Requête préparée (cours) : enregistre d'abord le produit.
                $reqProduit = $bdd->prepare(
                    'INSERT INTO produit (nom_produit, description, prix, image, id_categorie)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $reqProduit->execute([$nom, $description, (float) $prix, $image, (int) $categorieChoisie]);
                $idProduit = (int) $bdd->lastInsertId();

                // Requêtes préparées (cours) : crée chaque couleur, puis ses six stocks.
                $reqCouleurProduit = $bdd->prepare(
                    'INSERT INTO couleur_produit (id_produit, id_couleur) VALUES (?, ?)'
                );
                $reqTaille = $bdd->prepare(
                    'INSERT INTO taille_produit (id_produit, taille, quantite_stock, id_couleur, id_couleur_produit)
                     VALUES (?, ?, ?, ?, ?)'
                );
                foreach ($idsCouleurs as $idCouleur) {
                    $reqCouleurProduit->execute([$idProduit, $idCouleur]);
                    $idCouleurProduit = (int) $bdd->lastInsertId();
                    foreach ($tailles as $taille) {
                        $reqTaille->execute([$idProduit, $taille, (int) $stockInitial, $idCouleur, $idCouleurProduit]);
                    }
                }

                $bdd->commit();
                header('Location: admin.php');
                exit;
            }
        } catch (PDOException $e) {
            // Transaction (cours) : évite de garder un produit partiellement ajouté.
            if ($bdd->inTransaction()) {
                $bdd->rollBack();
            }
            // Erreur générique : le détail SQL reste dans le journal du serveur.
            error_log('Erreur ajout produit : ' . $e->getMessage());
            $erreur = 'Impossible d’ajouter le produit. Vérifiez les données et réessayez.';
        }
    }
}

// --- Données pour l'affichage du formulaire -------------------
// include : réutilise le chargement des catégories de l'autre formulaire admin.
require __DIR__ . '/categories_admin.php';

$reqCouleurs = $bdd->query('SELECT id_couleur, nom_couleur FROM couleur ORDER BY nom_couleur');
$couleurs = [];
while ($ligne = $reqCouleurs->fetch(PDO::FETCH_ASSOC)) {
    $couleurs[] = $ligne;
}
$reqCouleurs->closeCursor();

// --- En-tête de page ------------------------------------------
$titrePageAdmin = 'Ajouter un produit';
include __DIR__ . '/header_admin.php';
?>
<?php if ($erreur !== '') { ?>
    <p class="messageErreur"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
<?php } ?>

<!-- Formulaire d'ajout -->
<form class="formAdmin" method="post" action="ajouter_produit.php">
    <label>Nom <input type="text" name="nom" value="<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>" required></label>
    <label>Description <textarea name="description"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea></label>
    <label>Prix <input type="number" name="prix" min="0.01" step="0.01" value="<?= htmlspecialchars((string) $prix, ENT_QUOTES, 'UTF-8') ?>" required></label>
    <label>Catégorie
        <select name="id_categorie" required>
            <option value="">Choisir une catégorie</option>
            <?php foreach ($categories as $categorie) { ?>
                <option value="<?= (int) $categorie['id_categorie'] ?>" <?= (string) $categorieChoisie === (string) $categorie['id_categorie'] ? 'selected' : '' ?>><?= htmlspecialchars($categorie['nom_categorie'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php } ?>
        </select>
    </label>
    <label>Image (chemin) <input type="text" name="image" value="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" placeholder="images/nom.png"></label>
    <fieldset>
        <legend>Couleurs</legend>
        <?php foreach ($couleurs as $couleur) { ?>
            <label><input type="checkbox" name="couleurs[]" value="<?= (int) $couleur['id_couleur'] ?>" <?= in_array((string) $couleur['id_couleur'], array_map('strval', $couleursChoisies), true) ? 'checked' : '' ?>> <?= htmlspecialchars($couleur['nom_couleur'], ENT_QUOTES, 'UTF-8') ?></label>
        <?php } ?>
    </fieldset>
    <label>Stock initial pour chaque taille et couleur (défaut 30)
        <input type="number" name="stock" min="0" step="1" value="<?= htmlspecialchars((string) $stockInitial, ENT_QUOTES, 'UTF-8') ?>" required>
    </label>
    <button type="submit">Ajouter</button>
</form>
<?php include __DIR__ . '/footer_admin.php';

<?php
// Vérifie l'accès administrateur et ouvre la connexion à la base de données.
require __DIR__ . '/verif_admin.php';
require_once __DIR__ . '/config.php';

// Récupère l'identifiant transmis dans l'URL.
$idProduit = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$erreur = '';
$produit = null;
$categories = [];

if ($idProduit === false || $idProduit === null || $idProduit < 1) {
    http_response_code(400);
    $erreur = 'Identifiant de produit invalide.';
} else {
    // Recherche uniquement le produit correspondant à cet identifiant.
    $requeteProduit = $bdd->prepare(
        'SELECT id_produit, nom_produit, description, prix, image, id_categorie
         FROM produit
         WHERE id_produit = ?'
    );
    $requeteProduit->execute([$idProduit]);
    $produit = $requeteProduit->fetch(PDO::FETCH_ASSOC);
    $requeteProduit->closeCursor();

    if (!$produit) {
        http_response_code(404);
        $erreur = 'Produit introuvable.';
    } else {
        // Préremplit les champs avec les valeurs actuelles du produit.
        $nom = $produit['nom_produit'];
        $description = $produit['description'] ?? '';
        $prix = (string) $produit['prix'];
        $image = $produit['image'] ?? '';
        $categorieChoisie = (string) $produit['id_categorie'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Récupère les nouvelles valeurs envoyées par le formulaire.
            $nom = trim($_POST['nom'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $prix = trim($_POST['prix'] ?? '');
            $image = trim($_POST['image'] ?? '');
            $categorieChoisie = $_POST['id_categorie'] ?? '';

            if ($nom === '') {
                $erreur = 'Le nom du produit est obligatoire.';
            } elseif (!is_numeric($prix) || (float) $prix <= 0) {
                $erreur = 'Le prix doit être un nombre supérieur à 0.';
            } elseif (filter_var($categorieChoisie, FILTER_VALIDATE_INT) === false
                || (int) $categorieChoisie < 1) {
                $erreur = 'Choisissez une catégorie valide.';
            } else {
                try {
                    // Vérifie que la catégorie choisie existe.
                    $requeteCategorie = $bdd->prepare(
                        'SELECT id_categorie FROM categorie WHERE id_categorie = ?'
                    );
                    $requeteCategorie->execute([(int) $categorieChoisie]);
                    $categorieExiste = $requeteCategorie->fetch(PDO::FETCH_ASSOC);
                    $requeteCategorie->closeCursor();

                    if (!$categorieExiste) {
                        $erreur = 'Choisissez une catégorie valide.';
                    } else {
                        // Met à jour seulement le produit, sans toucher à ses couleurs et à ses stocks.
                        $requeteUpdate = $bdd->prepare(
                            'UPDATE produit
                             SET nom_produit = ?, description = ?, prix = ?, image = ?, id_categorie = ?
                             WHERE id_produit = ?'
                        );
                        $requeteUpdate->execute([
                            $nom,
                            $description,
                            (float) $prix,
                            $image,
                            (int) $categorieChoisie,
                            $idProduit,
                        ]);
                        header('Location: admin.php?modification=ok');
                        exit;
                    }
                } catch (PDOException $e) {
                    error_log('Erreur modification produit : ' . $e->getMessage());
                    $erreur = 'Impossible de modifier le produit. Vérifiez les données et réessayez.';
                }
            }
        }

        // Charge les catégories proposées dans le formulaire.
        require __DIR__ . '/categories_admin.php';
    }
}

$titrePageAdmin = 'Modifier un produit';
include __DIR__ . '/header_admin.php';
?>
<?php if ($erreur !== '') { ?>
    <p class="messageErreur"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
<?php } ?>

<?php if ($produit) { ?>
    <form class="formAdmin" method="post" action="modifier_produit.php?id=<?= (int) $idProduit ?>">
        <label>Nom <input type="text" name="nom" value="<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>" required></label>
        <label>Description <textarea name="description"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea></label>
        <label>Prix <input type="number" name="prix" min="0.01" step="0.01" value="<?= htmlspecialchars($prix, ENT_QUOTES, 'UTF-8') ?>" required></label>
        <label>Catégorie
            <select name="id_categorie" required>
                <option value="">Choisir une catégorie</option>
                <?php foreach ($categories as $categorie) { ?>
                    <option value="<?= (int) $categorie['id_categorie'] ?>" <?= (string) $categorieChoisie === (string) $categorie['id_categorie'] ? 'selected' : '' ?>><?= htmlspecialchars($categorie['nom_categorie'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php } ?>
            </select>
        </label>
        <label>Image (chemin) <input type="text" name="image" value="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" placeholder="images/nom.png"></label>
        <button type="submit">Enregistrer les modifications</button>
    </form>
<?php } else { ?>
    <p><a href="admin.php">Retour à la liste des produits</a></p>
<?php } ?>
<?php include __DIR__ . '/footer_admin.php';

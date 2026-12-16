<?php
// Liste les produits et permet de les supprimer.
require __DIR__ . '/verif_admin.php';
require_once __DIR__ . '/config.php';

$titrePageAdmin = 'Gestion des produits';
$produits = $bdd->query(
    'SELECT p.id_produit, p.nom_produit, c.nom_categorie, p.prix,
            COALESCE(SUM(tp.quantite_stock), 0) AS stock_total
     FROM produit AS p
     INNER JOIN categorie AS c ON p.id_categorie = c.id_categorie
     LEFT JOIN taille_produit AS tp ON p.id_produit = tp.id_produit
     GROUP BY p.id_produit, p.nom_produit, c.nom_categorie, p.prix
     ORDER BY p.id_produit'
)->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/header_admin.php';
?>
<p><a class="boutonAdmin" href="ajouter_produit.php">Ajouter un produit</a></p>
<?php if (($_GET['modification'] ?? '') === 'ok') { ?>
    <p>Le produit a été modifié avec succès.</p>
<?php } ?>

<table class="tableAdmin">
    <thead>
        <tr>
            <th>ID</th>
            <th>Nom</th>
            <th>Catégorie</th>
            <th>Prix</th>
            <th>Stock total</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($produits as $produit) { ?>
            <tr>
                <td><?= (int) $produit['id_produit'] ?></td>
                <td><?= htmlspecialchars($produit['nom_produit'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($produit['nom_categorie'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) $produit['prix'], ENT_QUOTES, 'UTF-8') ?> DH</td>
                <td><?= (int) $produit['stock_total'] ?></td>
                <td>
                    <a href="modifier_produit.php?id=<?= (int) $produit['id_produit'] ?>">Modifier</a>
                    <form method="post" action="supprimer_produit.php" onsubmit="return confirm('Supprimer ce produit ?')">
                        <input type="hidden" name="id" value="<?= (int) $produit['id_produit'] ?>">
                        <button type="submit">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
        <?php if (count($produits) === 0) { ?>
            <tr><td colspan="6">Aucun produit.</td></tr>
        <?php } ?>
    </tbody>
</table>
<?php include __DIR__ . '/footer_admin.php';

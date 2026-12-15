<?php
/**
 * ============================================================
 * Fichier : categories_admin.php
 * Rôle    : charge la liste des catégories dans le tableau $categories.
 * Utilisé : par ajouter_produit.php.
 * Requiert: que $bdd soit déjà défini (config.php).
 * ============================================================
 */

// Requête sans variable (cours) : toutes les catégories, triées par nom.
$reqCategories = $bdd->query('SELECT id_categorie, nom_categorie FROM categorie ORDER BY nom_categorie');

$categories = [];
while ($ligne = $reqCategories->fetch(PDO::FETCH_ASSOC)) {
    $categories[] = $ligne;
}
$reqCategories->closeCursor();

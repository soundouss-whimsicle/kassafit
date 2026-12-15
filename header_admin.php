<?php
/**
 * ============================================================
 * Fichier : header_admin.php
 * Rôle    : début commun (HTML) des pages d'administration.
 * Utilisé : par toutes les pages admin (include).
 * Attend  : la variable $titrePageAdmin (titre de la page).
 * ============================================================
 */

// Le titre peut être défini par la page avant son inclusion.
if (!isset($titrePageAdmin)) {
    $titrePageAdmin = 'Administration KASSAFIT';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titrePageAdmin, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="style2.css">
</head>
<body>
    <header>
        <h1><?= htmlspecialchars($titrePageAdmin, ENT_QUOTES, 'UTF-8') ?></h1>
        <nav>
            <a href="admin/index.php">Tableau de bord</a>
            <a href="admin.php">Produits</a>
            <a href="ajouter_produit.php">Ajouter</a>
            <a href="admin/commandes.php">Commandes</a>
            <a href="Acceuil.php">Retour au site</a>
        </nav>
    </header>
    <main class="administration">

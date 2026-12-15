<?php
/**
 * ============================================================
 * Fichier : connexion.php
 * Rôle    : traite le formulaire de connexion (Authentification.html).
 * Utilise : config.php (session + $bdd)
 * ============================================================
 */

require_once __DIR__ . '/config.php';

// --- Traitement du formulaire (méthode POST) ------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Récupération des champs.
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Recherche de l'utilisateur par son email (requête préparée).
    $requeteUtilisateur = $bdd->prepare('SELECT * FROM utilisateurs WHERE email = ?');
    $requeteUtilisateur->execute([$email]);

    // PDO::FETCH_ASSOC : le résultat est un tableau associatif
    // (les noms des colonnes servent de clés, ex. $utilisateur['email']).
    $utilisateur = $requeteUtilisateur->fetch(PDO::FETCH_ASSOC);

    // password_verify() compare le mot de passe saisi avec le hash stocké.
    // On ne peut pas utiliser ==, car le mot de passe est haché en base.
    if ($utilisateur && password_verify($password, $utilisateur['password'])) {
        // Connexion réussie : on mémorise l'utilisateur dans la session.
        $_SESSION['user_id'] = $utilisateur['id'];
        $_SESSION['email']   = $utilisateur['email'];
        $_SESSION['role']    = $utilisateur['role'];

        // Redirection vers la page d'accueil.
        header('Location: Acceuil.php');
        exit;
    } else {
        die('Email ou mot de passe incorrect.');
    }
}

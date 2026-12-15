<?php
/**
 * ============================================================
 * Fichier : inscription.php
 * Rôle    : traite le formulaire de création de compte.
 * Utilise : config.php (session + $bdd)
 * ============================================================
 */

// config.php évite de répéter la connexion à la base et le démarrage
// de session dans chaque fichier : le code reste plus propre.
require_once __DIR__ . '/config.php';

// --- Traitement du formulaire (méthode POST) ------------------
// === compare la valeur ET le type (0 == '0' est vrai, 0 === '0' est faux).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Récupération des champs ---
    // trim() supprime les espaces au début et à la fin de la saisie.
    $prenom = trim($_POST['prenom'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $conditions = isset($_POST['conditions']);

    // --- Validations ---
    // die() affiche un message ET arrête le script (echo, lui, continue).

    // Champs obligatoires.
    if ($prenom === '' || $nom === '' || $email === '' || $password === '') {
        die('Tous les champs sont obligatoires.');
    }

    // Format de l'email (filter_var avec le filtre FILTER_VALIDATE_EMAIL).
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die('Adresse email invalide.');
    }

    // Mot de passe : 8 caractères minimum, et identique à la confirmation.
    if (strlen($password) < 8) {
        die('Le mot de passe doit contenir au moins 8 caractères.');
    }
    if ($password !== $confirm) {
        die('Les mots de passe ne correspondent pas.');
    }

    // Vérifie que la case d'acceptation a été cochée.
    if (!$conditions) {
        die("Vous devez accepter les conditions d'utilisation.");
    }

    // --- Vérification : l'email existe-t-il déjà ? ---
    // [$email] : la valeur est passée en paramètre de la requête préparée.
    $requeteEmail = $bdd->prepare('SELECT id FROM utilisateurs WHERE email = ?');
    $requeteEmail->execute([$email]);
    if ($requeteEmail->fetch()) {
        die("Ce nom d'utilisateur ou cet email est déjà utilisé.");
    }

    // --- Enregistrement avec mot de passe haché ---
    $motDePasseHache = password_hash($password, PASSWORD_DEFAULT);
    $requeteInscription = $bdd->prepare('INSERT INTO utilisateurs (prenom, nom, email, password) VALUES (?, ?, ?, ?)');
    $requeteInscription->execute([$prenom, $nom, $email, $motDePasseHache]);

    // Redirection vers la page de connexion.
    header('Location: Authentification.html');
    exit;
}

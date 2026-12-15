<?php
/**
 * ============================================================
 * Fichier : config.php
 * Rôle    : démarre la session PHP et crée la connexion PDO ($bdd).
 * Utilisé : par presque tous les fichiers PHP (require_once).
 * ============================================================
 */

// --- Session --------------------------------------------------
// Démarre la session uniquement si aucune session n'est déjà active.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// --- Paramètres de connexion ----------------------------------
$dsn = 'mysql:host=localhost;dbname=veteshop;charset=utf8mb4';
$utilisateur = 'root';
$motDePasse = '';

// --- Connexion PDO --------------------------------------------
try {
    $bdd = new PDO($dsn, $utilisateur, $motDePasse, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    die('Erreur : ' . $e->getMessage());
}

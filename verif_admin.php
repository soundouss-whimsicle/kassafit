<?php
/**
 * ============================================================
 * Fichier : verif_admin.php
 * Rôle    : « gardien » des pages admin : réservé au rôle admin.
 * Utilisé : avant les pages d'administration.
 * ============================================================
 */

// --- Session (cours) ------------------------------------------
// Récupère l'utilisateur connecté avant tout affichage.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// --- Contrôle d'accès -----------------------------------------
// Seul un utilisateur connecté avec le rôle admin peut continuer.
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    // Le tableau de bord est dans /admin/, les pages produit restent à la racine.
    $dossierPage = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (basename($dossierPage) === 'admin') {
        $dossierPage = dirname($dossierPage);
    }
    $racineProjet = rtrim($dossierPage, '/');
    header('Location: ' . $racineProjet . '/Authentification.html');
    exit;
}

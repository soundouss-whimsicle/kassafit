<?php
/**
 * ============================================================
 * Fichier : se_deconnecter.php
 * Rôle    : déconnecte l'utilisateur (détruit la session).
 * Utilise : config.php
 * ============================================================
 */

require_once __DIR__ . '/config.php';

// --- Déconnexion ----------------------------------------------
session_destroy();

// Retourne à la page d'accueil.
header('Location: Acceuil.php');
exit;

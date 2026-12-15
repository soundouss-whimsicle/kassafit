<?php
/**
 * ============================================================
 * Fichier : db.php
 * Rôle    : donne au panier et aux commandes la connexion de config.php.
 * ============================================================
 */

require_once __DIR__ . '/config.php';

// Renvoie la connexion déjà ouverte dans config.php.
function getPDO(): PDO
{
    global $bdd;
    return $bdd;
}

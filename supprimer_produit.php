<?php
/**
 * ============================================================
 * Fichier : supprimer_produit.php
 * Rôle    : supprime un produit et ses variantes (couleurs, tailles).
 * Utilise : verif_admin.php, config.php, header_admin.php, footer_admin.php
 * Reçoit  : POST « id » depuis admin.php.
 * ============================================================
 */

// --- Sécurité et configuration --------------------------------
// require : contrôle l'accès avant de traiter la suppression.
require __DIR__ . '/verif_admin.php';
require_once __DIR__ . '/config.php';

// --- Méthode autorisée : POST uniquement ----------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.php');
    exit;
}
// --- Identifiant du produit -----------------------------------
$idProduit = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
if ($idProduit === false || $idProduit < 1) {
    header('Location: admin.php');
    exit;
}

// --- Suppression en base --------------------------------------
$erreur = '';
try {
    // Transaction (cours) : si une clé étrangère bloque la suppression, tout est restauré.
    $bdd->beginTransaction();

    // Requêtes préparées (cours) : supprime d'abord les variantes dépendantes.
    $reqTailles = $bdd->prepare('DELETE FROM taille_produit WHERE id_produit = ?');
    $reqTailles->execute([$idProduit]);
    $reqTailles->closeCursor();

    $reqCouleurs = $bdd->prepare('DELETE FROM couleur_produit WHERE id_produit = ?');
    $reqCouleurs->execute([$idProduit]);
    $reqCouleurs->closeCursor();

    $reqProduit = $bdd->prepare('DELETE FROM produit WHERE id_produit = ?');
    $reqProduit->execute([$idProduit]);
    $reqProduit->closeCursor();

    $bdd->commit();
    header('Location: admin.php');
    exit;
} catch (PDOException $e) {
    // Transaction (cours) : restaure les variantes si le produit ne peut pas être supprimé.
    if ($bdd->inTransaction()) {
        $bdd->rollBack();
    }
    error_log('Erreur suppression produit : ' . $e->getMessage());
    $erreur = 'Ce produit ne peut pas être supprimé car il est lié à des commandes.';
}

// --- Page d'erreur --------------------------------------------
$titrePageAdmin = 'Suppression impossible';
include __DIR__ . '/header_admin.php';
?>
<p class="messageErreur"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
<p><a href="admin.php">Retour à la liste des produits</a></p>
<?php include __DIR__ . '/footer_admin.php';

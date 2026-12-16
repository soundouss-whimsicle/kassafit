<?php
require_once __DIR__ . '/config.php';
// Redirige les visiteurs non connectés.
if (!isset($_SESSION['user_id'])) {
    header('Location: Authentification.html');
    exit;
}
$estAdministrateur = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
// Charge le profil et les commandes de l'utilisateur connecté.
$requete = $bdd->prepare(
    'SELECT u.prenom, u.nom, u.email, c.id_commande, c.date_commande,
            c.statut, c.montant_total
     FROM utilisateurs AS u
     LEFT JOIN commande AS c ON c.id_utilisateur = u.id
     WHERE u.id = ?
     ORDER BY c.date_commande DESC, c.id_commande DESC'
);
$requete->execute([(int) $_SESSION['user_id']]);
$commandes = $requete->fetchAll(PDO::FETCH_ASSOC);
$client = $commandes[0] ?? null;
if (!$client) {
    header('Location: Authentification.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil - KASSAFIT</title><link rel="stylesheet" href="style2.css">
</head><body>
<div>Livraison gratuite dès 500 DH d'achat !</div>
<!-- En-tête et menu principaux. -->
<header class="enteteAccueil">
    <a class="logoAccueil" href="Acceuil.php"><img src="images/logoo.png" alt="logo KASSAH" width="100" height="auto"></a>
    <form id="formRecherche" method="get" action="recherche.php"><input type="search" id="rechercheProduits" name="mot" placeholder="Rechercher"><button type="submit" id="boutonRecherche" aria-label="Rechercher"><img src="images/avatar-recherche.png" alt="" width="24" height="24"></button></form>
    <div class="actionsAccueil"><div class="menuCompte"><button class="boutonCompte" id="boutonCompte" type="button"><img src="images/avatar-utilisateur.png" alt="Compte" width="24" height="24" class="avatar"></button><div class="menuCompte-liste" id="menuCompte" hidden><?php if ($estAdministrateur) { ?><a href="admin/index.php">Tableau de bord</a><?php } ?><a href="profil.php">Mon profil</a><a href="se_deconnecter.php">Déconnexion</a></div></div><a href="panier.html"><img src="images/avatar-panier.png" alt="" width="24" height="24" class="avatar"><span id="badgePanier" class="badge-panier">0</span></a></div>
</header>
<nav><p>Menu</p><ul><li><a href="Acceuil.php">Accueil</a></li><li><a href="Acceuil.php#nouveauxEnsembles">Catégories</a></li><li><a href="sets.html">Sets</a></li><li><a href="tops.html">Tops</a></li><li><a href="bottoms.html">Bottoms</a></li></ul></nav>
<main><section>
    <!-- Informations du client. -->
    <h2>Mon profil</h2>
    <p>Nom : <?= htmlspecialchars(trim($client['prenom'] . ' ' . $client['nom']), ENT_QUOTES, 'UTF-8') ?></p>
    <p>Email : <?= htmlspecialchars($client['email'], ENT_QUOTES, 'UTF-8') ?></p>
    <!-- Historique des commandes. -->
    <h2>Mes commandes</h2>
    <table class="tableAdmin">
        <thead><tr><th>Commande</th><th>Date</th><th>Statut</th><th>Total</th></tr></thead><tbody>
        <?php if ($client['id_commande'] === null) { ?>
            <tr><td colspan="4">Aucune commande pour le moment.</td></tr>
        <?php } else { foreach ($commandes as $commande) { ?>
            <tr><td>#<?= (int) $commande['id_commande'] ?></td><td><?= htmlspecialchars($commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($commande['statut'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string) $commande['montant_total'], ENT_QUOTES, 'UTF-8') ?> DH</td></tr>
        <?php } } ?>
</tbody></table></section></main>
<!-- Pied de page. -->
<footer><a href="Acceuil.php">Aide</a><p>Trouvez nous sur:</p><img src="images/instagram.png" alt="avatar d'Instagram" width="24" height="24"><img src="images/facebook.png" alt="avatar de Facebook" width="24" height="24"><img src="images/tiktok.png" alt="avatar de TikTok" width="24" height="24"><p>&copy; 2024 KASSAFIT. Tous droits réservés.</p></footer>
<script src="catalogue.js?v=search-get" defer></script>
<!-- Bouton du compte. --><script>document.getElementById('boutonCompte').addEventListener('click', function () { const menu = document.getElementById('menuCompte'); menu.hidden = !menu.hidden; });</script>
</body>
</html>

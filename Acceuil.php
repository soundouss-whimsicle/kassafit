<?php
// La session choisit les options du menu du compte.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$estAdministrateur = isset($_SESSION['user_id'], $_SESSION['role'])
    && $_SESSION['role'] === 'admin';
$utilisateurConnecte = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Acceuil</title>
        <link rel="stylesheet" href="style2.css">
    </head>
    <body>
        <!-- ===== Bandeau d'annonce ===== -->
        <div>Livraison gratuite dès 500 DH d'achat !</div>

        <!-- ===== En-tête : logo, recherche, icônes ===== -->
        <header class="enteteAccueil">
            <!-- Le logo est le premier élément du header. -->
            <a class="logoAccueil" href="Acceuil.php"><img src="images/logoo.png" alt="logo KASSAH" width="100" height="auto"></a>

            <!-- La recherche reste au milieu du header pour catalogue.js. -->
            <form id="formRecherche">
                <input type="search" id="rechercheProduits" placeholder="Rechercher">
                <a href="#" id="boutonRecherche"><img src="images/avatar-recherche.png" alt="" width="24" height="24"></a>
            </form>

            <!-- Les icônes sont regroupées tout à droite. -->
            <div class="actionsAccueil">
                <div class="menuCompte">
                    <?php if (!$utilisateurConnecte) { ?>
                        <a href="Authentification.html"><img src="images/avatar-utilisateur.png" alt="" width="24" height="24" class="avatar"></a>
                    <?php } else { ?>
                        <button class="boutonCompte" id="boutonCompte" type="button">
                            <img src="images/avatar-utilisateur.png" alt="" width="24" height="24" class="avatar">
                        </button>
                        <div class="menuCompte-liste" id="menuCompte" hidden>
                            <?php if ($estAdministrateur) { ?>
                                <a href="admin/index.php">Tableau de bord</a>
                            <?php } ?>
                            <a href="se_deconnecter.php">Déconnexion</a>
                        </div>
                    <?php } ?>
                </div>
                <a href="panier.html"><img src="images/avatar-panier.png" alt="" width="24" height="24" class="avatar"><span id="badgePanier" class="badge-panier">0</span></a>
            </div>
        </header>

        <!-- ===== Menu principal ===== -->
        <nav>
            <p>Menu</p>
            <ul>
                <li><a href="Acceuil.php">Accueil</a></li>
                <li><a href="#nouveauxEnsembles">Catégories</a></li>
                <li><a href="sets.html">Sets</a></li>
                <li><a href="tops.html">Tops</a></li>
                <li><a href="bottoms.html">Bottoms</a></li>
            </ul>
        </nav>

        <!-- ===== Présentation ===== -->
        <section>
            <div class="banniereAccueil">
                <img src="images/Nouvelle Collection Fitness Rose.png" alt="Nouvelle collection fitness rose">
            <a class="lienBanniere" href="#nouveauxEnsembles"></a>
            </div>
            <h1>Bienvenue sur notre site!</h1>
            <p>Découvrez nos produits et offres spéciales.</p>
            <button><a href="#nouveauxEnsembles" class="bouton">Voir les produits</a></button>
        </section>

        <!-- ===== Nouveautés (remplies par catalogue.js) ===== -->
        <section id="nouveauxEnsembles">
            <h2>Nouveau ensembles</h2>
        </section>

        <section id="nouveauxHauts">
            <h2>Nouveaux hauts</h2>
        </section>

        <section id="nouveauxBas">
            <h2>Nouveaux bas</h2>
        </section>

        <!-- ===== Pied de page ===== -->
        <footer>
            <a href="Acceuil.php">Aide</a>
            <p>Trouvez nous sur:</p>
            <a href="#"><img src="images/instagram.png" alt="avatar d'Instagram" width="24" height="24"></a>
            <a href="#"><img src="images/facebook.png" alt="avatar de Facebook" width="24" height="24"></a>
            <a href="#"><img src="images/tiktok.png" alt="avatar de TikTok" width="24" height="24"></a>
            <p>&copy; 2024 KASSAFIT. Tous droits réservés.</p>
        </footer>

        <!-- ===== Scripts ===== -->
        <script src="catalogue.js" defer></script>
        <script>
            const boutonCompte = document.getElementById('boutonCompte');
            const menuCompte = document.getElementById('menuCompte');

            if (boutonCompte) {
                boutonCompte.addEventListener('click', function () {
                    menuCompte.hidden = !menuCompte.hidden;
                });
            }
        </script>
    </body>
</html>

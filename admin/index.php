<?php
/**
 * Tableau de bord de l'administration KASSAFIT.
 * Affiche quelques nombres utiles et les dernières commandes.
 */
require __DIR__ . '/../verif_admin.php';
require_once __DIR__ . '/../db.php';

$pdo = getPDO();

// Récupère les nombres affichés dans les cartes du tableau de bord.
$totalProduits = (int) $pdo->query('SELECT COUNT(*) FROM produit')->fetchColumn();
$totalCommandes = (int) $pdo->query('SELECT COUNT(*) FROM commande')->fetchColumn();
$totalClients = (int) $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role <> 'admin'")->fetchColumn();

// Affiche les cinq dernières commandes avec le nom et l'email du client.
$requete = $pdo->query(
    'SELECT c.id_commande, c.date_commande, c.montant_total, c.statut,
            u.prenom, u.nom, u.email
     FROM commande AS c
     LEFT JOIN utilisateurs AS u ON c.id_utilisateur = u.id
     ORDER BY c.date_commande DESC
     LIMIT 5'
);
$commandesRecentes = $requete->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - KASSAFIT</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <header class="entete-admin">
        <a class="logo" href="index.php">KASSAFIT <span>Administration</span></a>
        <nav>
            <a class="lien-actif" href="index.php">Tableau de bord</a>
            <a href="../admin.php">Produits</a>
            <a href="commandes.php">Commandes</a>
            <a href="../Acceuil.php">Voir la boutique</a>
        </nav>
    </header>

    <main class="contenu-admin">
        <div class="titre-page">
            <div>
                <p class="sur-titre">ESPACE ADMINISTRATEUR</p>
                <h1>Tableau de bord</h1>
                <p>Retrouvez ici un aperçu de l'activité de KASSAFIT.</p>
            </div>
        </div>

        <section class="cartes-statistiques">
            <article class="carte-statistique">
                <span class="icone">◇</span>
                <p>Total des produits</p>
                <strong><?= $totalProduits ?></strong>
            </article>
            <article class="carte-statistique">
                <span class="icone">▤</span>
                <p>Total des commandes</p>
                <strong><?= $totalCommandes ?></strong>
            </article>
            <article class="carte-statistique">
                <span class="icone">♡</span>
                <p>Total des clients</p>
                <strong><?= $totalClients ?></strong>
            </article>
        </section>

        <section class="panneau-commandes">
            <div class="entete-section">
                <div>
                    <p class="sur-titre">SUIVI</p>
                    <h2>Commandes récentes</h2>
                </div>
                <a class="bouton-secondaire" href="commandes.php">Toutes les commandes</a>
            </div>

            <?php if (count($commandesRecentes) > 0) { ?>
                <div class="tableau-defilant">
                    <table>
                        <thead>
                            <tr>
                                <th>Commande</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandesRecentes as $commande) { ?>
                                <tr>
                                    <td>#<?= (int) $commande['id_commande'] ?></td>
                                    <td>
                                        <?= htmlspecialchars(trim(($commande['prenom'] ?? '') . ' ' . ($commande['nom'] ?? '')) ?: 'Client', ENT_QUOTES, 'UTF-8') ?>
                                        <small><?= htmlspecialchars($commande['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $commande['montant_total'], ENT_QUOTES, 'UTF-8') ?> DH</td>
                                    <td><span class="statut"><?= htmlspecialchars($commande['statut'] ?? '', ENT_QUOTES, 'UTF-8') ?></span></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } else { ?>
                <p class="message-vide">Aucune commande pour le moment.</p>
            <?php } ?>
        </section>
    </main>
</body>
</html>

<?php
// Affiche toutes les commandes avec les coordonnées du client.
require __DIR__ . '/../verif_admin.php';
require_once __DIR__ . '/../db.php';

$statutsAffiches = [
    'en_attente' => 'En attente',
    'validee' => 'Validée',
    'expediee' => 'Expédiée',
    'payee_demo' => 'Payée (démo)',
];

// Récupère les commandes et le nom du client associé.
$commandes = getPDO()->query(
    'SELECT commande.id_commande, commande.date_commande,
            commande.montant_total, commande.statut,
            utilisateurs.prenom, utilisateurs.nom, utilisateurs.email
     FROM commande
     LEFT JOIN utilisateurs ON commande.id_utilisateur = utilisateurs.id
     ORDER BY commande.date_commande DESC'
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commandes KASSAFIT</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <header class="entete-admin">
        <a class="logo" href="index.php">KASSAFIT</a>
        <nav>
            <a href="index.php">Tableau de bord</a>
            <a href="../admin.php">Produits</a>
            <a href="commandes.php">Commandes</a>
            <a href="../Acceuil.php">Voir la boutique</a>
        </nav>
    </header>
    <main class="contenu-admin">
        <h1>Commandes</h1>
        <section class="panneau-commandes">
            <?php if (count($commandes) === 0) { ?>
                <p class="message-vide">Aucune commande.</p>
            <?php } else { ?>
                <div class="tableau-defilant">
                    <table>
                        <thead>
                            <tr>
                                <th>Commande</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th>Détails</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandes as $commande) { ?>
                                <tr>
                                    <td>#<?= (int) $commande['id_commande'] ?></td>
                                    <td>
                                        <?= htmlspecialchars(trim(($commande['prenom'] ?? '') . ' ' . ($commande['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                                        <small><?= htmlspecialchars($commande['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $commande['montant_total'], ENT_QUOTES, 'UTF-8') ?> DH</td>
                                    <td><?= htmlspecialchars($statutsAffiches[$commande['statut']] ?? $commande['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><a class="lien-details" href="commande_details.php?id=<?= (int) $commande['id_commande'] ?>">Voir les détails</a></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
    </main>
</body>
</html>

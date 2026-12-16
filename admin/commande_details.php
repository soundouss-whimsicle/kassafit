<?php
// Réserve cette page aux administrateurs et récupère la connexion PDO.
require __DIR__ . '/../verif_admin.php';
require_once __DIR__ . '/../db.php';

$pdo = getPDO();
$idCommande = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$erreur = '';
$commande = null;
$lignesCommande = [];
$statutsDisponibles = [
    'en_attente' => 'En attente',
    'validee' => 'Validée',
    'expediee' => 'Expédiée',
];

if ($idCommande === false || $idCommande === null || $idCommande < 1) {
    http_response_code(400);
    $erreur = 'Identifiant de commande invalide.';
} else {
    // Récupère la commande et les informations du client correspondant.
    $requeteCommande = $pdo->prepare(
        'SELECT commande.id_commande, commande.id_utilisateur,
                commande.date_commande, commande.montant_total,
                commande.statut, commande.adresse_livraison, commande.telephone,
                utilisateurs.prenom, utilisateurs.nom, utilisateurs.email
         FROM commande
         LEFT JOIN utilisateurs ON commande.id_utilisateur = utilisateurs.id
         WHERE commande.id_commande = ?'
    );
    $requeteCommande->execute([$idCommande]);
    $commande = $requeteCommande->fetch(PDO::FETCH_ASSOC);
    $requeteCommande->closeCursor();

    if (!$commande) {
        http_response_code(404);
        $erreur = 'Commande introuvable.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Accepte uniquement l'un des trois états proposés dans le formulaire.
        $nouveauStatut = $_POST['statut'] ?? '';
        if (!is_string($nouveauStatut) || !array_key_exists($nouveauStatut, $statutsDisponibles)) {
            $erreur = 'Choisissez un état valide.';
        } else {
            try {
                // Modifie uniquement l'état de la commande affichée.
                $requeteStatut = $pdo->prepare(
                    'UPDATE commande SET statut = ? WHERE id_commande = ?'
                );
                $requeteStatut->execute([$nouveauStatut, $idCommande]);
                header('Location: commande_details.php?id=' . $idCommande . '&statut=modifie');
                exit;
            } catch (PDOException $e) {
                error_log('Erreur modification statut commande : ' . $e->getMessage());
                $erreur = 'Impossible de modifier l’état de cette commande.';
            }
        }
    }

    if ($commande) {
        // Récupère les produits et leurs variantes sans perdre les lignes sans taille.
        $requeteLignes = $pdo->prepare(
            'SELECT ligne_commande.id_ligne_commande, ligne_commande.quantite,
                    ligne_commande.prix_unitaire, produit.nom_produit,
                    taille_produit.taille, couleur.nom_couleur
             FROM ligne_commande
             INNER JOIN produit ON ligne_commande.id_produit = produit.id_produit
             LEFT JOIN taille_produit
                    ON ligne_commande.id_taille = taille_produit.id_taille
                   AND ligne_commande.id_produit = taille_produit.id_produit
             LEFT JOIN couleur ON taille_produit.id_couleur = couleur.id_couleur
             WHERE ligne_commande.id_commande = ?
             ORDER BY ligne_commande.id_ligne_commande'
        );
        $requeteLignes->execute([$idCommande]);
        $lignesCommande = $requeteLignes->fetchAll(PDO::FETCH_ASSOC);
        $requeteLignes->closeCursor();
    }
}

$titrePageAdmin = 'Détails de la commande';
$statutModifie = $commande && ($_GET['statut'] ?? '') === 'modifie';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titrePageAdmin, ENT_QUOTES, 'UTF-8') ?> - KASSAFIT</title>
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
        <h1><?= htmlspecialchars($titrePageAdmin, ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if ($erreur !== '') { ?>
            <p class="alerte-admin"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
        <?php } ?>
        <?php if ($statutModifie) { ?>
            <p class="alerte-admin">L’état de la commande a été modifié.</p>
        <?php } ?>

        <?php if ($commande) { ?>
            <section class="panneau-commandes informations-client">
                <h2>Commande #<?= (int) $commande['id_commande'] ?></h2>
                <p><strong>Client :</strong> <?= htmlspecialchars(trim(($commande['prenom'] ?? '') . ' ' . ($commande['nom'] ?? '')) ?: 'Client introuvable', ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>Email :</strong> <?= htmlspecialchars($commande['email'] ?? 'Non renseigné', ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>Date :</strong> <?= htmlspecialchars($commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>Adresse de livraison :</strong> <?= nl2br(htmlspecialchars($commande['adresse_livraison'] ?? 'Non renseignée', ENT_QUOTES, 'UTF-8')) ?></p>
                <p><strong>Téléphone :</strong> <?= htmlspecialchars($commande['telephone'] ?? 'Non renseigné', ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>État actuel :</strong> <?= htmlspecialchars($statutsDisponibles[$commande['statut']] ?? ($commande['statut'] === 'payee_demo' ? 'Payée (démo)' : $commande['statut']), ENT_QUOTES, 'UTF-8') ?></p>

                <form class="form-statut" method="post" action="commande_details.php?id=<?= (int) $idCommande ?>">
                    <label class="texte-cache" for="statut">Nouvel état</label>
                    <select id="statut" name="statut" required>
                        <option value="" <?= array_key_exists($commande['statut'], $statutsDisponibles) ? '' : 'selected' ?>>Choisir un état</option>
                        <?php foreach ($statutsDisponibles as $valeurStatut => $libelleStatut) { ?>
                            <option value="<?= htmlspecialchars($valeurStatut, ENT_QUOTES, 'UTF-8') ?>" <?= $commande['statut'] === $valeurStatut ? 'selected' : '' ?>><?= htmlspecialchars($libelleStatut, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php } ?>
                    </select>
                    <button type="submit">Enregistrer l’état</button>
                </form>
            </section>

            <section class="panneau-commandes">
                <h2>Produits commandés</h2>
                <?php if (count($lignesCommande) > 0) { ?>
                    <div class="tableau-defilant">
                        <table>
                            <thead>
                                <tr>
                                    <th>Produit</th>
                                    <th>Quantité</th>
                                    <th>Taille</th>
                                    <th>Couleur</th>
                                    <th>Prix unitaire</th>
                                    <th>Sous-total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lignesCommande as $ligne) { ?>
                                    <tr>
                                        <td><?= htmlspecialchars($ligne['nom_produit'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= (int) $ligne['quantite'] ?></td>
                                        <td><?= htmlspecialchars($ligne['taille'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($ligne['nom_couleur'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string) $ligne['prix_unitaire'], ENT_QUOTES, 'UTF-8') ?> DH</td>
                                        <td><?= number_format((float) $ligne['prix_unitaire'] * (int) $ligne['quantite'], 2, ',', ' ') ?> DH</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } else { ?>
                    <p class="message-vide">Aucun produit dans cette commande.</p>
                <?php } ?>
                <p><strong>Total de la commande :</strong> <?= htmlspecialchars((string) $commande['montant_total'], ENT_QUOTES, 'UTF-8') ?> DH</p>
            </section>
        <?php } ?>

        <p><a class="lien-details" href="commandes.php">Retour aux commandes</a></p>
    </main>
</body>
</html>

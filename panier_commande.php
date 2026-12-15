<?php
/**
 * ============================================================
 * Fichier : panier_commande.php
 * Rôle    : fonctions d'accès aux tables panier, ligne_panier,
 *           commande et ligne_commande.
 * Utilise : db.php (getPDO)
 * Note    : panier.js transmet le panier localStorage à ce fichier
 *           au moment du checkout pour créer l'ordre en base.
 * ============================================================
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';

/* ============================================================
 * PANIER
 * ============================================================ */

/** Récupère le panier de l'utilisateur (ou de la session), le crée s'il n'existe pas. */
function getOrCreatePanier(?int $idUtilisateur, ?string $sessionId): int
{
    $pdo = getPDO();

    if ($idUtilisateur !== null) {
        $stmt = $pdo->prepare('SELECT id_panier FROM panier WHERE id_utilisateur = ? LIMIT 1');
        $stmt->execute([$idUtilisateur]);
    } else {
        $stmt = $pdo->prepare('SELECT id_panier FROM panier WHERE session_id = ? AND id_utilisateur IS NULL LIMIT 1');
        $stmt->execute([$sessionId]);
    }

    $id = $stmt->fetchColumn();
    if ($id) {
        return (int) $id;
    }

    $stmt = $pdo->prepare('INSERT INTO panier (id_utilisateur, session_id) VALUES (?, ?)');
    $stmt->execute([$idUtilisateur, $sessionId]);
    return (int) $pdo->lastInsertId();
}

/** Ajoute un produit au panier (incrémente la quantité si la ligne existe déjà). */
function ajouterAuPanier(int $idPanier, int $idProduit, ?int $idTaille, int $quantite = 1): void
{
    $pdo = getPDO();

    // <=> : comparaison compatible avec NULL.
    $stmt = $pdo->prepare(
        'SELECT id_ligne_panier FROM ligne_panier
         WHERE id_panier = ? AND id_produit = ? AND id_taille <=> ?'
    );
    $stmt->execute([$idPanier, $idProduit, $idTaille]);
    $idLigne = $stmt->fetchColumn();

    if ($idLigne) {
        $pdo->prepare('UPDATE ligne_panier SET quantite = quantite + ? WHERE id_ligne_panier = ?')
            ->execute([$quantite, $idLigne]);
    } else {
        $pdo->prepare(
            'INSERT INTO ligne_panier (id_panier, id_produit, id_taille, quantite) VALUES (?, ?, ?, ?)'
        )->execute([$idPanier, $idProduit, $idTaille, $quantite]);
    }

    // Met à jour date_maj du panier.
    $pdo->prepare('UPDATE panier SET date_maj = CURRENT_TIMESTAMP WHERE id_panier = ?')->execute([$idPanier]);
}

/** Retourne les lignes du panier. */
function getLignesPanier(int $idPanier): array
{
    $stmt = getPDO()->prepare('SELECT * FROM ligne_panier WHERE id_panier = ? ORDER BY date_ajout');
    $stmt->execute([$idPanier]);
    return $stmt->fetchAll();
}

/** Modifie la quantité d'une ligne (supprime la ligne si quantité <= 0). */
function modifierQuantite(int $idLignePanier, int $quantite): void
{
    $pdo = getPDO();

    if ($quantite <= 0) {
        supprimerLignePanier($idLignePanier);
        return;
    }

    $pdo->prepare('UPDATE ligne_panier SET quantite = ? WHERE id_ligne_panier = ?')
        ->execute([$quantite, $idLignePanier]);
}

/** Supprime une ligne du panier. */
function supprimerLignePanier(int $idLignePanier): void
{
    getPDO()->prepare('DELETE FROM ligne_panier WHERE id_ligne_panier = ?')->execute([$idLignePanier]);
}

/** Vide toutes les lignes d'un panier. */
function viderPanier(int $idPanier): void
{
    getPDO()->prepare('DELETE FROM ligne_panier WHERE id_panier = ?')->execute([$idPanier]);
}

/** Fusionne le panier de session dans celui de l'utilisateur après connexion. */
function fusionnerPaniers(string $sessionId, int $idUtilisateur): void
{
    $pdo = getPDO();

    $stmt = $pdo->prepare('SELECT id_panier FROM panier WHERE session_id = ? AND id_utilisateur IS NULL');
    $stmt->execute([$sessionId]);
    $idPanierSession = $stmt->fetchColumn();
    if (!$idPanierSession) {
        return;
    }

    $idPanierUser = getOrCreatePanier($idUtilisateur, null);

    foreach (getLignesPanier((int) $idPanierSession) as $l) {
        ajouterAuPanier(
            $idPanierUser,
            (int) $l['id_produit'],
            $l['id_taille'] !== null ? (int) $l['id_taille'] : null,
            (int) $l['quantite']
        );
    }

    // Les lignes du panier de session sont supprimées en cascade.
    $pdo->prepare('DELETE FROM panier WHERE id_panier = ?')->execute([$idPanierSession]);
}

/* ============================================================
 * COMMANDE
 * ============================================================ */

/**
 * Transforme le panier en commande (transaction), en relisant les prix dans `produit`.
 */
function creerCommande(int $idUtilisateur, int $idPanier, string $adresse, string $telephone): int
{
    $pdo = getPDO();

    // Lignes du panier avec le prix actuel de chaque produit.
    $stmt = $pdo->prepare(
        'SELECT lp.id_produit, lp.id_taille, lp.quantite, p.prix
         FROM ligne_panier lp
         JOIN produit p ON p.id_produit = lp.id_produit
         WHERE lp.id_panier = ?'
    );
    $stmt->execute([$idPanier]);
    $lignes = $stmt->fetchAll();

    if (!$lignes) {
        throw new RuntimeException('Le panier est vide.');
    }

    // Recalcule le montant avec les prix MySQL, puis applique la livraison.
    $sousTotal = 0;
    foreach ($lignes as $l) {
        $sousTotal += $l['prix'] * $l['quantite'];
    }
    $total = $sousTotal + ($sousTotal >= 500 ? 0 : 35);

    try {
        $pdo->beginTransaction();

        // Création de la commande.
        $pdo->prepare(
            'INSERT INTO commande (id_utilisateur, montant_total, adresse_livraison, telephone)
             VALUES (?, ?, ?, ?)'
        )->execute([$idUtilisateur, $total, $adresse, $telephone]);
        $idCommande = (int) $pdo->lastInsertId();

        // Copie des lignes du panier dans la commande.
        $ins = $pdo->prepare(
            'INSERT INTO ligne_commande (id_commande, id_produit, id_taille, quantite, prix_unitaire)
             VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($lignes as $l) {
            $ins->execute([$idCommande, $l['id_produit'], $l['id_taille'], $l['quantite'], $l['prix']]);
        }

        // Le paiement est fictif : le statut indique clairement la simulation.
        changerStatutCommande($idCommande, 'payee_demo');

        // Décrémente le stock de chaque variante après le paiement démo.
        // La condition sur le stock rend le contrôle atomique en cas de commandes simultanées.
        $miseAJourStock = $pdo->prepare(
            'UPDATE taille_produit
             SET quantite_stock = quantite_stock - ?
             WHERE id_taille = ? AND id_produit = ? AND quantite_stock >= ?'
        );
        foreach ($lignes as $l) {
            $quantite = (int) $l['quantite'];
            $miseAJourStock->execute([
                $quantite,
                (int) $l['id_taille'],
                (int) $l['id_produit'],
                $quantite,
            ]);

            // Exige une seule variante correspondante et un stock encore suffisant.
            if ($miseAJourStock->rowCount() !== 1) {
                throw new DomainException('Le stock d’une variante vient de changer ou est insuffisant. Votre commande n’a pas été enregistrée.');
            }
        }

        // Le panier est vidé une fois la commande enregistrée.
        viderPanier($idPanier);

        $pdo->commit();
        return $idCommande;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Retourne les commandes d'un utilisateur (la plus récente d'abord). */
function getCommandesUtilisateur(int $idUtilisateur): array
{
    $stmt = getPDO()->prepare('SELECT * FROM commande WHERE id_utilisateur = ? ORDER BY date_commande DESC');
    $stmt->execute([$idUtilisateur]);
    return $stmt->fetchAll();
}

/** Retourne les lignes d'une commande. */
function getLignesCommande(int $idCommande): array
{
    $stmt = getPDO()->prepare('SELECT * FROM ligne_commande WHERE id_commande = ?');
    $stmt->execute([$idCommande]);
    return $stmt->fetchAll();
}

/** Change le statut d'une commande. */
function changerStatutCommande(int $idCommande, string $statut): void
{
    getPDO()->prepare('UPDATE commande SET statut = ? WHERE id_commande = ?')->execute([$statut, $idCommande]);
}

/* ============================================================
 * POINT D'ENTRÉE DU CHECKOUT (requêtes fetch depuis panier.js)
 * ============================================================ */

function repondreCheckout(int $code, array $donnees): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function normaliserNomCheckout(string $nom): string
{
    return strtolower(preg_replace('/\s+/', ' ', trim($nom)));
}

function traiterCheckout(): void
{
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'panier_commande.php') {
        return;
    }

    $idUtilisateur = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$idUtilisateur || $idUtilisateur < 1) {
        repondreCheckout(401, ['success' => false, 'message' => 'Connectez-vous pour confirmer votre commande.']);
    }

    try {
        $pdo = getPDO();
        $stmtProfil = $pdo->prepare('SELECT prenom, nom, email FROM utilisateurs WHERE id = ?');
        $stmtProfil->execute([$idUtilisateur]);
        $profil = $stmtProfil->fetch();
        if (!$profil) {
            repondreCheckout(401, ['success' => false, 'message' => 'Votre compte est introuvable. Reconnectez-vous.']);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'profil') {
            repondreCheckout(200, [
                'nom' => trim($profil['prenom'] . ' ' . $profil['nom']),
                'email' => $profil['email'],
            ]);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            repondreCheckout(405, ['success' => false, 'message' => 'Méthode de requête non autorisée.']);
        }

        $donnees = json_decode(file_get_contents('php://input'), true);
        if (!is_array($donnees)) {
            repondreCheckout(400, ['success' => false, 'message' => 'Les informations de commande sont invalides.']);
        }

        $nom = trim((string) ($donnees['nom'] ?? ''));
        $adresse = trim((string) ($donnees['adresse'] ?? ''));
        $telephone = trim((string) ($donnees['telephone'] ?? ''));
        $panierClient = $donnees['panier'] ?? null;

        $nomProfil = trim($profil['prenom'] . ' ' . $profil['nom']);
        if ($nom === '' || normaliserNomCheckout($nom) !== normaliserNomCheckout($nomProfil)) {
            repondreCheckout(422, ['success' => false, 'message' => 'Le nom doit correspondre au compte connecté.']);
        }
        if (strlen($adresse) < 5 || strlen($adresse) > 1000) {
            repondreCheckout(422, ['success' => false, 'message' => 'Saisissez une adresse de livraison valide.']);
        }
        if (!preg_match('/^[0-9+().\s-]{8,25}$/', $telephone)) {
            repondreCheckout(422, ['success' => false, 'message' => 'Saisissez un numéro de téléphone valide.']);
        }
        if (($donnees['paiement'] ?? '') !== 'demo') {
            repondreCheckout(422, ['success' => false, 'message' => 'Choisissez « Paiement démo ».']);
        }
        if (!is_array($panierClient) || count($panierClient) === 0) {
            repondreCheckout(422, ['success' => false, 'message' => 'Votre panier est vide.']);
        }
        if (count($panierClient) > 100) {
            repondreCheckout(422, ['success' => false, 'message' => 'Le panier contient trop de lignes.']);
        }

        // Regroupe les éventuelles répétitions et ignore les prix envoyés par le navigateur.
        $articles = [];
        foreach ($panierClient as $article) {
            if (!is_array($article)) {
                repondreCheckout(422, ['success' => false, 'message' => 'Une ligne du panier est invalide.']);
            }
            $idProduit = filter_var($article['id'] ?? null, FILTER_VALIDATE_INT);
            $quantite = filter_var($article['quantite'] ?? null, FILTER_VALIDATE_INT);
            $couleur = trim((string) ($article['couleur'] ?? ''));
            $taille = trim((string) ($article['taille'] ?? ''));
            if (!$idProduit || $idProduit < 1 || !$quantite || $quantite < 1 || $quantite > 10 || $couleur === '' || $taille === '') {
                repondreCheckout(422, ['success' => false, 'message' => 'Une ligne du panier contient des données invalides.']);
            }

            $cle = json_encode([$idProduit, $couleur, $taille]);
            if (!isset($articles[$cle])) {
                $articles[$cle] = [
                    'id_produit' => $idProduit,
                    'couleur' => $couleur,
                    'taille' => $taille,
                    'quantite' => 0,
                ];
            }
            $articles[$cle]['quantite'] += $quantite;
        }

        // Traduit couleur/taille en id_taille et vérifie le stock en base.
        $stmtVariante = $pdo->prepare(
            'SELECT tp.id_taille, tp.quantite_stock
             FROM taille_produit tp
             INNER JOIN couleur c ON c.id_couleur = tp.id_couleur
             INNER JOIN couleur_produit cp
                 ON cp.id = tp.id_couleur_produit
                AND cp.id_produit = tp.id_produit
                AND cp.id_couleur = tp.id_couleur
             WHERE tp.id_produit = ? AND tp.taille = ? AND c.nom_couleur = ?'
        );
        $articlesValides = [];
        foreach ($articles as $article) {
            $stmtVariante->execute([$article['id_produit'], $article['taille'], $article['couleur']]);
            $variante = $stmtVariante->fetch();
            if (!$variante) {
                repondreCheckout(422, ['success' => false, 'message' => 'Une couleur ou une taille du panier n’existe plus.']);
            }
            if ($article['quantite'] > (int) $variante['quantite_stock']) {
                repondreCheckout(422, ['success' => false, 'message' => 'Le stock est insuffisant pour une variante du panier.']);
            }
            $articlesValides[] = [
                'id_produit' => (int) $article['id_produit'],
                'id_taille' => (int) $variante['id_taille'],
                'quantite' => (int) $article['quantite'],
            ];
        }

        $idPanier = getOrCreatePanier((int) $idUtilisateur, null);
        viderPanier($idPanier);
        foreach ($articlesValides as $article) {
            ajouterAuPanier($idPanier, $article['id_produit'], $article['id_taille'], $article['quantite']);
        }

        $idCommande = creerCommande((int) $idUtilisateur, $idPanier, $adresse, $telephone);
        repondreCheckout(200, ['success' => true, 'reference' => $idCommande]);
    } catch (DomainException $e) {
        repondreCheckout(409, ['success' => false, 'message' => $e->getMessage()]);
    } catch (Throwable $e) {
        error_log('Erreur checkout KASSAH : ' . $e->getMessage());
        repondreCheckout(500, ['success' => false, 'message' => 'La commande n’a pas pu être enregistrée. Votre panier a été conservé ; réessayez.']);
    }
}

traiterCheckout();

<?php
require_once __DIR__ . '/../../config/config.php';

class CommandeController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Config::getConnexion();
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }
// === A COLLER DANS LA CLASSE CommandeController ===

// Somme € des commandes par statut
public function sumByStatus(string $status): float {
    $allowed = ['en_attente','accepte','annule'];
    if (!in_array($status, $allowed, true)) throw new InvalidArgumentException("Statut invalide.");
    $st = $this->pdo->prepare("
        SELECT SUM(c.nombre_produits * p.prix) AS total
        FROM commandes c
        JOIN produits p ON p.id = c.produit_id
        WHERE c.status = :s
    ");
    $st->execute([':s'=>$status]);
    return (float)($st->fetch()['total'] ?? 0);
}

// Chiffre d'affaires par jour sur N jours (utilise updated_at quand accepté)
public function revenueByDay(int $days = 14): array {
    $days = max(1, min(60, $days));
    $st = $this->pdo->prepare("
        SELECT DATE(c.updated_at) AS d, SUM(c.nombre_produits * p.prix) AS total
        FROM commandes c
        JOIN produits p ON p.id = c.produit_id
        WHERE c.status='accepte' AND c.updated_at >= DATE_SUB(CURDATE(), INTERVAL :d DAY)
        GROUP BY DATE(c.updated_at)
        ORDER BY d
    ");
    $st->bindValue(':d', $days, PDO::PARAM_INT);
    $st->execute();
    $rows = $st->fetchAll();

    // Remplir les jours manquants à 0
    $map = [];
    foreach ($rows as $r) $map[$r['d']] = (float)$r['total'];

    $labels = [];
    $data   = [];
    for ($i = $days-1; $i >= 0; $i--) {
        $day = (new DateTime())->modify("-{$i} day")->format('Y-m-d');
        $labels[] = $day;
        $data[]   = $map[$day] ?? 0;
    }
    return ['labels'=>$labels, 'data'=>$data];
}

// Top produits (acceptés) par quantité
public function topProductsAccepted(int $limit = 5): array {
    $limit = max(1, min(12, $limit));
    $st = $this->pdo->prepare("
        SELECT p.nom, SUM(c.nombre_produits) AS qty, SUM(c.nombre_produits*p.prix) AS total
        FROM commandes c
        JOIN produits p ON p.id = c.produit_id
        WHERE c.status='accepte'
        GROUP BY p.id
        ORDER BY qty DESC, total DESC
        LIMIT :lim
    ");
    $st->bindValue(':lim', $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

// Dernières commandes acceptées
public function recentAccepted(int $limit = 5): array {
    $limit = max(1, min(10, $limit));
    $st = $this->pdo->prepare("
        SELECT c.id, c.updated_at, c.nombre_produits, p.nom AS produit_nom, p.prix,
               u.prenom, u.nom
        FROM commandes c
        JOIN produits p ON p.id = c.produit_id
        JOIN users u ON u.id = c.user_id
        WHERE c.status='accepte'
        ORDER BY c.updated_at DESC
        LIMIT :lim
    ");
    $st->bindValue(':lim', $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

// Compteurs du jour (acceptées aujourd'hui)
public function acceptedToday(): array {
    $out = ['count'=>0, 'total'=>0.0];
    $st = $this->pdo->query("
        SELECT COUNT(*) AS c, COALESCE(SUM(c.nombre_produits*p.prix),0) AS t
        FROM commandes c
        JOIN produits p ON p.id = c.produit_id
        WHERE c.status='accepte' AND DATE(c.updated_at)=CURDATE()
    ");
    $r = $st->fetch();
    $out['count'] = (int)($r['c'] ?? 0);
    $out['total'] = (float)($r['t'] ?? 0);
    return $out;
}

    /* ===================== PANIER (client) ===================== */

    /** Ajouter au panier (en_attente) ; si ligne existante => incrémente la quantité */
    public function addOrIncrement(int $userId, int $produitId, int $qty = 1): void {
        $qty = max(1, $qty);

        // Produit existe ?
        $st = $this->pdo->prepare("SELECT id FROM produits WHERE id=:pid LIMIT 1");
        $st->execute([':pid' => $produitId]);
        if (!$st->fetch()) throw new Exception("Produit introuvable.");

        // Ligne déjà en attente ?
        $st = $this->pdo->prepare("
            SELECT id FROM commandes 
            WHERE user_id=:uid AND produit_id=:pid AND status='en_attente' LIMIT 1
        ");
        $st->execute([':uid'=>$userId, ':pid'=>$produitId]);
        $row = $st->fetch();

        if ($row) {
            $st = $this->pdo->prepare("
                UPDATE commandes SET nombre_produits = nombre_produits + :q, updated_at=NOW()
                WHERE id = :id
            ");
            $st->execute([':q'=>$qty, ':id'=>$row['id']]);
        } else {
            $st = $this->pdo->prepare("
                INSERT INTO commandes (user_id, produit_id, nombre_produits, status)
                VALUES (:uid, :pid, :q, 'en_attente')
            ");
            $st->execute([':uid'=>$userId, ':pid'=>$produitId, ':q'=>$qty]);
        }
    }

    /** Mettre une quantité précise sur une ligne du panier (sécurise: appartient au user + en_attente) */
    public function setQty(int $commandeId, int $userId, int $qty): void {
        $qty = max(1, (int)$qty);
        $st = $this->pdo->prepare("
            UPDATE commandes 
            SET nombre_produits=:q, updated_at=NOW()
            WHERE id=:id AND user_id=:uid AND status='en_attente'
        ");
        $st->execute([':q'=>$qty, ':id'=>$commandeId, ':uid'=>$userId]);
        if ($st->rowCount() === 0) throw new Exception("Impossible de modifier la quantité.");
    }

    /** Décrémenter une ligne du panier ; si quantité <= 0 -> suppression */
    public function decrementOrRemove(int $userId, int $produitId, int $qty = 1): void {
        $qty = max(1, $qty);
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare("
                SELECT id, nombre_produits FROM commandes
                WHERE user_id=:uid AND produit_id=:pid AND status='en_attente'
                FOR UPDATE
            ");
            $st->execute([':uid'=>$userId, ':pid'=>$produitId]);
            $row = $st->fetch();
            if (!$row) { $this->pdo->commit(); return; }

            $newQty = (int)$row['nombre_produits'] - $qty;
            if ($newQty > 0) {
                $st = $this->pdo->prepare("UPDATE commandes SET nombre_produits=:q, updated_at=NOW() WHERE id=:id");
                $st->execute([':q'=>$newQty, ':id'=>$row['id']]);
            } else {
                $st = $this->pdo->prepare("DELETE FROM commandes WHERE id=:id");
                $st->execute([':id'=>$row['id']]);
            }
            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Supprimer une ligne du panier */
    public function removeFromCart(int $commandeId, int $userId): void {
        $st = $this->pdo->prepare("DELETE FROM commandes WHERE id=:id AND user_id=:uid AND status='en_attente'");
        $st->execute([':id'=>$commandeId, ':uid'=>$userId]);
        if ($st->rowCount() === 0) throw new Exception("Ligne introuvable ou déjà traitée.");
    }

    /** Annuler par le client (ligne en_attente) */
    public function cancelByUser(int $commandeId, int $userId): void {
        $st = $this->pdo->prepare("
            UPDATE commandes SET status='annule', updated_at=NOW()
            WHERE id=:id AND user_id=:uid AND status='en_attente'
        ");
        $st->execute([':id'=>$commandeId, ':uid'=>$userId]);
        if ($st->rowCount() === 0) throw new Exception("Commande introuvable ou non annulable.");
    }

    /** Liste du panier (en_attente) du client avec produits */
    public function listCartByUser(int $userId): array {
        $st = $this->pdo->prepare("
            SELECT c.id, c.produit_id, c.nombre_produits, p.nom AS produit_nom, p.prix, p.image_url
            FROM commandes c
            JOIN produits p ON p.id = c.produit_id
            WHERE c.user_id=:uid AND c.status='en_attente'
            ORDER BY c.id DESC
        ");
        $st->execute([':uid'=>$userId]);
        return $st->fetchAll();
    }

    /** Total du panier du client */
    public function cartTotalByUser(int $userId): float {
        $st = $this->pdo->prepare("
            SELECT SUM(c.nombre_produits * p.prix) AS total
            FROM commandes c
            JOIN produits p ON p.id = c.produit_id
            WHERE c.user_id=:uid AND c.status='en_attente'
        ");
        $st->execute([':uid'=>$userId]);
        $row = $st->fetch();
        return (float)($row['total'] ?? 0);
    }

    /* ===================== PRÉPARATEUR / ADMIN ===================== */

    /** Accepter une commande (transaction + décrément stock) */
    public function acceptByPreparateur(int $commandeId): void {
        $this->pdo->beginTransaction();
        try {
            // Verrouiller la commande + stock produit
            $st = $this->pdo->prepare("
                SELECT c.id, c.status, c.produit_id, c.nombre_produits, p.nombre_produits AS stock
                FROM commandes c
                JOIN produits p ON p.id=c.produit_id
                WHERE c.id=:id
                FOR UPDATE
            ");
            $st->execute([':id'=>$commandeId]);
            $cmd = $st->fetch();
            if (!$cmd) throw new Exception("Commande introuvable.");
            if ($cmd['status'] !== 'en_attente') throw new Exception("Commande déjà traitée.");
            if ((int)$cmd['stock'] < (int)$cmd['nombre_produits']) throw new Exception("Stock insuffisant.");

            // Décrément stock
            $st = $this->pdo->prepare("UPDATE produits SET nombre_produits = nombre_produits - :q WHERE id=:pid");
            $st->execute([':q'=>(int)$cmd['nombre_produits'], ':pid'=>(int)$cmd['produit_id']]);

            // Marquer accepté
            $st = $this->pdo->prepare("UPDATE commandes SET status='accepte', updated_at=NOW() WHERE id=:id");
            $st->execute([':id'=>$commandeId]);

            $this->pdo->commit();
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Annuler côté préparateur (sur en_attente) */
    public function cancelByPreparateur(int $commandeId): void {
        $st = $this->pdo->prepare("
            UPDATE commandes SET status='annule', updated_at=NOW()
            WHERE id=:id AND status='en_attente'
        ");
        $st->execute([':id'=>$commandeId]);
        if ($st->rowCount() === 0) throw new Exception("Commande introuvable ou déjà traitée.");
    }

    /* ===================== LISTES & COMPTEURS ===================== */

    /** Liste par statut (pour vue préparateur) */
    public function listByStatus(string $status): array {
        $allowed = ['en_attente','accepte','annule'];
        if (!in_array($status, $allowed, true)) throw new InvalidArgumentException("Statut invalide.");

        $st = $this->pdo->prepare("
            SELECT c.id, c.user_id, c.produit_id, c.nombre_produits, c.status, c.created_at,
                   u.nom  AS user_nom, u.prenom AS user_prenom,
                   p.nom  AS produit_nom, p.image_url, p.prix
            FROM commandes c
            JOIN users u   ON u.id = c.user_id
            JOIN produits p ON p.id = c.produit_id
            WHERE c.status=:s
            ORDER BY c.created_at ASC
        ");
        $st->execute([':s'=>$status]);
        return $st->fetchAll();
    }

    public function listPending(): array   { return $this->listByStatus('en_attente'); }
    public function listAccepted(): array  { return $this->listByStatus('accepte'); }
    public function listCancelled(): array { return $this->listByStatus('annule'); }

    /** Historique d’un client (tous statuts) */
    public function listByUser(int $userId, ?string $status = null): array {
        $base = "
            SELECT c.id, c.user_id, c.produit_id, c.nombre_produits, c.status, c.created_at, c.updated_at,
                   p.nom AS produit_nom, p.prix, p.image_url
            FROM commandes c
            JOIN produits p ON p.id = c.produit_id
            WHERE c.user_id=:uid
        ";
        $params = [':uid'=>$userId];

        if ($status !== null) {
            $allowed = ['en_attente','accepte','annule'];
            if (!in_array($status, $allowed, true)) throw new InvalidArgumentException("Statut invalide.");
            $base .= " AND c.status=:s";
            $params[':s'] = $status;
        }

        $base .= " ORDER BY c.id DESC";
        $st = $this->pdo->prepare($base);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Compteurs globaux par statut (badges onglets) */
    public function countByStatus(): array {
        $out = ['en_attente'=>0, 'accepte'=>0, 'annule'=>0];
        $st  = $this->pdo->query("SELECT status, COUNT(*) AS c FROM commandes GROUP BY status");
        foreach ($st->fetchAll() as $r) {
            $out[$r['status']] = (int)$r['c'];
        }
        return $out;
    }

    /** Compteur des lignes en_attente d’un client (badge panier) */
    public function countPendingByUser(int $userId): int {
        $st = $this->pdo->prepare("SELECT COUNT(*) AS c FROM commandes WHERE user_id=:uid AND status='en_attente'");
        $st->execute([':uid'=>$userId]);
        $row = $st->fetch();
        return (int)($row['c'] ?? 0);
    }

    /* ===================== UTILITAIRES ===================== */

    /** Récupérer une commande */
    public function get(int $id): ?array {
        $st = $this->pdo->prepare("SELECT * FROM commandes WHERE id=:id");
        $st->execute([':id'=>$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    /** Supprimer définitivement (admin/debug) */
    public function hardDelete(int $id): void {
        $st = $this->pdo->prepare("DELETE FROM commandes WHERE id=:id");
        $st->execute([':id'=>$id]);
    }
}

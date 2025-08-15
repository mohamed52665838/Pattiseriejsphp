<?php
require_once __DIR__ . '/../../config/config.php';


class ProduitController{
    private $pdo;

    public function __construct() {
        $this->pdo = Config::getConnexion();
    }

    /* ================= LECTURE ================= */

    /** Tous les produits */
    public function getProduits() {
        try {
            return $this->pdo->query("SELECT * FROM produits ORDER BY id DESC");
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    /** Tri simple par nom (asc|desc) */
    public function getProduitsTri($sort = null) {
        try {
            if ($sort === 'asc') {
                $sql = "SELECT * FROM produits ORDER BY nom ASC";
            } elseif ($sort === 'desc') {
                $sql = "SELECT * FROM produits ORDER BY nom DESC";
            } else {
                $sql = "SELECT * FROM produits ORDER BY id DESC";
            }
            return $this->pdo->query($sql);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    /** Trouver un produit par ID */
    public function find($id) {
        try {
            $st = $this->pdo->prepare("SELECT * FROM produits WHERE id = :id");
            $st->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $st->execute();
            return $st->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    /** Recherche par nom */
    public function searchByName($nomProduit) {
        try {
            $sql = "SELECT * FROM produits 
                    WHERE nom LIKE :q
                    ORDER BY nom ASC";
            $st = $this->pdo->prepare($sql);
            $st->execute([':q' => "%$nomProduit%"]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    /* ================= ÉCRITURE ================= */

    /** Ajouter un produit */
    public function add($produit) {
        try {
            $st = $this->pdo->prepare("
                INSERT INTO produits (nom, description, prix, nombre_produits, image_url)
                VALUES (:nom, :description, :prix, :nombre_produits, :image_url)
            ");
            $st->bindValue(':nom', $produit->getNom());
            $st->bindValue(':description', $produit->getDescription());
            $st->bindValue(':prix', $produit->getPrix());
            $st->bindValue(':nombre_produits', $produit->getNombreProduits(), PDO::PARAM_INT);
            $st->bindValue(':image_url', $produit->getImageUrl());
            $st->execute();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    /** Mettre à jour un produit */
    public function update($produit, $id) {
        try {
            $sql = "UPDATE produits 
                    SET nom = :nom, description = :description, prix = :prix, 
                        nombre_produits = :nombre_produits, image_url = :image_url
                    WHERE id = :id";
            $st = $this->pdo->prepare($sql);
            $st->execute([
                ':nom' => $produit->getNom(),
                ':description' => $produit->getDescription(),
                ':prix' => $produit->getPrix(),
                ':nombre_produits' => $produit->getNombreProduits(),
                ':image_url' => $produit->getImageUrl(),
                ':id' => (int)$id
            ]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    /** Supprimer un produit */
    public function delete($id) {
        try {
            $st = $this->pdo->prepare("DELETE FROM produits WHERE id = :id");
            $st->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $st->execute();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    /* ================= STATISTIQUES ================= */

    /** Nombre total de produits */
    public function countAll(): int {
        try {
            $st = $this->pdo->query("SELECT COUNT(*) AS c FROM produits");
            $row = $st->fetch(PDO::FETCH_ASSOC);
            return (int)$row['c'];
        } catch (Exception $e) {
            throw $e;
        }
    }

    /** Produits avec stock faible (exemple: moins de 5) */
    public function getLowStock($limit = 5) {
        try {
            $st = $this->pdo->prepare("SELECT * FROM produits WHERE nombre_produits <= :limit ORDER BY nombre_produits ASC");
            $st->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $st->execute();
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            throw $e;
        }
    }

    // À mettre dans ProduitsController
public function getLatest(int $limit = 5): array {
    try {
        $limit = max(1, (int)$limit); // sécurité
        $sql = "SELECT id, nom, description, prix, nombre_produits, image_url 
                FROM produits 
                ORDER BY id DESC 
                LIMIT $limit";
        $st = $this->pdo->query($sql);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        throw $e;
    }
}

}
?>

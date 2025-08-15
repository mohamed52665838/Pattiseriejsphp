<?php
require_once __DIR__ . '/../../config/config.php';

class Commande
{
    // --- Champs (matchent la table `commandes`)
    private $id;
    private $user_id;
    private $produit_id;
    private $nombre_produits = 0;
    private $status = 'en_attente'; // ENUM('en_attente','accepte','annule')


    // --- Constantes de statut pour éviter les fautes de frappe
    const STATUS_EN_ATTENTE = 'en_attente';
    const STATUS_ACCEPTE    = 'accepte';
    const STATUS_ANNULE     = 'annule';


    public function __construct($user_id, $produit_id, $nombre_produits = 1, $status = self::STATUS_EN_ATTENTE)
    {
        $this->setUserId($user_id);
        $this->setProduitId($produit_id);
        $this->setNombreProduits($nombre_produits);
        $this->setStatus($status);
    }

    // ========= Getters =========
    public function getId()             { return $this->id; }
    public function getUserId()         { return $this->user_id; }
    public function getProduitId()      { return $this->produit_id; }
    public function getNombreProduits() { return $this->nombre_produits; }
    public function getStatus()         { return $this->status; }

    // ========= Setters =========
    public function setId($id)                    { $this->id = $id !== null ? (int)$id : null; }
    public function setUserId($user_id)           { $this->user_id = (int)$user_id; }
    public function setProduitId($produit_id)     { $this->produit_id = (int)$produit_id; }
    public function setNombreProduits($qty)       { $this->nombre_produits = max(0, (int)$qty); }

    public function setStatus($status)
    {
        $s = strtolower(trim((string)$status));
        $allowed = [self::STATUS_EN_ATTENTE, self::STATUS_ACCEPTE, self::STATUS_ANNULE];
        $this->status = in_array($s, $allowed, true) ? $s : self::STATUS_EN_ATTENTE;
    }


  
  
}

<?php
require_once __DIR__ . '/../../config/config.php';

class Produit {
    private $id;
    private $nom;
    private $description;
    private $prix;
    private $nombre_produits;
    private $image_url;
   

    public function __construct($nom, $description, $prix, $nombre_produits, $image_url) {
        $this->nom = $nom;
        $this->description = $description;
        $this->prix = $prix;
        $this->nombre_produits = $nombre_produits;
        $this->image_url = $image_url;
    }

    // --- Getters ---
    public function getId() {
        return $this->id;
    }

    public function getNom() {
        return $this->nom;
    }

    public function getDescription() {
        return $this->description;
    }

    public function getPrix() {
        return $this->prix;
    }

    public function getNombreProduits() {
        return $this->nombre_produits;
    }

    public function getImageUrl() {
        return $this->image_url;
    }


    // --- Setters ---
    public function setNom($nom) {
        $this->nom = $nom;
    }

    public function setDescription($description) {
        $this->description = $description;
    }

    public function setPrix($prix) {
        $this->prix = $prix;
    }

    public function setNombreProduits($nombre_produits) {
        $this->nombre_produits = $nombre_produits;
    }

    public function setImageUrl($image_url) {
        $this->image_url = $image_url;
    }


}
?>

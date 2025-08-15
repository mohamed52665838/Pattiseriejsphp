<?php
require_once __DIR__ . '/../../config/config.php';

class User {
    private $nom;
    private $prenom;
    private $email;
    private $role = 'client';
    private $password;

    // ✅ même ordre que dans new User($nom,$prenom,$email,$role,$password)
    public function __construct($nom, $prenom, $email, $role, $password) {
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->email = $email;
        $this->role = $role ?: 'client';
        $this->password = $password;
    }

    public function getNom(){ return $this->nom; }
    public function getPrenom(){ return $this->prenom; }
    public function getEmail(){ return $this->email; }
    public function getRole(){ return $this->role; }
    public function getPassword(){ return $this->password; }

    public function setNom($v){ $this->nom = $v; }
    public function setPrenom($v){ $this->prenom = $v; }
    public function setEmail($v){ $this->email = $v; }
    public function setRole($v){ $this->role = $v; }
    public function setPassword($v){ $this->password = $v; }
}


?>
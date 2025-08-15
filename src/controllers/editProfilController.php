<?php
session_start();
// Refuser l'accès en GET : on redirige vers la vue d'édition
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: /PATISSERIEV/src/views/front/login/edit.php");
  exit();
}

if (!isset($_SESSION['user'])) {
  header("Location: /PATISSERIEV/src/views/front/login/index.php");
  exit();
}

require_once __DIR__ . '/userController.php';
require_once __DIR__ . '/../models/User.php'; // adapte le chemin si besoin

try {
  $uid = (int)($_POST['id'] ?? 0);
  if ($uid <= 0 || $uid !== (int)$_SESSION['user']['id']) {
    throw new Exception("Requête invalide.");
  }

  $nom    = trim($_POST['nom'] ?? '');
  $prenom = trim($_POST['prenom'] ?? '');
  $email  = trim($_POST['email'] ?? '');
  $role   = strtolower($_SESSION['user']['role'] ?? 'client'); // on ne fait PAS confiance au POST
  $pass   = (string)($_POST['password'] ?? '');
  $conf   = (string)($_POST['confirm_password'] ?? '');

  // Validations
  $errors = [];
  if (mb_strlen($nom) < 4)    $errors[] = "Le nom doit contenir au moins 4 caractères.";
  if (mb_strlen($prenom) < 4) $errors[] = "Le prénom doit contenir au moins 4 caractères.";
  if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with(strtolower($email), '@gmail.com')) {
    $errors[] = "Veuillez renseigner un email Gmail valide.";
  }
  if ($pass !== '') {
    if (mb_strlen($pass) < 8)  $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    if ($pass !== $conf)       $errors[] = "Les mots de passe ne correspondent pas.";
  }
  if (!empty($errors)) {
    throw new Exception(implode(' ', $errors));
  }

  // Construire l'objet User (⚠️ même ordre que le constructeur)
  // __construct($nom, $prenom, $email, $role, $password)
  $user = new User($nom, $prenom, $email, $role, $pass);

  $ctl = new UserController();
  $ctl->update($user, $uid); // gère l'update avec ou sans mot de passe

  // Si on arrive là, succès → MAJ session (pour la navbar etc.)
  $_SESSION['user']['nom']    = $nom;
  $_SESSION['user']['prenom'] = $prenom;
  $_SESSION['user']['email']  = $email;
  // $_SESSION['user']['role'] ne change pas ici

  header("Location: /PATISSERIEV/src/views/front/login/edit.php?success=" . urlencode("Profil mis à jour avec succès."));
  exit();

} catch (PDOException $e) {
  if ((string)$e->getCode() === '23000') {
    // email déjà utilisé par un autre compte
    $msg = "Cet email est déjà utilisé.";
  } else {
    $msg = "Erreur système : " . $e->getMessage();
  }
  header("Location: /PATISSERIEV/src/views/front/login/edit.php?error=" . urlencode($msg));
  exit();

} catch (Exception $e) {
  header("Location: /PATISSERIEV/src/views/front/login/edit.php?error=" . urlencode($e->getMessage()));
  exit();
}

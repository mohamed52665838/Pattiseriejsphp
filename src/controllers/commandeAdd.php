<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: /PATISSERIEV/src/views/front/login/index.php?error=" . urlencode("Veuillez vous connecter."));
    exit();
}
$user = $_SESSION['user'];
if (strtolower($user['role']) !== 'client') {
    header("Location: /PATISSERIEV/src/views/front/home/index.php?error=" . urlencode("Action réservée aux clients."));
    exit();
}

require_once __DIR__ . '/commandeController.php';

try {
    $produitId = (int)($_POST['produit_id'] ?? 0);
    $qty       = (int)($_POST['qty'] ?? 1);
    if ($produitId <= 0) throw new Exception("Produit invalide.");

    $ctl = new CommandeController();
    $ctl->addOrIncrement((int)$user['id'], $produitId, $qty);

    header("Location: /PATISSERIEV/src/views/front/home/index.php?success=" . urlencode("Produit ajouté au panier."));
    exit();
} catch (Exception $e) {
    header("Location: /PATISSERIEV/src/views/front/home/index.php?error=" . urlencode($e->getMessage()));
    exit();
}

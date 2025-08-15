<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: /PATISSERIEV/src/views/front/login/index.php");
    exit();
}

require_once __DIR__ . '/commandeController.php';

$me   = $_SESSION['user'];
$role = strtolower($me['role'] ?? 'client');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Méthode invalide.");
    }

    $id = (int)($_POST['commande_id'] ?? 0);
    if ($id <= 0) {
        throw new Exception("Commande invalide.");
    }

    $ctl = new CommandeController();

    // Préparateur/Admin annule n'importe quelle commande "en_attente"
    if (in_array($role, ['preparateur', 'admin'], true)) {
        $ctl->cancelByPreparateur($id);
        $to = "/PATISSERIEV/src/views/back/organisateur/commandes.php"
            . "?status=annule&success=" . urlencode("Commande #$id annulée.");
    } else {
        // Client ne peut annuler QUE ses commandes "en_attente"
        $ctl->cancelByUser($id, (int)$me['id']);
        $to = "/PATISSERIEV/src/views/front/commandes/mes_commandes.php"
            . "?status=annule&success=" . urlencode("Commande annulée.");
    }

    header("Location: $to");
    exit();

} catch (Exception $e) {
    // Redirection d'erreur cohérente avec le rôle + status=annule
    if (in_array($role, ['preparateur', 'admin'], true)) {
        $err = "/PATISSERIEV/src/views/back/organisateur/commandes.php"
             . "?status=annule&error=" . urlencode($e->getMessage());
    } else {
        $err = "/PATISSERIEV/src/views/front/commandes/mes_commandes.php"
             . "?status=annule&error=" . urlencode($e->getMessage());
    }
    header("Location: $err");
    exit();
}

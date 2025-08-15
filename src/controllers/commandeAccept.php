<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /PATISSERIEV/src/views/back/organisateur/commandes.php");
    exit();
}

require_once __DIR__ . '/../../config/config.php';
$pdo = Config::getConnexion();

$id = (int)($_POST['commande_id'] ?? 0);
if ($id <= 0) {
    header("Location: /PATISSERIEV/src/views/back/organisateur/commandes.php?error=" . urlencode("Commande invalide."));
    exit();
}

try {
    $pdo->beginTransaction();

    // Verrouiller la commande + récupérer infos
    $st = $pdo->prepare("SELECT status, produit_id, nombre_produits FROM commandes WHERE id=:id FOR UPDATE");
    $st->execute([':id'=>$id]);
    $cmd = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cmd) { throw new Exception("Commande introuvable."); }
    if ($cmd['status'] !== 'en_attente') { throw new Exception("La commande n'est plus en attente."); }

    // Décrément stock (facultatif mais recommandé)
    $st2 = $pdo->prepare("UPDATE produits SET nombre_produits = nombre_produits - :q WHERE id=:pid AND nombre_produits >= :q");
    $st2->execute([':q'=>(int)$cmd['nombre_produits'], ':pid'=>(int)$cmd['produit_id']]);
    if ($st2->rowCount() === 0) { throw new Exception("Stock insuffisant pour accepter."); }

    // Accepter
    $st3 = $pdo->prepare("UPDATE commandes SET status='accepte' WHERE id=:id");
    $st3->execute([':id'=>$id]);

    $pdo->commit();
    header("Location: /PATISSERIEV/src/views/back/organisateur/commandes.php?status=accepte&success=" . urlencode("Commande #$id acceptée."));
    exit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    header("Location: /PATISSERIEV/src/views/back/organisateur/commandes.php?status=en_attente&error=" . urlencode($e->getMessage()));
    exit();
}

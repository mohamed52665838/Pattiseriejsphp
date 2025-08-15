<?php
require_once '../../../controllers/produitController.php';
require_once '../../../models/Produit.php';


$ctl = new ProduitController();
$editProduit = null;

/* ---- MODE ÉDITION ---- */
if (isset($_GET['id'])) {
    $editProduit = $ctl->find((int)$_GET['id']);
    if (!$editProduit) {
        header('Location: indexProduits.php?msg=' . urlencode("Produit introuvable."));
        exit;
    }
}

/* ---- FONCTION UPLOAD ---- */
function handle_produit_image_upload(?array $file, ?string $oldPath = null): ?string {
    if (!$file || empty($file['name'])) {
        return null;
    }
    if (!empty($file['error']) && $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Erreur d’upload (code {$file['error']}).");
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException("Fichier trop volumineux (max 2 Mo).");
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']) ?: '';
    $map   = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];
    $ext = array_search($mime, $map, true);
    if ($ext === false) {
        throw new RuntimeException("Format non supporté. Formats autorisés: jpg, jpeg, png, webp.");
    }
    $fsDir   = __DIR__ . '/../../../public/uploads/produits';
$webBase = '/uploads/produits';
    if (!is_dir($fsDir)) {
        mkdir($fsDir, 0775, true);
    }
    $basename = bin2hex(random_bytes(8)) . '_' . time();
    $filename = $basename . '.' . $ext;
    $fsPath = $fsDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $fsPath)) {
        throw new RuntimeException("Échec du déplacement du fichier.");
    }
    if ($oldPath) {
        $oldFs = __DIR__ . '/../../../' . ltrim($oldPath, '/');
        if (is_file($oldFs)) { @unlink($oldFs); }
    }
    return $webBase . '/' . $filename;
}

/* ---- SUBMIT ---- */
try {
    if (!empty($_POST['action']) && $_POST['action'] === 'add') {
        $uploadedPath = null;
        if (!empty($_FILES['image_file']['name'])) {
            $uploadedPath = handle_produit_image_upload($_FILES['image_file']);
        }
        $imagePath = $uploadedPath ?: '';
        $p = new Produit($_POST['nom'], $_POST['description'], $_POST['prix'], $_POST['nombre_produits'], $imagePath);
        $ctl->add($p);
        header('Location: indexProduits.php?msg=' . urlencode("🍩 Produit ajouté avec succès."));
        exit;
    }

    if (!empty($_POST['action']) && $_POST['action'] === 'update') {
        $uploadedPath = null;
        if (!empty($_FILES['image_file']['name'])) {
            $uploadedPath = handle_produit_image_upload($_FILES['image_file'], $editProduit['image_url'] ?? null);
        }
        $imagePath = $uploadedPath ?: ($editProduit['image_url'] ?? '');
        $p = new Produit($_POST['nom'], $_POST['description'], $_POST['prix'], $_POST['nombre_produits'], $imagePath);
        $ctl->update($p, (int)$_POST['id']);
        header('Location: indexProduits.php?msg=' . urlencode("🍪 Produit mis à jour."));
        exit;
    }
} catch (Throwable $ex) {
    $errorMsg = $ex->getMessage();
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title><?= $editProduit ? 'Modifier un produit' : 'Ajouter un produit' ?> — Douceurs & Délices</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root {
      --rose-pastel: #f8d7da;
      --chocolat: #5c4033;
      --creme: #fff8e7;
      --rose-fonce: #e5989b;
    }
    body {
      background: radial-gradient(circle at top left, var(--rose-pastel), var(--creme));
      font-family: 'Segoe UI', sans-serif;
    }
    .navbar {
      background: linear-gradient(90deg, var(--rose-fonce), var(--chocolat));
    }
    .navbar-brand {
      color: white !important;
      font-weight: bold;
      display: flex;
      align-items: center;
      gap: .5rem;
    }
    .badge-soft {
      background: rgba(255,255,255,.2);
      color: #fff;
      padding: .3rem .6rem;
      border-radius: 20px;
    }
    .card {
      border-radius: 15px;
      border: 1px solid rgba(92,64,51,.15);
      box-shadow: 0 6px 15px rgba(92,64,51,.1);
    }
    .card-header {
      background: linear-gradient(135deg, var(--rose-pastel), var(--rose-fonce));
      color: var(--chocolat);
      font-size: 1.3rem;
      font-weight: bold;
      text-align: center;
    }
    .btn-primary {
      background: linear-gradient(135deg, var(--rose-fonce), var(--chocolat));
      border: none;
      border-radius: 25px;
      font-weight: bold;
    }
    .btn-primary:hover {
      opacity: 0.9;
    }
    .form-control, .form-select {
      border-radius: 12px;
      border: 1px solid var(--rose-fonce);
    }
    label {
      font-weight: 500;
      color: var(--chocolat);
    }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="../dashboard/index.php">
      <i class="bi bi-cupcake"></i> Douceurs & Délices
      <span class="badge-soft">Gestion Produits</span>
    </a>
    <div class="ms-auto">
      <a href="indexProduits.php" class="btn btn-light btn-sm">
        <i class="bi bi-arrow-left"></i> Retour
      </a>
    </div>
  </div>
</nav>

<div class="container py-5">
  <?php if (!empty($errorMsg)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div>
  <?php endif; ?>

  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-header">
          <?= $editProduit ? 'Modifier un produit' : 'Ajouter un produit' ?> <i class="bi bi-bag-plus"></i>
        </div>
        <div class="card-body p-4">

       <form id="produitForm" method="post" enctype="multipart/form-data" novalidate>
  <?php if ($editProduit): ?>
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id" value="<?= (int)$editProduit['id'] ?>">
  <?php else: ?>
    <input type="hidden" name="action" value="add">
  <?php endif; ?>

  <!-- Nom -->
  <div class="mb-3">
    <label class="form-label"><i class="bi bi-tag-fill"></i> Nom</label>
    <input name="nom" id="nom" class="form-control" required value="<?= htmlspecialchars($editProduit['nom'] ?? '') ?>">
    <div class="invalid-feedback">Le nom doit contenir plus de 4 caractères.</div>
  </div>

  <!-- Description -->
  <div class="mb-3">
    <label class="form-label"><i class="bi bi-card-text"></i> Description</label>
    <textarea name="description" id="description" class="form-control" rows="3" required><?= htmlspecialchars($editProduit['description'] ?? '') ?></textarea>
    <div class="invalid-feedback">La description doit contenir plus de 10 caractères.</div>
  </div>

  <!-- Prix -->
  <div class="mb-3">
    <label class="form-label"><i class="bi bi-currency-euro"></i> Prix (€)</label>
    <input type="number" step="0.01" min="0" id="prix" name="prix" class="form-control" required value="<?= htmlspecialchars($editProduit['prix'] ?? '') ?>">
    <div class="invalid-feedback">Le prix doit être supérieur à 0.</div>
  </div>

  <!-- Stock -->
  <div class="mb-3">
    <label class="form-label"><i class="bi bi-box-seam"></i> Stock</label>
    <input type="number" min="0" id="stock" name="nombre_produits" class="form-control" required value="<?= htmlspecialchars($editProduit['nombre_produits'] ?? '') ?>">
    <div class="invalid-feedback">Le stock doit être supérieur à 0.</div>
  </div>

  <!-- Image -->
  <div class="mb-3">
    <label class="form-label"><i class="bi bi-image-fill"></i> Image</label>
    <input type="file" name="image_file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
    <div class="form-text">Max 2 Mo, JPG/PNG/WebP</div>
    <?php if (!empty($editProduit['image_url'])): ?>
      <p class="mt-2">Image actuelle:</p>
      <img src="/<?= htmlspecialchars($editProduit['image_url']) ?>" style="max-width:150px;border-radius:8px;">
    <?php endif; ?>
  </div>

  <div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary flex-grow-1">
      <?= $editProduit ? '💾 Enregistrer' : '➕ Ajouter' ?>
    </button>
    <a href="indexProduits.php" class="btn btn-outline-secondary flex-grow-1">↩ Retour</a>
  </div>
</form>


        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.getElementById('produitForm').addEventListener('submit', function(e) {
    let valid = true;

    const nom = document.getElementById('nom');
    if (nom.value.trim().length <= 4) {
        nom.classList.add('is-invalid');
        valid = false;
    } else {
        nom.classList.remove('is-invalid');
    }

    const desc = document.getElementById('description');
    if (desc.value.trim().length <= 10) {
        desc.classList.add('is-invalid');
        valid = false;
    } else {
        desc.classList.remove('is-invalid');
    }

    const prix = document.getElementById('prix');
    if (parseFloat(prix.value) <= 0 || prix.value.trim() === "") {
        prix.classList.add('is-invalid');
        valid = false;
    } else {
        prix.classList.remove('is-invalid');
    }

    const stock = document.getElementById('stock');
    if (parseInt(stock.value) <= 0 || stock.value.trim() === "") {
        stock.classList.add('is-invalid');
        valid = false;
    } else {
        stock.classList.remove('is-invalid');
    }

    if (!valid) {
        e.preventDefault();
        e.stopPropagation();
    }
});
</script>

</body>
</html>

<?php
require_once '../../../models/Produit.php';
require_once '../../../controllers/produitController.php';

$ctl = new ProduitController();

// ---- DELETE ----
if (isset($_GET['delete'])) {
    $ctl->delete((int)$_GET['delete']);
    header('Location: indexProduits.php?msg=' . urlencode('Produit supprimé.'));
    exit;
}

// ---- Filtres ----
$q   = trim($_GET['q'] ?? '');
$tri = $_GET['tri'] ?? '';
$msg = $_GET['msg'] ?? '';

if ($q !== '') {
    $produits = $ctl->searchByName($q);
} else {
    $stmt  = $ctl->getProduitsTri($tri);
    $produits = $stmt instanceof PDOStatement ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
}

// ---- Fonction de surlignage ----
function highlight($text, $search) {
    if ($search === '') {
        return htmlspecialchars($text);
    }
    return preg_replace(
        '/(' . preg_quote($search, '/') . ')/i',
        '<mark style="background-color: yellow;">$1</mark>',
        htmlspecialchars($text)
    );
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Gestion des Produits — Douceurs & Délices</title>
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
    background: radial-gradient(circle at 20% 20%, var(--rose-pastel), var(--creme));
    font-family: 'Segoe UI', sans-serif;
  }
  .navbar {
    background: linear-gradient(90deg, var(--rose-fonce), var(--chocolat));
  }
  .navbar-brand {
    color: #fff !important; font-weight: bold;
    display: inline-flex; gap: .6rem; align-items: center;
  }
  .badge-soft {
    background: rgba(255,255,255,.15); color: #fff;
    border-radius: 999px; padding: .25rem .6rem;
  }
  .card-elev {
    border: 1px solid rgba(92,64,51,.15);
    border-radius: 14px;
    box-shadow: 0 8px 18px rgba(92,64,51,.1);
    background: white;
  }
  .btn-gradient {
    background: linear-gradient(90deg, var(--rose-fonce), var(--chocolat));
    color: #fff; border: none;
  }
  .btn-gradient:hover { opacity: .95; color: #fff; }
  .table thead { background: var(--rose-fonce); color: white; }
  .table tbody tr:hover { background: rgba(229,152,155,.08); }
  .empty {
    border: 2px dashed rgba(229,152,155,.4);
    padding: 2rem; border-radius: 14px; text-align: center; background: #fff;
  }
  .product-img {
    width: 60px; height: 60px; object-fit: cover; border-radius: 8px;
    border: 1px solid rgba(0,0,0,0.05);
  }
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="../dashboard/index.php">
      <i class="bi bi-cupcake"></i> Douceurs & Délices
      <span class="badge-soft">Produits</span>
    </a>
    <div class="ms-auto d-flex gap-2">
      <a href="addProduits.php" class="btn btn-light btn-sm">
        <i class="bi bi-plus-circle"></i> Ajouter un produit
      </a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <?php if ($msg): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Filtres -->
  <div class="card card-elev p-3 mb-3">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label fw-semibold">Recherche</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search-heart"></i></span>
          <input type="text" name="q" class="form-control" placeholder="Nom du produit"
                 value="<?= htmlspecialchars($q) ?>">
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Tri par nom</label>
        <select name="tri" class="form-select">
          <option value="">Par défaut</option>
          <option value="asc"  <?= $tri==='asc'?'selected':''; ?>>A → Z</option>
          <option value="desc" <?= $tri==='desc'?'selected':''; ?>>Z → A</option>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-gradient flex-grow-1">
          <i class="bi bi-funnel"></i> Appliquer
        </button>
        <a href="indexProduits.php" class="btn btn-outline-secondary flex-grow-1">
          <i class="bi bi-arrow-repeat"></i> Réinitialiser
        </a>
      </div>
    </form>
  </div>

  <!-- Tableau -->
  <div class="card card-elev p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>ID</th>
            <th>Image</th>
            <th>Nom</th>
            <th>Description</th>
            <th>Prix</th>
            <th>Stock</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!empty($produits)): ?>
          <?php foreach ($produits as $p): ?>
            <tr>
              <td class="fw-semibold">#<?= (int)$p['id'] ?></td>
              <td>
                <?php if (!empty($p['image_url'])): ?>
                  <img src="/patisserieV/src/public/<?= htmlspecialchars($p['image_url']) ?>" class="product-img">
                <?php else: ?>
                  <span class="text-muted"><i class="bi bi-image"></i> Aucun</span>
                <?php endif; ?>
              </td>
              <td><?= highlight($p['nom'], $q) ?></td>
              <td>
                  <?= highlight(substr($p['description'], 0, 40), $q) ?>
                  <?= strlen($p['description']) > 40 ? '...' : '' ?>
              </td>
              <td><?= number_format($p['prix'], 2, ',', ' ') ?> €</td>
              <td><?= (int)$p['nombre_produits'] ?></td>
              <td class="text-center">
                <div class="btn-group btn-group-sm" role="group">
                  <a href="addProduits.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline-primary" title="Modifier">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <a href="indexProduits.php?delete=<?= (int)$p['id'] ?>"
                     onclick="return confirm('Supprimer ce produit ?')" 
                     class="btn btn-outline-danger" title="Supprimer">
                    <i class="bi bi-trash"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7">
              <div class="empty">
                <div class="mb-2"><i class="bi bi-cup-hot fs-3 text-secondary"></i></div>
                <div class="fw-semibold">Aucun produit trouvé</div>
                <div class="text-secondary small">Essayez un autre nom ou réinitialisez la recherche.</div>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

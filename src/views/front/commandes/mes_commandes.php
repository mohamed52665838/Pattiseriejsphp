<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: /PATISSERIEV/src/views/front/login/index.php"); exit();
}
$user = $_SESSION['user'];

require_once __DIR__ . '/../../../controllers/commandeController.php';
$ctl = new CommandeController();
$rows = $ctl->listByUser((int)$user['id']); // tableau de commandes

$success = $_GET['success'] ?? '';
$error   = $_GET['error'] ?? '';

// Pré-calculs
$orders = is_array($rows) ? $rows : [];
$counts = ['en_attente'=>0,'accepte'=>0,'annule'=>0];
$totalPending = 0.0; $totalAccepted = 0.0;

foreach ($orders as $r) {
  $status = strtolower($r['status'] ?? '');
  $counts[$status] = ($counts[$status] ?? 0) + 1;
  $lineTotal = (float)$r['prix'] * (int)$r['nombre_produits'];
  if ($status === 'en_attente') $totalPending += $lineTotal;
  if ($status === 'accepte')    $totalAccepted += $lineTotal;
}
$totalOrders = count($orders);
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Mes commandes — Douceurs & Délices</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    :root{ --rose-pastel:#f8e6e9; --chocolat:#3d2a1d; --creme:#fffaf3; --rose-fonce:#d4a5a9; --gold:#c9a86e; --gold-light:#e3cda5; }
    body{ font-family:'Poppins',sans-serif; background:linear-gradient(135deg,var(--rose-pastel),var(--creme)); color:var(--chocolat); }
    .navbar{ background:linear-gradient(90deg,var(--chocolat),#5e4533); box-shadow:0 4px 20px rgba(0,0,0,.15); }
    .navbar-brand{ font-weight:800; color:#fff!important; display:flex; gap:.6rem; align-items:center; }
    .navbar-brand i{ color:var(--gold-light); }
    a, .btn-link{ color:var(--chocolat); }

    /* En-tête */
    .page-head{
      background: linear-gradient(135deg, rgba(255,255,255,.65), rgba(255,255,255,.35));
      border:1px solid rgba(0,0,0,.05);
      border-radius:18px; padding:18px 20px; backdrop-filter: blur(6px);
    }
    .breadcrumb-small{ color:#7a6a5e; font-size:.95rem; }

    /* Cards stats */
    .stat-card{
      border:none; border-radius:16px; background:#fff; 
      box-shadow:0 8px 24px rgba(0,0,0,.06); overflow:hidden;
      border-left:5px solid var(--gold);
    }
    .stat-card .icon{
      width:40px; height:40px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center;
      background: rgba(201,168,110,.12); color:#7a5b1f;
    }
    .muted{ color:#7d7d7d; font-size:.95rem; }

    /* Filtres + recherche */
    .toolbar{
      background:#fff; border:1px solid rgba(0,0,0,.06); border-radius:14px; padding:10px 12px;
      box-shadow:0 8px 22px rgba(0,0,0,.05);
    }
    .filter-pill{
      border-radius:999px; border:1px solid rgba(0,0,0,.08); background:#fff; color:var(--chocolat);
      padding:.4rem .9rem; font-weight:600;
    }
    .filter-pill.active{ background:var(--gold); color:#fff; border-color:transparent; }
    .search-input{
      border-radius:999px; border:1px solid rgba(0,0,0,.12);
    }
    .search-input:focus{ box-shadow:0 0 0 .25rem rgba(201,168,110,.25); border-color:var(--gold); }

    /* Table */
    .card-table{ border:none; border-radius:18px; overflow:hidden; box-shadow:0 10px 28px rgba(0,0,0,.06); }
    .table thead th{
      background:var(--creme); border-bottom:1px solid rgba(0,0,0,.06); color:var(--chocolat);
    }
    .table tbody tr:hover{ background:rgba(201,168,110,.06); }
    .prod-img{ width:64px; height:64px; object-fit:cover; border-radius:10px; }
    .small-muted{ color:#8a8a8a; font-size:.9rem; }

    /* Badges statut */
    .badge-wait{ background: rgba(0,0,0,.15); color:#333; }
    .badge-accept{ background: rgba(46,204,113,.2); color:#2e7d32; }
    .badge-cancel{ background: rgba(231,76,60,.18); color:#b32020; }

    /* Boutons */
    .btn-choco{ background:var(--chocolat); color:#fff; border:none; }
    .btn-choco:hover{ filter:brightness(.95); }
    .btn-outline-choco{ border-color:var(--chocolat); color:var(--chocolat); }
    .btn-outline-choco:hover{ background:var(--chocolat); color:#fff; }

    .empty{
      background:#fff; border:1px dashed rgba(0,0,0,.15); border-radius:18px; padding:50px; text-align:center;
      box-shadow:0 8px 24px rgba(0,0,0,.04);
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand" href="/PATISSERIEV/src/views/front/home/index.php">
      <i class="bi bi-cupcake"></i> Douceurs & Délices
    </a>
    <div class="ms-auto">
      <a href="/PATISSERIEV/src/views/front/home/index.php" class="btn btn-outline-light btn-sm">
        <i class="bi bi-house-door"></i> Accueil
      </a>
    </div>
  </div>
</nav>

<div class="container py-4">

  <!-- En-tête + actions -->
  <div class="d-flex align-items-center justify-content-between page-head mb-4">
    <div>
      <div class="breadcrumb-small"><i class="bi bi-bag"></i> Espace client / <strong>Mes commandes</strong></div>
      <h1 class="h4 m-0">Mes commandes</h1>
    </div>
    <div class="d-flex gap-2">
      <a href="/PATISSERIEV/src/views/front/home/index.php" class="btn btn-outline-choco btn-sm">
        ← Continuer mes achats
      </a>
      <button class="btn btn-choco btn-sm" onclick="window.print()">
        <i class="bi bi-printer"></i> Imprimer
      </button>
    </div>
  </div>

  <!-- Flash -->
  <?php if ($success): ?>
    <div class="alert alert-success shadow-sm"><i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-danger shadow-sm"><i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <!-- Stats -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="card stat-card p-3">
        <div class="d-flex align-items-center gap-3">
          <div class="icon"><i class="bi bi-list-check"></i></div>
          <div>
            <div class="muted">Total commandes</div>
            <div class="h5 m-0"><?= (int)$totalOrders ?></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card stat-card p-3">
        <div class="d-flex align-items-center gap-3">
          <div class="icon"><i class="bi bi-hourglass-split"></i></div>
          <div>
            <div class="muted">En attente</div>
            <div class="h5 m-0"><?= (int)$counts['en_attente'] ?> —
              <span class="small muted"><?= number_format($totalPending, 2, ',', ' ') ?> €</span>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card stat-card p-3">
        <div class="d-flex align-items-center gap-3">
          <div class="icon"><i class="bi bi-check2-circle"></i></div>
          <div>
            <div class="muted">Acceptées</div>
            <div class="h5 m-0"><?= (int)$counts['accepte'] ?> —
              <span class="small muted"><?= number_format($totalAccepted, 2, ',', ' ') ?> €</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Toolbar: filtres + recherche -->
  <div class="toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div class="btn-group" role="group" aria-label="Filtres statut">
      <button class="filter-pill active" data-filter="all">
        <i class="bi bi-ui-checks-grid"></i> Tous (<?= (int)$totalOrders ?>)
      </button>
      <button class="filter-pill" data-filter="en_attente">
        <i class="bi bi-hourglass"></i> En attente (<?= (int)$counts['en_attente'] ?>)
      </button>
      <button class="filter-pill" data-filter="accepte">
        <i class="bi bi-check2"></i> Acceptées (<?= (int)$counts['accepte'] ?>)
      </button>
      <button class="filter-pill" data-filter="annule">
        <i class="bi bi-x-circle"></i> Annulées (<?= (int)$counts['annule'] ?>)
      </button>
    </div>

    <div class="d-flex align-items-center gap-2">
      <div class="input-group">
        <span class="input-group-text" style="border-radius:999px 0 0 999px;"><i class="bi bi-search"></i></span>
        <input type="text" id="search" class="form-control search-input" placeholder="Rechercher un produit...">
      </div>
    </div>
  </div>

  <!-- Table -->
  <div class="card card-table">
    <div class="card-body">
      <?php if (empty($orders)): ?>
        <div class="empty">
          <div class="display-6 mb-2">Aucune commande</div>
          <p class="text-muted mb-4">Votre panier n’attend que vous ! Parcourez nos créations gourmandes.</p>
          <a href="/PATISSERIEV/src/views/front/home/index.php#produits" class="btn btn-choco">
            <i class="bi bi-emoji-heart-eyes"></i> Découvrir les produits
          </a>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle" id="ordersTable">
            <thead>
              <tr>
                <th>Produit</th>
                <th class="text-nowrap">Prix</th>
                <th class="text-nowrap">Qté</th>
                <th class="text-nowrap">Total</th>
                <th class="text-nowrap">Statut</th>
                <th class="text-nowrap">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $r): 
                $total = (float)$r['prix'] * (int)$r['nombre_produits'];
                $status = strtolower($r['status']);
                $badgeClass = $status === 'accepte' ? 'badge-accept' : ($status === 'annule' ? 'badge-cancel' : 'badge-wait');
              ?>
              <tr data-status="<?= htmlspecialchars($status) ?>">
                <td>
                  <div class="d-flex align-items-center gap-3">
                    <img src="/PATISSERIEV/src/public/<?= htmlspecialchars($r['image_url']) ?>" class="prod-img" alt="">
                    <div>
                      <div class="fw-semibold"><?= htmlspecialchars($r['produit_nom']) ?></div>
                      <div class="small-muted">
                        #<?= (int)$r['id'] ?> •
                        <?= htmlspecialchars(date('d/m/Y H:i', strtotime($r['created_at']))) ?>
                      </div>
                    </div>
                  </div>
                </td>
                <td><?= number_format((float)$r['prix'], 2, ',', ' ') ?> €</td>
                <td><?= (int)$r['nombre_produits'] ?></td>
                <td class="fw-semibold"><?= number_format($total, 2, ',', ' ') ?> €</td>
                <td><span class="badge <?= $badgeClass ?> px-3 py-2 text-uppercase" style="letter-spacing:.4px;">
                  <?= htmlspecialchars($r['status']) ?>
                </span></td>
                <td>
                  <?php if ($status === 'en_attente'): ?>
                    <form method="post" action="/PATISSERIEV/src/controllers/commandeCancel.php" class="m-0" onsubmit="return confirm('Annuler cette commande ?');">
                      <input type="hidden" name="commande_id" value="<?= (int)$r['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-x-circle"></i> Annuler
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  // Filtres par statut + recherche
  const pills = document.querySelectorAll('.filter-pill');
  const rows  = document.querySelectorAll('#ordersTable tbody tr');
  const search = document.getElementById('search');

  function applyFilters(){
    const active = document.querySelector('.filter-pill.active')?.dataset.filter || 'all';
    const q = (search.value || '').toLowerCase().trim();

    rows.forEach(tr => {
      const status = tr.dataset.status;
      const text = tr.innerText.toLowerCase();
      const byStatus = (active === 'all') || (status === active);
      const bySearch = q === '' || text.includes(q);
      tr.style.display = (byStatus && bySearch) ? '' : 'none';
    });
  }

  pills.forEach(btn => btn.addEventListener('click', () => {
    pills.forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    applyFilters();
  }));
  search.addEventListener('input', applyFilters);
</script>

</body>
</html>

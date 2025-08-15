<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: /PATISSERIEV/src/views/front/login/index.php"); exit();
} else if (strtolower($_SESSION['user']['role']) !== 'admin') {
    header("Location: /PATISSERIEV/src/views/front/home/index.php"); exit();
}

require_once __DIR__ . '/../../../../config/config.php';
require_once __DIR__ . '/../../../../src/controllers/userController.php';
require_once __DIR__ . '/../../../../src/controllers/produitController.php';
require_once __DIR__ . '/../../../../src/controllers/commandeController.php';

$usersController    = new UserController();
$produitsController = new ProduitController();
$cmdCtl             = new CommandeController();

/* ---------- Période CA (GET ?days=14|30|60) ---------- */
$days = isset($_GET['days']) ? (int)$_GET['days'] : 14;
if ($days < 7)  $days = 14;
if ($days > 60) $days = 60;

/* ---------- Données ---------- */
// Utilisateurs / Produits
$countByRole     = $usersController->countByRole();
$totalProduits   = $produitsController->countAll();
$latestProduits  = $produitsController->getLatest(5);

// Commandes
$cmdCounts       = $cmdCtl->countByStatus(); // ['en_attente'=>x,'accepte'=>y,'annule'=>z]
$pendingValue    = $cmdCtl->sumByStatus('en_attente');
$acceptedValue   = $cmdCtl->sumByStatus('accepte');
$cancelledValue  = $cmdCtl->sumByStatus('annule');
$revSeries       = $cmdCtl->revenueByDay($days);
$topProducts     = $cmdCtl->topProductsAccepted(6);
$recentAccepted  = $cmdCtl->recentAccepted(6);
$today           = $cmdCtl->acceptedToday();

/* KPI dérivés */
$acceptedCount   = (int)($cmdCounts['accepte'] ?? 0);
$cancelledCount  = (int)($cmdCounts['annule']  ?? 0);
$handled         = $acceptedCount + $cancelledCount;
$convRate        = $handled ? round(($acceptedCount / $handled) * 100, 1) : 0.0;
$avgTicket       = $acceptedCount ? ($acceptedValue / $acceptedCount) : 0.0;

$uPrenom = $_SESSION['user']['prenom'] ?? '';
$uNom    = $_SESSION['user']['nom'] ?? '';
$uEmail  = $_SESSION['user']['email'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tableau de bord Admin — Douceurs & Délices</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
:root{
  --rose-pastel:#f8e6e9; --chocolat:#5c4033; --creme:#fff8e7; --rose-fonce:#e5989b;
  --vert-pastel:#d1e7dd; --bleu-pastel:#cfe2ff; --gold:#c9a86e; --gold-light:#e3cda5;
}
*{scrollbar-width:thin; scrollbar-color:#c9a86e #f5f5f5;}
body{ background:linear-gradient(135deg,var(--rose-pastel),#fafafa); font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color:#2b2725; }
a{ text-decoration:none; }
.sidebar{ background:linear-gradient(180deg, var(--chocolat), #4a3429); color:#fff; min-height:100vh; box-shadow:3px 0 16px rgba(0,0,0,.12); }
.sidebar .nav-link{ color:rgba(255,255,255,.88); border-left:3px solid transparent; padding:.75rem 1.25rem; border-radius:8px; margin:2px 8px; }
.sidebar .nav-link:hover,.sidebar .nav-link.active{ color:#fff; background:rgba(255,255,255,.08); border-left:3px solid var(--rose-fonce); }
.sidebar .nav-link i{ margin-right:10px; font-size:1.05rem; }

.topbar{ background:#fff; box-shadow:0 6px 18px rgba(0,0,0,.06); border-radius:0 0 14px 14px; }
.content{ padding-top:18px; }

/* Hero band */
.hero{
  background:
    radial-gradient(1200px 220px at 0% -20%, rgba(201,168,110,.18) 0%, transparent 60%),
    radial-gradient(1200px 220px at 100% -10%, rgba(229,152,155,.18) 0%, transparent 60%),
    linear-gradient(135deg,#fff,#fffaf3);
  border:1px solid rgba(0,0,0,.05);
  border-radius:18px;
  padding:18px 18px;
  box-shadow:0 14px 30px rgba(0,0,0,.06);
}
.hero .chip{ background:rgba(0,0,0,.04); border:1px solid rgba(0,0,0,.06); border-radius:999px; padding:.35rem .7rem; }

/* Cards */
.card{ border:none; border-radius:16px; box-shadow:0 12px 28px rgba(0,0,0,.06); margin-bottom:20px; transition:transform .2s, box-shadow .2s; }
.card:hover{ transform:translateY(-3px); box-shadow:0 16px 36px rgba(0,0,0,.08); }
.card-header{ background:#fff; border-bottom:1px solid rgba(0,0,0,.06); font-weight:600; padding:1rem 1.25rem; border-radius:16px 16px 0 0 !important; }

/* KPIs */
.kpi{ position:relative; overflow:hidden; }
.kpi:before{ content:""; position:absolute; right:-40px; top:-40px; width:120px; height:120px; border-radius:50%;
  background:radial-gradient(closest-side, rgba(201,168,110,.22), transparent); }
.kpi .bi{ font-size:1.6rem; opacity:.9; color:var(--chocolat); }
.kpi small{ color:#7b7b7b; }

/* Charts */
.chart-container{ position:relative; height:300px; width:100%; }
.chart-lg{ height:360px; }

/* Tables */
.table th{ background:#fafafa; color:#5c4033; font-weight:600; }
.helper{ color:#8c8c8c; font-size:.95rem; }

/* Badges statut soft */
.badge-soft{ border-radius:999px; padding:.35rem .65rem; font-weight:700; letter-spacing:.2px; }
.badge-wait{ background:var(--creme); border:1px dashed var(--gold); color:#7a5b1f; }
.badge-accept{ background:rgba(201,168,110,.20); border:1px solid var(--gold); color:#7a5b1f; }
.badge-cancel{ background:rgba(229,152,155,.18); border:1px solid var(--rose-fonce); color:#8a3b44; }

/* Float actions */
#backToTop{
  position:fixed; right:16px; bottom:16px; z-index: 1000;
  border:none; border-radius:999px; padding:10px 12px; background:var(--chocolat); color:#fff;
  box-shadow:0 10px 20px rgba(0,0,0,.2); display:none;
}
#backToTop:hover{ filter:brightness(.95); }

/* Print */
@media print{
  .sidebar,.topbar,#actionsRow,#backToTop{ display:none !important; }
  .card{ box-shadow:none; break-inside:avoid; }
}
</style>
</head>
<body>
<div class="container-fluid">
  <div class="row">
    <!-- Sidebar -->
    <div id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block sidebar collapse">
      <div class="pt-3">
        <div class="text-center mb-4">
          <h4 class="text-white d-flex justify-content-center gap-2 align-items-center">
            <i class="bi bi-cupcake" style="color:var(--gold-light)"></i> Douceurs & Délices
          </h4>
          <hr class="bg-light">
        </div>
        <ul class="nav flex-column">
          <li class="nav-item"><a class="nav-link active" href="#"><i class="bi bi-speedometer2"></i> Tableau de bord</a></li>
          <li class="nav-item"><a class="nav-link" href="/PATISSERIEV/src/views/back/users/indexUsers.php"><i class="bi bi-people"></i> Utilisateurs</a></li>
          <li class="nav-item"><a class="nav-link" href="/PATISSERIEV/src/views/back/produits/indexProduits.php"><i class="bi bi-cake"></i> Produits</a></li>
          <li class="nav-item"><a class="nav-link" href="/PATISSERIEV/src/views/back/organisateur/commandes.php"><i class="bi bi-card-checklist"></i> Commandes</a></li>
          <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-bar-chart"></i> Statistiques</a></li>
          <li class="nav-item mt-4"><a class="nav-link" href="/PATISSERIEV/src/controllers/logoutController.php"><i class="bi bi-box-arrow-left"></i> Déconnexion</a></li>
        </ul>
      </div>
    </div>

    <!-- Main -->
    <div class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
      <!-- Topbar -->
      <nav class="navbar topbar sticky-top">
        <div class="container-fluid">
          <button class="navbar-toggler d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu"><span class="navbar-toggler-icon"></span></button>
          <div class="d-flex align-items-center gap-2"><i class="bi bi-speedometer2"></i><span class="fw-semibold">Dashboard Admin</span></div>
          <div class="d-flex align-items-center ms-auto gap-2" id="actionsRow">
            <a href="/PATISSERIEV/src/views/back/produits/indexProduits.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-box-seam me-1"></i> Produits</a>
            <a href="/PATISSERIEV/src/views/back/users/indexUsers.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-people me-1"></i> Utilisateurs</a>
            <div class="dropdown">
              <a href="#" class="d-block link-dark text-decoration-none dropdown-toggle" id="dropdownUser" data-bs-toggle="dropdown"><i class="bi bi-person-circle" style="font-size:1.5rem;"></i></a>
              <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-item-text">
                  <div class="small text-muted mb-1">Connecté</div>
                  <div class="fw-semibold"><?= htmlspecialchars($uPrenom.' '.$uNom) ?></div>
                  <div class="text-muted small"><?= htmlspecialchars($uEmail) ?></div>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="/PATISSERIEV/src/views/front/login/edit.php"><i class="bi bi-person me-2"></i> Profil</a></li>
                <li><a class="dropdown-item" href="/PATISSERIEV/src/controllers/logoutController.php"><i class="bi bi-box-arrow-left me-2"></i> Déconnexion</a></li>
              </ul>
            </div>
          </div>
        </div>
      </nav>

      <!-- Hero -->
      <div class="hero mt-3">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
          <div>
            <h1 class="h3 m-0 d-flex align-items-center gap-2">
              <i class="bi bi-graph-up-arrow text-warning"></i> Tableau de bord — <span class="text-muted"><?= $days ?> jours</span>
            </h1>
            <div class="mt-1">
              <span class="chip"><i class="bi bi-cash-coin"></i> CA aujourd’hui : <strong><?= number_format($today['total'],2,',',' ') ?> €</strong></span>
              <span class="chip"><i class="bi bi-check2-circle"></i> Acceptées : <strong><?= (int)$today['count'] ?></strong></span>
            </div>
          </div>
          <form class="d-flex align-items-center gap-2" method="get">
            <label class="small text-muted">Période :</label>
            <select class="form-select form-select-sm" name="days" onchange="this.form.submit()" style="width:auto;border-radius:999px;">
              <option value="14" <?= $days===14?'selected':''; ?>>14 jours</option>
              <option value="30" <?= $days===30?'selected':''; ?>>30 jours</option>
              <option value="60" <?= $days===60?'selected':''; ?>>60 jours</option>
            </select>
            <a class="btn btn-sm btn-outline-secondary" href="?" title="Réinitialiser"><i class="bi bi-arrow-repeat"></i></a>
            <button type="button" class="btn btn-sm btn-outline-dark" onclick="window.print()" title="Imprimer"><i class="bi bi-printer"></i></button>
          </form>
        </div>
      </div>

      <!-- KPIs -->
      <div class="row g-3 mt-2">
        <div class="col-sm-6 col-lg-3">
          <div class="card kpi">
            <div class="card-body d-flex align-items-center justify-content-between">
              <div>
                <small class="text-muted">Utilisateurs</small>
                <div class="h3 m-0"><?= array_sum($countByRole) ?></div>
                <div class="helper">Admin: <?= (int)($countByRole['admin'] ?? 0) ?> · Préps: <?= (int)($countByRole['preparateur'] ?? 0) ?> · Clients: <?= (int)($countByRole['client'] ?? 0) ?></div>
              </div>
              <i class="bi bi-people"></i>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="card kpi">
            <div class="card-body d-flex align-items-center justify-content-between">
              <div>
                <small class="text-muted">Produits</small>
                <div class="h3 m-0"><?= (int)$totalProduits ?></div>
                <div class="helper">Actifs dans le catalogue</div>
              </div>
              <i class="bi bi-cake"></i>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="card kpi">
            <div class="card-body d-flex align-items-center justify-content-between">
              <div>
                <small class="text-muted">Cmd en attente</small>
                <div class="h3 m-0"><?= (int)($cmdCounts['en_attente'] ?? 0) ?></div>
                <div class="helper"><?= number_format($pendingValue,2,',',' ') ?> € en valeur</div>
              </div>
              <i class="bi bi-hourglass-split"></i>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="card kpi">
            <div class="card-body d-flex align-items-center justify-content-between">
              <div>
                <small class="text-muted">Cmd acceptées</small>
                <div class="h3 m-0"><?= $acceptedCount ?></div>
                <div class="helper">CA cumulé : <?= number_format($acceptedValue,2,',',' ') ?> €</div>
              </div>
              <i class="bi bi-check2-circle"></i>
            </div>
          </div>
        </div>
      </div>

      <!-- KPIs Business -->
      <div class="row g-3">
        <div class="col-md-6 col-lg-3">
          <div class="card">
            <div class="card-body d-flex align-items-center gap-3">
              <span class="badge-soft badge-accept"><i class="bi bi-percent"></i> Conversion</span>
              <div class="ms-auto text-end">
                <div class="h4 m-0"><?= number_format($convRate,1,',',' ') ?>%</div>
                <small class="text-muted">sur <?= $handled ?> cmd traitées</small>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="card">
            <div class="card-body d-flex align-items-center gap-3">
              <span class="badge-soft badge-wait"><i class="bi bi-basket2"></i> Panier moyen</span>
              <div class="ms-auto text-end">
                <div class="h4 m-0"><?= number_format($avgTicket,2,',',' ') ?> €</div>
                <small class="text-muted">cmd acceptées</small>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="card">
            <div class="card-body d-flex align-items-center gap-3">
              <span class="badge-soft badge-cancel"><i class="bi bi-x-octagon"></i> Annulées</span>
              <div class="ms-auto text-end">
                <div class="h4 m-0"><?= $cancelledCount ?></div>
                <small class="text-muted">depuis le début</small>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="card">
            <div class="card-body d-flex align-items-center gap-3">
              <span class="badge-soft" style="background:var(--bleu-pastel);border:1px solid #8fb5ff;color:#2b4f92;">
                <i class="bi bi-currency-euro"></i> CA total
              </span>
              <div class="ms-auto text-end">
                <div class="h4 m-0"><?= number_format($acceptedValue,2,',',' ') ?> €</div>
                <small class="text-muted">cmd acceptées</small>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Charts row -->
      <div class="row mt-1">
        <!-- CA période -->
        <div class="col-lg-7">
          <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
              <span><i class="bi bi-graph-up"></i> Chiffre d'affaires — <?= $days ?> derniers jours</span>
              <small class="text-muted">Source : commandes acceptées (updated_at)</small>
            </div>
            <div class="card-body">
              <div class="chart-container chart-lg">
                <canvas id="caChart" aria-label="Courbe du CA sur la période" role="img"></canvas>
              </div>
            </div>
          </div>
        </div>
        <!-- Statuts -->
        <div class="col-lg-5">
          <div class="card">
            <div class="card-header"><i class="bi bi-pie-chart"></i> Répartition des commandes</div>
            <div class="card-body">
              <div class="chart-container">
                <canvas id="statusChart" aria-label="Répartition des statuts" role="img"></canvas>
              </div>
              <div class="mt-3 d-flex flex-wrap gap-2">
                <span class="badge-soft badge-wait">En attente: <?= (int)($cmdCounts['en_attente'] ?? 0) ?></span>
                <span class="badge-soft badge-accept">Acceptées: <?= $acceptedCount ?></span>
                <span class="badge-soft badge-cancel">Annulées: <?= $cancelledCount ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Top produits + Dernières commandes -->
      <div class="row mt-3">
        <div class="col-lg-6">
          <div class="card">
            <div class="card-header"><i class="bi bi-trophy"></i> Top produits (acceptés)</div>
            <div class="card-body">
              <div class="chart-container">
                <canvas id="topProductsChart" aria-label="Produits les plus vendus" role="img"></canvas>
              </div>
              <?php if (empty($topProducts)): ?>
                <div class="helper mt-3">Pas encore de commandes acceptées.</div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
              <span><i class="bi bi-clock-history"></i> Dernières commandes acceptées</span>
              <button class="btn btn-sm btn-outline-dark" onclick="exportRecentCSV()" title="Exporter en CSV">
                <i class="bi bi-download"></i> Export
              </button>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-sm align-middle" id="recentTable">
                  <thead>
                    <tr><th>#</th><th>Client</th><th>Produit</th><th class="text-end">Qté</th><th class="text-end">Total</th><th>Le</th></tr>
                  </thead>
                  <tbody>
                    <?php if (empty($recentAccepted)): ?>
                      <tr><td colspan="6" class="text-center helper">Aucune commande acceptée récemment.</td></tr>
                    <?php else: foreach ($recentAccepted as $r):
                      $lineTotal = (float)$r['prix'] * (int)$r['nombre_produits'];
                    ?>
                    <tr>
                      <td class="text-muted">#<?= (int)$r['id'] ?></td>
                      <td><?= htmlspecialchars(trim(($r['prenom'] ?? '').' '.($r['nom'] ?? ''))) ?></td>
                      <td><?= htmlspecialchars($r['produit_nom']) ?></td>
                      <td class="text-end"><?= (int)$r['nombre_produits'] ?></td>
                      <td class="text-end fw-semibold"><?= number_format($lineTotal,2,',',' ') ?> €</td>
                      <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($r['updated_at']))) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Derniers produits du catalogue -->
      <div class="row mt-3">
        <div class="col-12">
          <div class="card">
            <div class="card-header"><i class="bi bi-box"></i> Derniers produits ajoutés</div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-hover">
                  <thead><tr><th>Nom</th><th>Prix</th><th>Stock</th></tr></thead>
                  <tbody>
                    <?php foreach ($latestProduits as $produit): ?>
                      <tr>
                        <td><?= htmlspecialchars($produit['nom']) ?></td>
                        <td><?= number_format($produit['prix'], 2, ',', ' ') ?> €</td>
                        <td><?= (int)$produit['nombre_produits'] ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if (empty($latestProduits)): ?>
                      <tr><td colspan="3" class="text-center helper">Aucun produit récent.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Back to top -->
      <button id="backToTop" aria-label="Remonter en haut"><i class="bi bi-arrow-up"></i></button>

    </div> <!-- /main -->
  </div>
</div>

<script>
// ===== Données PHP -> JS =====
const revLabels  = <?= json_encode($revSeries['labels'] ?? []) ?>;
const revData    = <?= json_encode($revSeries['data'] ?? []) ?>;
const statusData = [
  <?= (int)($cmdCounts['en_attente'] ?? 0) ?>,
  <?= (int)($cmdCounts['accepte'] ?? 0) ?>,
  <?= (int)($cmdCounts['annule'] ?? 0) ?>
];
const topLabels  = <?= json_encode(array_column($topProducts, 'nom')) ?>;
const topQty     = <?= json_encode(array_map('intval', array_column($topProducts, 'qty'))) ?>;

// ===== Chart: CA période =====
new Chart(document.getElementById('caChart'), {
  type: 'line',
  data: {
    labels: revLabels.map(d => new Date(d+'T00:00:00').toLocaleDateString('fr-FR')),
    datasets: [{
      label: "CA (€/jour)",
      data: revData,
      tension: .35,
      fill: true,
      backgroundColor: 'rgba(201,168,110,.15)',
      borderColor: 'rgba(201,168,110,1)',
      borderWidth: 2,
      pointRadius: 2.5,
      pointHoverRadius: 5
    }]
  },
  options: {
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{ display:false }, tooltip:{ mode:'index', intersect:false } },
    scales:{
      y:{ beginAtZero:true, ticks:{ callback:v => (v).toLocaleString('fr-FR') + ' €' } }
    }
  }
});

// ===== Chart: Statuts =====
new Chart(document.getElementById('statusChart'), {
  type:'doughnut',
  data:{
    labels:['En attente','Acceptées','Annulées'],
    datasets:[{
      data: statusData,
      backgroundColor:[
        'rgba(201,168,110,.35)',
        'rgba(76, 175, 80, .30)',
        'rgba(229, 152, 155, .45)'
      ],
      borderColor:[
        'rgba(201,168,110,1)',
        'rgba(76, 175, 80, 1)',
        'rgba(229, 152, 155, 1)'
      ],
      borderWidth:1
    }]
  },
  options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom' } } }
});

// ===== Chart: Top produits =====
new Chart(document.getElementById('topProductsChart'), {
  type:'bar',
  data:{
    labels: topLabels,
    datasets:[{
      label:'Quantités acceptées',
      data: topQty,
      backgroundColor:'rgba(92,64,51,.35)',
      borderColor:'rgba(92,64,51,1)',
      borderWidth:1
    }]
  },
  options:{
    responsive:true, maintainAspectRatio:false,
    plugins:{ legend:{ display:false }, tooltip:{ mode:'index', intersect:false } },
    scales:{ y:{ beginAtZero:true } }
  }
});

// ===== Export CSV des dernières commandes =====
function exportRecentCSV(){
  const rows = Array.from(document.querySelectorAll('#recentTable tbody tr'))
    .map(tr => Array.from(tr.children).map(td => td.innerText.replace(/\s+/g,' ').trim()));
  if (!rows.length || rows[0].length < 6) { alert('Rien à exporter.'); return; }
  const header = ['ID','Client','Produit','Qté','Total','Date'];
  const csv = [header].concat(rows).map(r =>
    r.map(v => `"${String(v).replace(/"/g,'""')}"`).join(',')
  ).join('\n');
  const blob = new Blob([csv], {type:'text/csv;charset=utf-8;'});
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'dernieres_commandes.csv';
  document.body.appendChild(a); a.click(); document.body.removeChild(a);
}

// ===== Back to top =====
const btt = document.getElementById('backToTop');
window.addEventListener('scroll', () => {
  btt.style.display = window.scrollY > 200 ? 'block' : 'none';
});
btt.addEventListener('click', () => window.scrollTo({top:0, behavior:'smooth'}));
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

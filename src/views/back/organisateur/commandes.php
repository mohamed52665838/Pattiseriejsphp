<?php
session_start();
if (!isset($_SESSION['user'])) { 
    header("Location: /PATISSERIEV/src/views/front/login/index.php"); 
    exit(); 
}
$role = strtolower($_SESSION['user']['role'] ?? '');
if (!in_array($role, ['preparateur','admin'])) { 
    header("Location: /PATISSERIEV/src/views/front/home/index.php"); 
    exit(); 
}

require_once __DIR__ . '/../../../controllers/commandeController.php';
$ctl = new CommandeController();

$allowed = ['en_attente','accepte','annule'];
$status  = $_GET['status'] ?? 'en_attente';
if (!in_array($status, $allowed, true)) $status = 'en_attente';

$rows   = $ctl->listByStatus($status);
$counts = $ctl->countByStatus();

$prenom = $_SESSION['user']['prenom'] ?? '';
$nom    = $_SESSION['user']['nom'] ?? '';

$success = $_GET['success'] ?? '';
$error   = $_GET['error'] ?? '';

$labels = [
  'en_attente' => ['txt'=>'En attente', 'badge'=>'warning', 'icon'=>'hourglass-split'],
  'accepte'    => ['txt'=>'Acceptées',  'badge'=>'success', 'icon'=>'check2-circle'],
  'annule'     => ['txt'=>'Annulées',   'badge'=>'danger',  'icon'=>'x-circle']
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Commandes — Préparateur | Douceurs & Délices</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --rose-pastel: #f8e6e9;
            --chocolat: #3d2a1d;
            --creme: #fffaf3;
            --rose-fonce: #d4a5a9;
            --gold: #c9a86e;
            --gold-light: #e3cda5;
            --gold-dark: #b8975e;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--rose-pastel), var(--creme));
            color: var(--chocolat);
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(90deg, var(--chocolat), #5e4533);
            box-shadow: 0 4px 20px rgba(0,0,0,.15);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-weight: 800;
            color: #fff !important;
            display: flex;
            gap: 0.6rem;
            align-items: center;
            letter-spacing: 0.5px;
        }

        .navbar-brand i {
            color: var(--gold-light);
            transition: transform 0.3s ease;
        }

        .navbar-brand:hover i {
            transform: rotate(15deg);
        }

        .dashboard-container {
            padding-top: 2rem;
            padding-bottom: 4rem;
        }

        .dashboard-header {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(255, 250, 243, 0.9));
            border-radius: 22px;
            padding: 1.8rem;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(0, 0, 0, 0.04);
            margin-bottom: 2rem;
            backdrop-filter: blur(5px);
        }

        .dashboard-title {
            font-weight: 800;
            color: var(--chocolat);
            position: relative;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }

        .dashboard-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 70px;
            height: 4px;
            background: var(--gold);
            border-radius: 2px;
        }

        .status-card {
            border: none;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 14px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }

        .status-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.12);
        }

        .card-header {
            background: rgba(255, 255, 255, 0.95);
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            border-radius: 18px 18px 0 0 !important;
            font-weight: 700;
            color: var(--chocolat);
            padding: 1.2rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .badge-status {
            border-radius: 999px;
            font-weight: 600;
            padding: 0.5rem 1.2rem;
        }

        .table-container {
            overflow: hidden;
            border-radius: 0 0 18px 18px;
        }

        .table thead th {
            background: rgba(255, 255, 255, 0.95);
            border-bottom: 2px solid rgba(0, 0, 0, 0.08);
            color: var(--chocolat);
            font-weight: 600;
            padding: 1rem 1.5rem;
        }

        .table tbody td {
            padding: 1rem 1.5rem;
            vertical-align: middle;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .table tbody tr:hover {
            background: rgba(255, 250, 243, 0.7);
        }

        .product-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.05);
        }

        .btn-choco {
            background: var(--chocolat);
            color: #fff;
            border: none;
            border-radius: 999px;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-choco:hover {
            background: #2e2117;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .btn-outline-choco {
            border: 1px solid var(--chocolat);
            color: var(--chocolat);
            border-radius: 999px;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-outline-choco:hover {
            background: var(--chocolat);
            color: #fff;
        }

        .btn-action {
            padding: 0.4rem 1rem;
            border-radius: 999px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-accept {
            background: #28a745;
            color: #fff;
        }

        .btn-cancel {
            background: #dc3545;
            color: #fff;
        }

        .btn-accept:hover, .btn-cancel:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .nav-pills .nav-link {
            border-radius: 999px;
            font-weight: 600;
            padding: 0.6rem 1.5rem;
            color: var(--chocolat);
            background: rgba(255, 255, 255, 0.7);
            margin-right: 0.5rem;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.08);
        }

        .nav-pills .nav-link.active {
            background: var(--chocolat);
            color: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .nav-pills .badge {
            border-radius: 10px;
            font-weight: 600;
            padding: 0.25rem 0.6rem;
            margin-left: 0.5rem;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--gold-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--chocolat);
            font-weight: 600;
            font-size: 0.9rem;
        }

        .stats-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 18px;
            padding: 1.5rem;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.1);
        }

        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin-bottom: 1rem;
            background: rgba(201, 168, 110, 0.15);
            color: var(--gold);
        }

        .stats-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--chocolat);
            margin-bottom: 0.2rem;
        }

        .stats-label {
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }

        .empty-icon {
            font-size: 4rem;
            color: var(--gold-light);
            margin-bottom: 1.5rem;
            opacity: 0.7;
        }

        .empty-title {
            font-weight: 700;
            color: var(--chocolat);
            margin-bottom: 0.5rem;
        }

        .empty-text {
            color: #6c757d;
            max-width: 400px;
            margin: 0 auto;
        }

        .footer-note {
            text-align: center;
            color: #6c757d;
            font-size: 0.9rem;
            padding-top: 2rem;
            margin-top: 2rem;
            border-top: 1px solid rgba(0, 0, 0, 0.08);
        }

        .search-container {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .search-container i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .search-container input {
            padding-left: 46px;
            border-radius: 999px;
            border: 1px solid rgba(0, 0, 0, 0.12);
            height: 46px;
        }

        .search-container input:focus {
            box-shadow: 0 0 0 0.25rem rgba(201, 168, 110, 0.25);
            border-color: var(--gold);
        }

        .client-name {
            font-weight: 600;
            color: var(--chocolat);
        }

        .order-time {
            color: #6c757d;
            font-size: 0.85rem;
        }

        .product-name {
            font-weight: 600;
        }

        .price-cell {
            font-weight: 600;
            color: var(--chocolat);
        }

        @media (max-width: 768px) {
            .dashboard-header {
                padding: 1.5rem;
            }
            
            .table-responsive {
                border-radius: 18px;
                overflow: hidden;
            }
            
            .table thead {
                display: none;
            }
            
            .table, .table tbody, .table tr, .table td {
                display: block;
                width: 100%;
            }
            
            .table tr {
                margin-bottom: 1.5rem;
                border-radius: 16px;
                overflow: hidden;
                box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            }
            
            .table td {
                padding: 0.8rem 1rem;
                text-align: right;
                position: relative;
                padding-left: 50%;
                border-bottom: 1px solid rgba(0,0,0,0.05);
            }
            
            .table td::before {
                content: attr(data-label);
                position: absolute;
                left: 1rem;
                width: calc(50% - 1rem);
                padding-right: 1rem;
                text-align: left;
                font-weight: 600;
                color: var(--chocolat);
            }
            
            .btn-group {
                justify-content: flex-end;
            }
        }
    </style>
</head>
<body>
    <!-- Topbar -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="/PATISSERIEV/src/views/back/dashboard/index.php">
                <i class="bi bi-cupcake"></i> Douceurs & Délices — Préparation
            </a>
            <div class="ms-auto d-flex align-items-center gap-3">
                <a href="/PATISSERIEV/src/views/back/dashboard/index.php" class="btn btn-outline-light btn-sm rounded-pill">
                    <i class="bi bi-speedometer2 me-1"></i> Tableau de bord
                </a>
                <div class="dropdown">
                    <button class="btn btn-light btn-sm rounded-pill dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
                        <div class="user-avatar"><?= substr($prenom, 0, 1) . substr($nom, 0, 1) ?></div>
                        <span><?= htmlspecialchars($prenom . ' ' . $nom) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item text-danger" href="/PATISSERIEV/src/controllers/logoutController.php"><i class="bi bi-box-arrow-right me-1"></i> Déconnexion</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Dashboard Content -->
    <div class="container dashboard-container">
        <!-- Flash Messages -->
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <div><?= htmlspecialchars($success) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <div><?= htmlspecialchars($error) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
                <div>
                    <h1 class="dashboard-title">Gestion des Commandes</h1>
                    <p class="text-muted mb-0">Gérez les demandes clients selon leur statut.</p>
                </div>
                <a class="btn btn-choco rounded-pill d-flex align-items-center gap-2" href="/PATISSERIEV/src/views/front/home/index.php">
                    <i class="bi bi-shop-window"></i> Aller à la boutique
                </a>
            </div>

            <!-- Status Stats -->
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="d-flex align-items-center">
                            <div class="stats-icon bg-warning bg-opacity-10 text-warning">
                                <i class="bi bi-hourglass-split"></i>
                            </div>
                            <div class="ms-3">
                                <div class="stats-value"><?= (int)$counts['en_attente'] ?></div>
                                <div class="stats-label">Commandes en attente</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="d-flex align-items-center">
                            <div class="stats-icon bg-success bg-opacity-10 text-success">
                                <i class="bi bi-check2-circle"></i>
                            </div>
                            <div class="ms-3">
                                <div class="stats-value"><?= (int)$counts['accepte'] ?></div>
                                <div class="stats-label">Commandes acceptées</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div class="d-flex align-items-center">
                            <div class="stats-icon bg-danger bg-opacity-10 text-danger">
                                <i class="bi bi-x-circle"></i>
                            </div>
                            <div class="ms-3">
                                <div class="stats-value"><?= (int)$counts['annule'] ?></div>
                                <div class="stats-label">Commandes annulées</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status Tabs -->
            <ul class="nav nav-pills mb-3">
                <li class="nav-item">
                    <a class="nav-link <?= $status === 'en_attente' ? 'active' : '' ?>" href="?status=en_attente">
                        <i class="bi bi-hourglass-split me-1"></i> En attente
                        <span class="badge bg-warning ms-1"><?= (int)$counts['en_attente'] ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $status === 'accepte' ? 'active' : '' ?>" href="?status=accepte">
                        <i class="bi bi-check2-circle me-1"></i> Acceptées
                        <span class="badge bg-success ms-1"><?= (int)$counts['accepte'] ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $status === 'annule' ? 'active' : '' ?>" href="?status=annule">
                        <i class="bi bi-x-circle me-1"></i> Annulées
                        <span class="badge bg-danger ms-1"><?= (int)$counts['annule'] ?></span>
                    </a>
                </li>
            </ul>

            <!-- Search -->
            <div class="search-container">
                <i class="bi bi-search"></i>
                <input type="text" id="search" class="form-control" placeholder="Rechercher par client ou produit...">
            </div>
        </div>

        <!-- Orders Table -->
        <div class="status-card">
            <div class="card-header">
                <div>
                    <i class="bi bi-list-task me-1"></i> 
                    Liste des commandes — <?= $labels[$status]['txt'] ?>
                </div>
                <div class="text-muted small">Tri : plus anciennes en premier</div>
            </div>
            
            <div class="table-container">
                <?php if (!$rows): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="bi bi-emoji-smile"></i>
                        </div>
                        <h3 class="empty-title">Aucune commande <?= strtolower($labels[$status]['txt']) ?></h3>
                        <p class="empty-text">Toutes les commandes sont traitées. Revenez plus tard pour de nouvelles demandes.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle m-0" id="tableCmds">
                            <thead>
                                <tr>
                                    <th style="width:70px;">#</th>
                                    <th>Client</th>
                                    <th>Produit</th>
                                    <th class="text-center">Qté</th>
                                    <th class="text-end">Prix unit.</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-center">Statut</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r):
                                    $id    = (int)$r['id'];
                                    $qte   = (int)$r['nombre_produits'];
                                    $prix  = (float)$r['prix'];
                                    $total = $qte * $prix;
                                    $client  = trim(($r['user_prenom'] ?? '').' '.($r['user_nom'] ?? ''));
                                    $produit = $r['produit_nom'] ?? '';
                                    $img     = $r['image_url'] ?? '';
                                    $created = $r['created_at'] ?? '';
                                ?>
                                <tr>
                                    <td class="text-muted">#<?= $id ?></td>
                                    <td>
                                        <div class="client-name"><?= htmlspecialchars($client ?: 'Client') ?></div>
                                        <?php if ($created): ?><div class="order-time"><i class="bi bi-clock me-1"></i> <?= htmlspecialchars($created) ?></div><?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img class="product-thumb" src="/PATISSERIEV/src/public/<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($produit) ?>">
                                            <div class="product-name"><?= htmlspecialchars($produit) ?></div>
                                        </div>
                                    </td>
                                    <td class="text-center"><?= $qte ?></td>
                                    <td class="text-end"><?= number_format($prix, 2, ',', ' ') ?> €</td>
                                    <td class="text-end price-cell"><?= number_format($total, 2, ',', ' ') ?> €</td>
                                    <td class="text-center">
                                        <?php if ($status === 'en_attente'): ?>
                                            <span class="badge badge-status bg-warning px-3 py-2"><i class="bi bi-hourglass-split me-1"></i> en attente</span>
                                        <?php elseif ($status === 'accepte'): ?>
                                            <span class="badge badge-status bg-success px-3 py-2"><i class="bi bi-check2-circle me-1"></i> acceptée</span>
                                        <?php else: ?>
                                            <span class="badge badge-status bg-danger px-3 py-2"><i class="bi bi-x-circle me-1"></i> annulée</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($status === 'en_attente'): ?>
                                            <div class="d-inline-flex gap-2">
                                                <form method="post" action="/PATISSERIEV/src/controllers/commandeAccept.php">
                                                    <input type="hidden" name="commande_id" value="<?= $id ?>">
                                                    <button class="btn btn-action btn-accept">
                                                        <i class="bi bi-check2-circle me-1"></i> Accepter
                                                    </button>
                                                </form>
                                                <form method="post" action="/PATISSERIEV/src/controllers/commandeCancel.php" onsubmit="return confirm('Annuler la commande #<?= $id ?> ?');">
                                                    <input type="hidden" name="commande_id" value="<?= $id ?>">
                                                    <button class="btn btn-action btn-cancel">
                                                        <i class="bi bi-x-circle me-1"></i> Annuler
                                                    </button>
                                                </form>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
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

        <div class="footer-note">
            <i class="bi bi-shield-lock me-1"></i> Espace réservé aux rôles <strong>Préparateur</strong> et <strong>Admin</strong>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Recherche instantanée (client / produit)
        const search = document.getElementById('search');
        if (search) {
            search.addEventListener('input', () => {
                const q = search.value.toLowerCase().trim();
                document.querySelectorAll('#tableCmds tbody tr').forEach(tr => {
                    const txt = tr.innerText.toLowerCase();
                    tr.style.display = txt.includes(q) ? '' : 'none';
                });
            });
        }
        
        // Responsive table enhancements
        if (window.innerWidth < 768) {
            document.querySelectorAll('#tableCmds tbody td').forEach(td => {
                const headerText = document.querySelector(`#tableCmds th:nth-child(${td.cellIndex + 1})`).innerText;
                td.setAttribute('data-label', headerText);
            });
        }
    </script>
</body>
</html>
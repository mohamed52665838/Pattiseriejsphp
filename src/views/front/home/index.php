<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: /PATISSERIEV/src/views/front/login/index.php");
    exit();
}

require_once __DIR__ . '/../../../controllers/produitController.php';
require_once __DIR__ . '/../../../controllers/commandeController.php';

$ctlProduits = new ProduitController();
$produits = $ctlProduits->getProduits()->fetchAll(PDO::FETCH_ASSOC);

$role = isset($_SESSION['user']['role']) ? strtolower($_SESSION['user']['role']) : null;

// Définis ici les routes cibles pour chaque rôle
$roleRoutes = [
    'admin'         => '/PATISSERIEV/src/views/back/dashboard/index.php',
    'client'        => '/PATISSERIEV/src/views/front/home/index.php',
    'preparateur'   => '/PATISSERIEV/src/views/back/organisateur/commandes.php',
];

$linkForRole = $role && isset($roleRoutes[$role]) ? $roleRoutes[$role] : null;
// Infos user
$prenom = $_SESSION['user']['prenom'] ?? '';
$nom    = $_SESSION['user']['nom'] ?? '';
$uid    = (int)($_SESSION['user']['id'] ?? 0);
$role   = strtolower($_SESSION['user']['role'] ?? 'client');

// Flash messages (après ajout/erreur)
$success = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$error   = isset($_GET['error'])   ? htmlspecialchars($_GET['error'])   : '';

// Compteur panier (lignes en statut en_attente)
$panierCount = 0;
try {
    if ($uid > 0 && $role === 'client') {
        $cmdCtl = new CommandeController();
        $panierCount = $cmdCtl->countPendingByUser($uid);
    }
} catch (Exception $e) {
    $panierCount = 0;
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Accueil — Douceurs & Délices | Pâtisserie Artisanale d'Excellence</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Douceurs & Délices, pâtisserie artisanale à Paris. Découvrez nos créations gourmandes faites main chaque jour avec des ingrédients d'exception.">

    <!-- Google Fonts : Playfair Display & Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Animate CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">

    <style>
        :root { 
            --rose-pastel:#f8e6e9; 
            --chocolat:#3d2a1d; 
            --creme:#fffaf3; 
            --rose-fonce:#d4a5a9; 
            --gold:#c9a86e; 
            --gold-light:#e3cda5; 
            --gold-dark:#b8975e;
        }
        body { 
            font-family:'Poppins', sans-serif; 
            background: linear-gradient(135deg, var(--rose-pastel), var(--creme)); 
            color: var(--chocolat); 
            line-height: 1.8; 
            overflow-x: hidden; 
        }
        h1, h2, h3, h4, h5, .navbar-brand, footer h5 { 
            font-family:'Playfair Display', serif; 
            color: var(--chocolat); 
            font-weight:700; 
        }

        /* Notification de rôle professionnelle */
        .role-notification {
            border: 2px solid rgba(201, 168, 110, 0.3);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.4s ease;
            margin: 1.5rem auto;
            max-width: 1200px;
        }
        .role-notification:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }
        .notification-header {
            background: linear-gradient(90deg, #5e4533, var(--chocolat));
            padding: 1.2rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .notification-header-content {
            display: flex;
            align-items: center;
            gap: 1.2rem;
        }
        .role-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .bg-gold { background: var(--gold) !important; }
        .bg-rose { background: var(--rose-fonce) !important; }
        .notification-text h5 {
            color: white;
            margin-bottom: 0.2rem;
            font-size: 1.25rem;
        }
        .notification-text p {
            color: var(--gold-light);
            margin-bottom: 0;
            font-size: 0.95rem;
        }
        .role-indicator {
            background: rgba(255, 255, 255, 0.15);
            padding: 0.5rem 1.2rem;
            border-radius: 50px;
            color: white;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }
        .notification-body {
            background: var(--creme);
            padding: 1.5rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
        }
        .notification-message {
            color: var(--chocolat);
            margin-bottom: 0;
            font-size: 1.05rem;
            flex: 1;
            min-width: 300px;
        }
        .notification-message strong {
            color: var(--gold-dark);
        }
        .dashboard-btn {
            background: var(--gold);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 0.8rem 1.8rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            transition: all 0.3s ease;
            text-decoration: none;
            min-width: 220px;
            justify-content: center;
        }
        .dashboard-btn:hover {
            background: var(--gold-dark);
            box-shadow: 0 5px 15px rgba(201, 168, 110, 0.4);
            color: white;
            transform: translateY(-2px);
        }

        /* Navbar */
        .navbar { 
            background: linear-gradient(90deg, var(--chocolat), #5e4533); 
            box-shadow: 0 4px 20px rgba(0,0,0,.15); 
            padding: 18px 0; 
            position: sticky; 
            top:0; 
            z-index:1000; 
        }
        .navbar-brand { 
            font-weight:800; 
            font-size:1.8rem; 
            color:white !important; 
            display:flex; 
            align-items:center; 
            gap:.7rem; 
            letter-spacing:.5px; 
        }
        .navbar-brand i { 
            color: var(--gold-light); 
            transition: transform .3s ease; 
        }
        .navbar-brand:hover i { 
            transform: rotate(15deg); 
        }
        .dropdown-menu { 
            border:none; 
            border-radius:15px; 
            overflow:hidden; 
            box-shadow:0 15px 30px rgba(0,0,0,.18); 
            font-size:.95rem; 
            background:#fff; 
        }
        .dropdown-item { 
            padding:.8rem 1.4rem; 
            display:flex; 
            align-items:center; 
            gap:.8rem; 
            transition: all .3s ease; 
            color: var(--chocolat); 
        }
        .dropdown-item:hover { 
            background: var(--rose-pastel); 
            color: var(--chocolat); 
            transform: translateX(5px); 
        }
        .dropdown-item.text-danger { 
            color:#d9534f !important; 
        }

        /* Hero */
        .section-hero { 
            background:
                linear-gradient(rgba(0,0,0,.5), rgba(0,0,0,.5)),
                url('https://images.unsplash.com/photo-1551024506-0bccd828d307?q=80&w=1000') center/cover fixed no-repeat;
            color:#fff; 
            text-align:center; 
            padding:180px 20px 130px; 
            position:relative; 
            overflow:hidden; 
        }
        .section-hero::before { 
            content:""; 
            position:absolute; 
            inset:0; 
            background:url('https://images.unsplash.com/photo-1535141192574-5d4897c12636?q=80&w=1000') center/cover; 
            opacity:.3; 
            z-index:-1; 
        }
        .section-hero h1 { 
            font-size:4.2rem; 
            margin-bottom:1.5rem; 
            letter-spacing:.5px; 
            text-shadow:0 2px 10px rgba(0,0,0,.3); 
        }
        .section-hero p { 
            font-size:1.45rem; 
            max-width:800px; 
            margin:0 auto 2.5rem; 
            opacity:.95; 
            font-weight:300; 
            text-shadow:0 1px 3px rgba(0,0,0,.3); 
        }
        .btn-hero { 
            background:var(--gold); 
            color:#fff; 
            padding:16px 42px; 
            font-weight:600; 
            border:none; 
            border-radius:50px; 
            transition: all .4s ease; 
            font-size:1.15rem; 
            letter-spacing:.5px; 
            position:relative; 
            overflow:hidden; 
            z-index:1; 
        }
        .btn-hero::before { 
            content:''; 
            position:absolute; 
            top:0; 
            left:-100%; 
            width:100%; 
            height:100%; 
            background:linear-gradient(90deg, transparent, rgba(255,255,255,.3), transparent); 
            transition:.5s; 
            z-index:-1; 
        }
        .btn-hero:hover::before { 
            left:100%; 
        }
        .btn-hero:hover { 
            background:#b8975e; 
            transform: translateY(-3px); 
            box-shadow:0 10px 25px rgba(0,0,0,.3); 
        }

        /* About */
        .section-about { 
            padding:120px 0; 
            background: linear-gradient(135deg, rgba(248,230,233,.4), rgba(255,250,243,.6)); 
            position:relative; 
            overflow:hidden; 
        }
        .section-about::before { 
            content:''; 
            position:absolute; 
            inset:0; 
            background:url('https://images.unsplash.com/photo-1594041680534-e8c8cdebd659?q=80&w=1000') center/cover; 
            opacity:.03; 
            z-index:-1; 
        }
        .about-badge { 
            display:inline-block; 
            background:var(--gold); 
            color:#fff; 
            padding:8px 20px; 
            border-radius:50px; 
            font-weight:600; 
            font-size:.95rem; 
            letter-spacing:.5px; 
            box-shadow:0 4px 15px rgba(201,168,110,.3); 
        }
        .section-about h2 { 
            font-size:2.8rem; 
            margin-bottom:1.5rem; 
            position:relative; 
        }
        .section-about h2:after { 
            content:''; 
            display:block; 
            width:90px; 
            height:4px; 
            background:var(--gold); 
            margin-top:15px; 
        }
        .about-card { 
            border-radius:20px; 
            overflow:hidden; 
            box-shadow:0 20px 40px rgba(0,0,0,.15); 
            transform: perspective(1000px) rotateY(-5deg); 
            transition: transform .5s ease; 
        }
        .about-card:hover { 
            transform: perspective(1000px) rotateY(0); 
        }

        /* Produits */
        .section-produits { 
            padding:110px 0; 
            position:relative; 
        }
        .section-produits::before { 
            content:''; 
            position:absolute; 
            inset:0; 
            background:url('https://images.unsplash.com/photo-1509440159596-0249088772ff?q=80&w=1000') center/cover; 
            opacity:.05; 
            z-index:-1; 
        }
        .section-produits h2 { 
            font-size:2.8rem; 
            margin-bottom:3.5rem; 
            position:relative; 
            display:inline-block; 
        }
        .section-produits h2:after { 
            content:''; 
            display:block; 
            width:90px; 
            height:4px; 
            background:var(--gold); 
            margin:18px auto 0; 
        }
        .card-produit { 
            border:none; 
            border-radius:22px; 
            overflow:hidden; 
            background:#fff; 
            box-shadow:0 10px 30px rgba(0,0,0,.1); 
            transition: all .4s ease; 
            height:100%; 
            position:relative; 
        }
        .card-produit:hover { 
            transform: translateY(-12px); 
            box-shadow:0 20px 45px rgba(0,0,0,.18); 
        }
        .card-produit img { 
            height:260px; 
            object-fit:cover; 
            transition: transform .6s ease; 
        }
        .card-produit:hover img { 
            transform: scale(1.08); 
        }
        .card-body { 
            padding:1.8rem; 
        }
        .card-title { 
            font-size:1.45rem; 
            font-weight:600; 
            color:var(--chocolat); 
            margin-bottom:.7rem; 
        }
        .card-text { 
            color:#666; 
            font-size:.97rem; 
            margin-bottom:1.2rem; 
        }
        .prix { 
            font-size:1.35rem; 
            font-weight:600; 
            color:var(--chocolat); 
            margin-bottom:.7rem; 
        }
        .stock { 
            font-size:.92rem; 
            color:#777; 
            margin-bottom:1.2rem; 
        }
        .btn-commander { 
            background:var(--chocolat); 
            color:#fff; 
            border:none; 
            border-radius:50px; 
            padding:12px 28px; 
            font-size:.98rem; 
            font-weight:500; 
            transition: all .3s ease; 
            width:100%; 
            text-transform:uppercase; 
            letter-spacing:.5px; 
            position:relative; 
            overflow:hidden; 
        }
        .btn-commander::after { 
            content:''; 
            position:absolute; 
            top:0; 
            left:-100%; 
            width:100%; 
            height:100%; 
            background:linear-gradient(90deg, transparent, rgba(255,255,255,.2), transparent); 
            transition:.5s; 
        }
        .btn-commander:hover::after { 
            left:100%; 
        }
        .btn-commander:hover { 
            background:#2e2117; 
            transform: scale(1.03); 
            box-shadow:0 5px 18px rgba(0,0,0,.2); 
        }
        .produit-badge { 
            position:absolute; 
            top:15px; 
            right:15px; 
            background:var(--gold); 
            color:#fff; 
            padding:6px 14px; 
            border-radius:50px; 
            font-size:.85rem; 
            font-weight:600; 
            z-index:2; 
            box-shadow:0 4px 10px rgba(0,0,0,.15); 
        }

        /* Footer */
        footer { 
            background: linear-gradient(135deg, var(--chocolat), #2a1e14); 
            color: var(--creme); 
            padding:80px 0 50px; 
            position:relative; 
            overflow:hidden; 
        }
        footer::before { 
            content:''; 
            position:absolute; 
            inset:0; 
            background:url('https://images.unsplash.com/photo-1519869325930-281384150729?q=80&w=1000') center/cover; 
            opacity:.08; 
            z-index:0; 
        }
        footer > .container { 
            position:relative; 
            z-index:1; 
        }
        footer h5 { 
            color: var(--gold-light); 
            margin-bottom:1.7rem; 
            font-size:1.35rem; 
            position:relative; 
            padding-bottom:12px; 
        }
        footer h5:after { 
            content:''; 
            position:absolute; 
            bottom:0; 
            left:0; 
            width:60px; 
            height:3px; 
            background:var(--gold); 
        }
        footer a { 
            color: var(--rose-pastel); 
            text-decoration:none; 
            transition: color .2s ease; 
        }
        footer a:hover { 
            color: var(--gold-light); 
            text-decoration:none; 
        }
        footer ul { 
            list-style:none; 
            padding-left:0; 
        }
        footer ul li { 
            margin-bottom:1rem; 
            position:relative; 
            padding-left:24px; 
        }
        footer ul li:before { 
            content:'>'; 
            position:absolute; 
            left:0; 
            color: var(--gold); 
            font-weight:bold; 
        }
        footer .form-control { 
            background: rgba(255,255,255,.1); 
            border:1px solid rgba(255,255,255,.2); 
            color:#fff; 
            border-radius:10px; 
            padding:12px 18px; 
            margin-bottom:18px; 
            transition: all .3s ease; 
        }
        footer .form-control:focus { 
            background: rgba(255,255,255,.15); 
            border-color: var(--gold); 
            box-shadow:0 0 0 .25rem rgba(201,168,110,.25); 
        }
        footer .btn-light { 
            background: var(--gold); 
            color:#fff; 
            border:none; 
            border-radius:50px; 
            padding:12px 30px; 
            font-size:1.05rem; 
            font-weight:500; 
            transition: all .3s ease; 
            text-transform:uppercase; 
            letter-spacing:.5px; 
            width:100%; 
        }
        footer .btn-light:hover { 
            background:#b8975e; 
            transform: translateY(-3px); 
            box-shadow:0 6px 18px rgba(0,0,0,.2); 
        }
        .social-icons { 
            display:flex; 
            gap:18px; 
            margin-top:25px; 
        }
        .social-icons a { 
            display:inline-flex; 
            align-items:center; 
            justify-content:center; 
            width:45px; 
            height:45px; 
            background: rgba(255,255,255,.1); 
            border-radius:50%; 
            color: var(--gold-light); 
            font-size:1.2rem; 
            transition: all .3s ease; 
        }
        .social-icons a:hover { 
            background: var(--gold); 
            color:#fff; 
            transform: translateY(-5px); 
        }
        .footer-bottom { 
            margin-top:60px; 
            padding-top:25px; 
            border-top:1px solid rgba(255,255,255,.15); 
            text-align:center; 
            font-size:1rem; 
            color: rgba(255,255,255,.7); 
        }

        /* Animations */
        @keyframes float { 0%{transform:translateY(0)} 50%{transform:translateY(-15px)} 100%{transform:translateY(0)} }
        .floating { animation: float 4s ease-in-out infinite; }
        .reveal { opacity:0; transform: translateY(30px); transition: all 1s ease; }
        .reveal.active { opacity:1; transform: translateY(0); }

        /* Responsive */
        @media (max-width: 992px) { 
            .section-hero h1 { font-size:3.2rem; } 
            .section-hero p { font-size:1.25rem; } 
            .section-about h2{font-size:2.4rem;} 
            .notification-body { flex-direction: column; text-align: center; }
            .notification-header { flex-direction: column; text-align: center; }
            .notification-header-content { justify-content: center; }
        }
        @media (max-width: 768px) { 
            .section-hero{ padding:140px 20px 90px; } 
            .section-hero h1{ font-size:2.7rem; } 
            .section-about{ padding:80px 0; } 
            .section-about .row{ flex-direction:column-reverse; } 
            .section-produits{ padding:80px 0; } 
            .section-produits h2{ font-size:2.4rem; } 
            .dashboard-btn { width: 100%; }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="bi bi-cupcake floating"></i> Douceurs & Délices
        </a>

        <!-- Bouton Panier + Dropdown utilisateur -->
        <div class="d-flex align-items-center ms-auto gap-3">
            <?php if ($role === 'client'): ?>
            <a href="/PATISSERIEV/src/views/front/commandes/mes_commandes.php"
               class="btn btn-outline-light btn-sm position-relative">
                <i class="bi bi-bag"></i> Mes commandes
                <?php if ($panierCount > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                    <?= (int)$panierCount ?>
                </span>
                <?php endif; ?>
            </a>
            <?php endif; ?>

            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle"
                   id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle me-2 fs-5"></i>
                    <strong><?= htmlspecialchars($prenom . ' ' . $nom) ?></strong>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="userDropdown">
                    <?php if ($role === 'client'): ?>
                    <li>
                        <a class="dropdown-item" href="/PATISSERIEV/src/views/front/commandes/mes_commandes.php">
                            <i class="bi bi-bag-check text-success"></i> Mes commandes
                        </a>
                    </li>
                    <?php endif; ?>
                    <li>
                        <a class="dropdown-item" href="/PATISSERIEV/src/views/front/login/edit.php">
                            <i class="bi bi-pencil-square text-primary"></i> Modifier le profil
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="/PATISSERIEV/src/controllers/logoutController.php">
                            <i class="bi bi-box-arrow-right"></i> Déconnexion
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Notification de rôle professionnelle - SEULEMENT POUR ADMIN ET PREPARATEUR -->
<?php if ($linkForRole && in_array($role, ['admin', 'preparateur'])): ?>
<div class="container">
    <div class="role-notification">
        <div class="notification-header">
            <div class="notification-header-content">
                <div class="role-icon 
                    <?= $role === 'admin' ? 'bg-gold' : 'bg-rose' ?>">
                    <?php if ($role === 'admin'): ?>
                        <i class="bi bi-shield-check fs-4 text-white"></i>
                    <?php else: ?>
                        <i class="bi bi-egg-fried fs-4 text-white"></i>
                    <?php endif; ?>
                </div>
                
                <div class="notification-text">
                    <h5>Accès privilégié</h5>
                    <p>Interface professionnelle</p>
                </div>
            </div>
            
            <div class="role-indicator">
                <i class="bi bi-person-gear"></i> 
                <?= ucfirst(htmlspecialchars($role)) ?>
            </div>
        </div>
        
        <div class="notification-body">
            <p class="notification-message">
                <i class="bi bi-info-circle me-1 text-gold"></i>
                Vous êtes connecté en tant que <strong><?= htmlspecialchars($role) ?></strong>.
                Accédez à votre espace professionnel pour gérer les opérations.
            </p>
            
            <a href="<?= $linkForRole ?>" class="dashboard-btn">
                <span>Tableau de bord</span>
                <i class="bi bi-arrow-right-short fs-5"></i>
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Flash messages -->
<?php if ($success || $error): ?>
<div class="container pt-3">
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle me-1"></i> <?= $success ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i> <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Hero Section -->
<section class="section-hero">
    <div class="container">
        <h1 class="animate__animated animate__fadeInDown">Artisanat Sucré, Passion au Quotidien</h1>
        <p class="animate__animated animate__fadeIn animate__delay-1s">Chaque pâtisserie est une œuvre d'art, créée avec amour, des ingrédients frais et une touche de magie.</p>
        <a href="#produits" class="btn btn-hero animate__animated animate__fadeInUp animate__delay-2s">Découvrir nos créations</a>
    </div>
</section>

<!-- About Section -->
<section id="about" class="section-about">
  <div class="container">
    <div class="row g-4 align-items-center">
      <div class="col-lg-6">
        <span class="about-badge mb-3"><i class="bi bi-patch-check-fill me-1"></i> Maison artisanale</span>
        <h2 class="fw-bold mb-3">Notre Pâtisserie</h2>
        <p class="text-muted">
          Chez <strong>Douceurs & Délices</strong>, nous revisitons les classiques français avec une sensibilité contemporaine.
          Ingrédients de saison, savoir-faire précis et goût du partage guident chacune de nos créations.
        </p>
        <div class="about-feats row g-3 mb-4">
          <div class="col-6"><div class="feat"><i class="bi bi-flower1 me-1"></i> Ingrédients de saison</div></div>
          <div class="col-6"><div class="feat"><i class="bi bi-heart-fill me-1"></i> Fait main chaque jour</div></div>
          <div class="col-6"><div class="feat"><i class="bi bi-award me-1"></i> Recettes signature</div></div>
          <div class="col-6"><div class="feat"><i class="bi bi-bag-heart me-1"></i> Click & collect</div></div>
        </div>
        <a href="#produits" class="btn btn-hero" style="box-shadow:none;"><i class="bi bi-emoji-heart-eyes me-1"></i> Se régaler</a>
      </div>
      <div class="col-lg-6">
        <div class="about-card reveal">
          <img src="/PATISSERIEV/src/views/front/home/images/image1.jpg" class="img-fluid" alt="Atelier Douceurs & Délices">
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Produits -->
<section class="section-produits" id="produits">
    <div class="container">
        <h2 class="text-center reveal">Nos Créations Gourmandes</h2>
        <div class="row g-5 mt-5">
            <?php if (empty($produits)): ?>
                <div class="col-12 text-center">
                    <p class="text-muted">Aucun produit disponible pour le moment.</p>
                </div>
            <?php else: ?>
                <?php foreach ($produits as $p): ?>
                    <div class="col-md-4 col-lg-3 reveal">
                        <div class="card card-produit">
                            <?php if ($p['nombre_produits'] > 15): ?>
                                <span class="produit-badge animate__animated animate__pulse animate__infinite">Populaire</span>
                            <?php elseif ($p['nombre_produits'] < 5): ?>
                                <span class="produit-badge" style="background: var(--rose-fonce);">Derniers exemplaires</span>
                            <?php endif; ?>
                            <img src="/PATISSERIEV/src/public/<?= htmlspecialchars($p['image_url']) ?>"
                                 alt="<?= htmlspecialchars($p['nom']) ?>"
                                 class="img-fluid">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?= htmlspecialchars($p['nom']) ?></h5>
                                <p class="prix"><i class="bi bi-currency-euro"></i> <?= number_format($p['prix'], 2, ',', ' ') ?></p>
                                <p class="card-text flex-grow-1"><?= htmlspecialchars(substr($p['description'], 0, 100)) ?>...</p>
                                <p class="stock"><i class="bi bi-inbox"></i> En stock : <strong><?= (int)$p['nombre_produits'] ?></strong></p>

                                <!-- Bouton Ajouter au panier -->
                                <?php if ($role === 'client'): ?>
                                <form method="post" action="/PATISSERIEV/src/controllers/commandeAdd.php" class="mt-auto">
                                  <input type="hidden" name="produit_id" value="<?= (int)$p['id'] ?>">
                                  <input type="hidden" name="qty" value="1">
                                  <button type="submit" class="btn btn-commander w-100">
                                    <i class="bi bi-cart-plus"></i> Ajouter au panier
                                  </button>
                                </form>
                                <?php else: ?>
                                  <button type="button" class="btn btn-commander w-100" disabled title="Réservé aux comptes client">
                                    <i class="bi bi-lock"></i> Ajouter au panier
                                  </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <div class="container">
        <div class="row gy-5">
            <div class="col-lg-4 col-md-6">
                <h5><i class="bi bi-shop me-2"></i>À propos</h5>
                <p>Douceurs & Délices est une pâtisserie artisanale située à Paris, spécialisée dans les desserts faits main avec des produits frais et locaux. Depuis 2010, nous créons des moments de bonheur sucré.</p>
                <div class="social-icons">
                    <a href="#"><i class="bi bi-facebook"></i></a>
                    <a href="#"><i class="bi bi-instagram"></i></a>
                    <a href="#"><i class="bi bi-pinterest"></i></a>
                    <a href="#"><i class="bi bi-tiktok"></i></a>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <h5><i class="bi bi-geo-alt me-2"></i>Nos adresses</h5>
                <ul>
                    <li><strong>Boutique principale</strong><br>18 Rue du Gourmet, 75008 Paris</li>
                    <li><strong>Atelier de création</strong><br>42 Avenue des Délices, 75016 Paris</li>
                    <li><strong>Espace événementiel</strong><br>7 Place du Bonheur, 75001 Paris</li>
                </ul>
                <h5 class="mt-4"><i class="bi bi-clock me-2"></i>Horaires</h5>
                <p>Lundi au Samedi : 8h - 20h<br>Dimanche : 9h - 18h</p>
            </div>
            <div class="col-lg-4 col-md-12">
                <h5><i class="bi bi-envelope-at me-2"></i>Contactez-nous</h5>
                <form>
                    <div class="mb-3">
                        <input type="text" class="form-control" placeholder="Nom complet" required>
                    </div>
                    <div class="mb-3">
                        <input type="email" class="form-control" placeholder="Email" required>
                    </div>
                    <div class="mb-3">
                        <textarea class="form-control" rows="4" placeholder="Votre message" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-light">Envoyer</button>
                </form>
            </div>
        </div>
        <div class="footer-bottom">
            <small>&copy; <?= date('Y') ?> Douceurs & Délices. Tous droits réservés. | Conçu avec passion ❤️</small>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Animation au défilement
    document.addEventListener('DOMContentLoaded', function() {
        const reveals = document.querySelectorAll('.reveal');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => { if (entry.isIntersecting) entry.target.classList.add('active'); });
        }, { threshold: 0.1 });
        reveals.forEach(reveal => observer.observe(reveal));
    });
</script>
</body>
</html>
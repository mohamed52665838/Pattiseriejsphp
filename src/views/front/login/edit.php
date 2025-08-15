<?php
session_start();
if (!isset($_SESSION['user'])) {
  header("Location: /PATISSERIEV/src/views/front/login/index.php");
  exit();
}

require_once __DIR__ . '/../../../controllers/userController.php';
$ctl = new UserController();

$uid  = (int)($_SESSION['user']['id'] ?? 0);
$role = strtolower($_SESSION['user']['role'] ?? 'client');

if ($uid <= 0) {
  header("Location: /PATISSERIEV/src/views/front/login/index.php");
  exit();
}

// Recharger depuis la DB (pour afficher les infos fraîches)
$userRow = $ctl->find($uid);
if (!$userRow) {
  header("Location: /PATISSERIEV/src/views/front/login/index.php");
  exit();
}

$success = isset($_GET['success']) ? htmlspecialchars($_GET['success']) : '';
$error   = isset($_GET['error'])   ? htmlspecialchars($_GET['error'])   : '';

$prenom = $userRow['prenom'] ?? '';
$nom    = $userRow['nom'] ?? '';
$email  = $userRow['email'] ?? '';
$roleDb = strtolower($userRow['role'] ?? $role);
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Mon profil — Douceurs & Délices</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
  <style>
    :root{ --rose-pastel:#f8e6e9; --chocolat:#3d2a1d; --creme:#fffaf3; --rose-fonce:#d4a5a9; --gold:#c9a86e; --gold-light:#e3cda5; }
    body{ font-family:'Poppins',sans-serif; background:linear-gradient(135deg,var(--rose-pastel),var(--creme)); color:var(--chocolat); }
    .navbar{ background:linear-gradient(90deg,var(--chocolat),#5e4533); box-shadow:0 4px 20px rgba(0,0,0,.15); }
    .navbar-brand{ font-weight:800; color:#fff!important; display:flex; gap:.6rem; align-items:center; }
    .navbar-brand i{ color:var(--gold-light); }

    .wrap{ max-width: 920px; margin: 40px auto; }
    .profile-card{
      background:#fff; border:none; border-radius:22px; overflow:hidden;
      box-shadow:0 18px 40px rgba(0,0,0,.10);
      border:1px solid rgba(0,0,0,.04);
    }
    .profile-header{
      background:
        radial-gradient(900px 180px at 0% 0%, rgba(201,168,110,.20) 0%, transparent 60%),
        radial-gradient(900px 180px at 100% 0%, rgba(212,165,169,.20) 0%, transparent 60%),
        linear-gradient(135deg,#fff,#fffaf3);
      padding:28px;
    }
    .avatar{
      width:72px; height:72px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center;
      background:var(--rose-pastel); color:#7a5b1f; font-size:28px; font-weight:800; border:2px solid #fff; box-shadow:0 8px 20px rgba(0,0,0,.08);
    }
    .role-badge{
      background:rgba(201,168,110,.12); color:#7a5b1f; border:1px solid rgba(201,168,110,.35); border-radius:999px; padding:.35rem .7rem; font-weight:600;
    }
    .profile-body{ padding: 28px; }
    .form-control, .form-select{ border-radius:14px; border:1px solid rgba(0,0,0,.12); }
    .form-control:focus{ box-shadow:0 0 0 .25rem rgba(201,168,110,.25); border-color:var(--gold); }
    .btn-choco{ background:var(--chocolat); color:#fff; border:none; border-radius:999px; }
    .btn-choco:hover{ filter:brightness(.95); }
    .btn-outline-choco{ border-color:var(--chocolat); color:var(--chocolat); border-radius:999px; }
    .btn-outline-choco:hover{ background:var(--chocolat); color:#fff; }
    .help{ font-size:.9rem; color:#8a8a8a; }
    .card-foot{ background:#fff; border-top:1px solid rgba(0,0,0,.05); padding:18px 28px; }
    .toggle-eye{ border-top-left-radius:0; border-bottom-left-radius:0; }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg py-3">
  <div class="container">
    <a class="navbar-brand" href="/PATISSERIEV/src/views/front/home/index.php">
      <i class="bi bi-cupcake"></i> Douceurs & Délices
    </a>
    <div class="ms-auto">
      <a class="btn btn-outline-light btn-sm" href="/PATISSERIEV/src/views/front/home/index.php">
        <i class="bi bi-house-door"></i> Accueil
      </a>
    </div>
  </div>
</nav>

<div class="container wrap">
  <?php if ($success): ?>
    <div class="alert alert-success"><i class="bi bi-check-circle"></i> <?= $success ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?= $error ?></div>
  <?php endif; ?>

  <div class="card profile-card">
    <div class="profile-header d-flex align-items-center gap-3">
      <div class="avatar"><?= strtoupper(substr($prenom ?: $nom, 0, 1)) ?></div>
      <div>
        <h1 class="h4 m-0"><?= htmlspecialchars(trim($prenom.' '.$nom)) ?></h1>
        <div class="help"><?= htmlspecialchars($email) ?></div>
      </div>
      <div class="ms-auto">
        <span class="role-badge"><i class="bi bi-person-gear me-1"></i><?= ucfirst($roleDb) ?></span>
      </div>
    </div>

    <form method="post" action="/PATISSERIEV/src/controllers/editProfilController.php" class="profile-body" id="editForm" novalidate>
      <input type="hidden" name="id" value="<?= (int)$uid ?>">
      <!-- On n’autorise pas le changement de rôle ici -->
      <input type="hidden" name="role" value="<?= htmlspecialchars($roleDb) ?>">

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold"><i class="bi bi-person-badge"></i> Nom</label>
          <input type="text" name="nom" id="nom" class="form-control" value="<?= htmlspecialchars($nom) ?>" required>
          <div class="invalid-feedback">Le nom doit contenir au moins 4 caractères.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold"><i class="bi bi-person"></i> Prénom</label>
          <input type="text" name="prenom" id="prenom" class="form-control" value="<?= htmlspecialchars($prenom) ?>" required>
          <div class="invalid-feedback">Le prénom doit contenir au moins 4 caractères.</div>
        </div>
        <div class="col-md-8">
          <label class="form-label fw-semibold"><i class="bi bi-envelope"></i> Email</label>
          <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($email) ?>" required>
          <div class="help mt-1">Utilisez votre adresse Gmail (ex: nom@gmail.com).</div>
          <div class="invalid-feedback">Veuillez saisir un email Gmail valide.</div>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold"><i class="bi bi-award"></i> Rôle</label>
          <input type="text" class="form-control" value="<?= ucfirst($roleDb) ?>" disabled>
        </div>
      </div>

      <hr class="my-4">

      <h6 class="fw-bold mb-3"><i class="bi bi-lock"></i> Sécurité</h6>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Nouveau mot de passe (optionnel)</label>
          <div class="input-group">
            <input type="password" name="password" id="password" class="form-control" placeholder="Laisser vide pour ne pas changer">
            <button type="button" class="btn btn-outline-secondary toggle-eye" id="togglePassword"><i class="bi bi-eye"></i></button>
            <div class="invalid-feedback">Au moins 8 caractères si vous le changez.</div>
          </div>
          <div class="help mt-1">Laissez vide si vous ne souhaitez pas le modifier.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-semibold">Confirmer le mot de passe</label>
          <div class="input-group">
            <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Répétez le nouveau mot de passe">
            <button type="button" class="btn btn-outline-secondary toggle-eye" id="toggleConfirm"><i class="bi bi-eye"></i></button>
            <div class="invalid-feedback">Les mots de passe ne correspondent pas.</div>
          </div>
        </div>
      </div>

      <div class="card-foot d-flex justify-content-end gap-2">
        <a href="/PATISSERIEV/src/views/front/home/index.php" class="btn btn-outline-choco">
          <i class="bi bi-arrow-left"></i> Annuler
        </a>
        <button type="submit" class="btn btn-choco">
          <i class="bi bi-save2"></i> Enregistrer
        </button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Afficher/cacher MDP
document.getElementById('togglePassword').addEventListener('click', function(){
  const i = document.getElementById('password');
  const icon = this.querySelector('i');
  i.type = i.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('bi-eye'); icon.classList.toggle('bi-eye-slash');
});
document.getElementById('toggleConfirm').addEventListener('click', function(){
  const i = document.getElementById('confirm_password');
  const icon = this.querySelector('i');
  i.type = i.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('bi-eye'); icon.classList.toggle('bi-eye-slash');
});

// Validation client simple
document.getElementById('editForm').addEventListener('submit', function(e){
  let ok = true;

  const nom = document.getElementById('nom');
  if (nom.value.trim().length < 4) { nom.classList.add('is-invalid'); ok = false; } else nom.classList.remove('is-invalid');

  const prenom = document.getElementById('prenom');
  if (prenom.value.trim().length < 4) { prenom.classList.add('is-invalid'); ok = false; } else prenom.classList.remove('is-invalid');

  const email = document.getElementById('email');
  const val = email.value.trim().toLowerCase();
  if (!val.includes('@') || !val.endsWith('@gmail.com')) { email.classList.add('is-invalid'); ok = false; } else email.classList.remove('is-invalid');

  const p1 = document.getElementById('password').value.trim();
  const p2 = document.getElementById('confirm_password').value.trim();
  if (p1 !== '' && p1.length < 8) { document.getElementById('password').classList.add('is-invalid'); ok = false; }
  else { document.getElementById('password').classList.remove('is-invalid'); }
  if (p1 !== '' && p1 !== p2) { document.getElementById('confirm_password').classList.add('is-invalid'); ok = false; }
  else { document.getElementById('confirm_password').classList.remove('is-invalid'); }

  if (!ok) { e.preventDefault(); e.stopPropagation(); }
});
</script>
</body>
</html>

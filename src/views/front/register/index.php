<?php
session_start();

// ✅ Si déjà connecté, on renvoie vers l'accueil
if (isset($_SESSION['user'])) {
    header("Location: ../home/index.php");
    exit();
}

require_once '../../../controllers/userController.php';
require_once '../../../models/User.php';

$ctl = new UserController();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom      = trim($_POST['nom'] ?? '');
    $prenom   = trim($_POST['prenom'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // 🔒 Rôle forcé côté serveur
    $role     = 'client';

    // ====== Validations ======
    if (mb_strlen($nom) < 4)           $errors['nom'] = "Le nom doit contenir au moins 4 caractères.";
    if (mb_strlen($prenom) < 4)        $errors['prenom'] = "Le prénom doit contenir au moins 4 caractères.";

    // Email : à toi de choisir - ici on garde la contrainte gmail, mais on la rend plus robuste
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with(strtolower($email), '@gmail.com')) {
        $errors['email'] = "Veuillez renseigner un email Gmail valide.";
    }

    if (strlen($password) < 8)         $errors['password'] = "Le mot de passe doit contenir au moins 8 caractères.";
    if ($confirm !== $password)        $errors['confirm'] = "Les mots de passe ne correspondent pas.";

    if (empty($errors)) {
        try {
            // ⚠️ IMPORTANT: ordre des paramètres (nom, prenom, email, role, password)
            $user = new User($nom, $prenom, $email, $role, $password);

            $ctl->add($user);

            header("Location: ../login/index.php?success=" . urlencode("✅ Compte créé avec succès. Vous pouvez maintenant vous connecter."));
            exit();
        } catch (PDOException $e) {
            // 23000 = violation contrainte (ex: email unique)
            if ((string)$e->getCode() === '23000') { 
                $errors['email'] = "⚠️ Cet email est déjà utilisé. Veuillez en choisir un autre.";
            } else {
                // Tu peux aussi loguer $e->getMessage() dans error_log
                $errors['db'] = "Une erreur s'est produite. Veuillez réessayer.";
            }
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Créer un compte — Douceurs & Délices</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root { --rose-pastel:#f8d7da; --chocolat:#5c4033; --creme:#fff8e7; --rose-fonce:#e5989b; }
body { background: radial-gradient(circle at top left, var(--rose-pastel), var(--creme)); font-family:'Segoe UI', sans-serif; }
.navbar { background: linear-gradient(90deg, var(--rose-fonce), var(--chocolat)); }
.navbar-brand { color:white !important; font-weight:bold; display:flex; align-items:center; gap:.5rem; }
.card { border-radius:15px; border:1px solid rgba(92,64,51,.15); box-shadow:0 6px 15px rgba(92,64,51,.1); }
.card-header { background: linear-gradient(135deg, var(--rose-pastel), var(--rose-fonce)); color:var(--chocolat); font-size:1.3rem; font-weight:bold; text-align:center; }
.btn-primary { background: linear-gradient(135deg, var(--rose-fonce), var(--chocolat)); border:none; border-radius:25px; font-weight:bold; }
.btn-primary:hover { opacity:.9; }
.form-control { border-radius:12px; border:1px solid var(--rose-fonce); }
label { font-weight:500; color:var(--chocolat); }
.invalid-feedback { font-size:.9em; }
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="../home/index.php">
      <i class="bi bi-cupcake"></i> Douceurs & Délices
      <span class="badge bg-light text-dark">Inscription</span>
    </a>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-header">
          <i class="bi bi-person-plus"></i> Créer un compte
        </div>
        <div class="card-body p-4">

          <?php if (isset($errors['db'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errors['db']) ?></div>
          <?php endif; ?>

          <form id="registerForm" method="post" novalidate>
            <!-- Nom -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person-badge"></i> Nom</label>
              <input type="text" name="nom" id="nom" class="form-control <?= isset($errors['nom'])?'is-invalid':'' ?>" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
              <div class="invalid-feedback"><?= $errors['nom'] ?? "Le nom doit contenir au moins 4 caractères." ?></div>
            </div>

            <!-- Prénom -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person"></i> Prénom</label>
              <input type="text" name="prenom" id="prenom" class="form-control <?= isset($errors['prenom'])?'is-invalid':'' ?>" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
              <div class="invalid-feedback"><?= $errors['prenom'] ?? "Le prénom doit contenir au moins 4 caractères." ?></div>
            </div>

            <!-- Email -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-envelope"></i> Email</label>
              <input type="email" name="email" id="email" class="form-control <?= isset($errors['email'])?'is-invalid':'' ?>" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
              <div class="invalid-feedback"><?= $errors['email'] ?? "Veuillez renseigner un email Gmail valide." ?></div>
            </div>

            <!-- Rôle (affiché en lecture seule, mais ignoré côté serveur) -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person-gear"></i> Rôle</label>
              <input type="text" class="form-control" value="client" disabled>
            </div>

            <!-- Mot de passe -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-lock"></i> Mot de passe</label>
              <div class="input-group">
                <input type="password" name="password" id="password" class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>">
                <button type="button" class="btn btn-outline-secondary" id="togglePassword"><i class="bi bi-eye"></i></button>
              </div>
              <div class="invalid-feedback"><?= $errors['password'] ?? "Le mot de passe doit contenir au moins 8 caractères." ?></div>
            </div>

            <!-- Confirmation -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-lock-fill"></i> Confirmer le mot de passe</label>
              <div class="input-group">
                <input type="password" name="confirm_password" id="confirm_password" class="form-control <?= isset($errors['confirm'])?'is-invalid':'' ?>">
                <button type="button" class="btn btn-outline-secondary" id="toggleConfirm"><i class="bi bi-eye"></i></button>
              </div>
              <div class="invalid-feedback"><?= $errors['confirm'] ?? "Les mots de passe ne correspondent pas." ?></div>
            </div>

            <button type="submit" class="btn btn-primary w-100">Créer le compte</button>

            <div class="text-center mt-3">
              <small class="text-muted">
                Déjà un compte ? 
                <a href="../login/index.php" class="fw-semibold text-decoration-none text-primary">Se connecter</a>
              </small>
            </div>
          </form>

        </div>
      </div>

    </div>
  </div>
</div>

<script>
document.getElementById('togglePassword').addEventListener('click', function() {
  const pwd = document.getElementById('password');
  const icon = this.querySelector('i');
  pwd.type = pwd.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('bi-eye'); icon.classList.toggle('bi-eye-slash');
});
document.getElementById('toggleConfirm').addEventListener('click', function() {
  const pwd = document.getElementById('confirm_password');
  const icon = this.querySelector('i');
  pwd.type = pwd.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('bi-eye'); icon.classList.toggle('bi-eye-slash');
});

// Validation client simple
document.getElementById('registerForm').addEventListener('submit', function(e) {
  let valid = true;

  const nom = document.getElementById('nom');
  if (nom.value.trim().length < 4) { nom.classList.add('is-invalid'); valid = false; } else nom.classList.remove('is-invalid');

  const prenom = document.getElementById('prenom');
  if (prenom.value.trim().length < 4) { prenom.classList.add('is-invalid'); valid = false; } else prenom.classList.remove('is-invalid');

  const email = document.getElementById('email');
  const eml = email.value.trim().toLowerCase();
  if (!eml.endsWith('@gmail.com')) { email.classList.add('is-invalid'); valid = false; } else email.classList.remove('is-invalid');

  const password = document.getElementById('password');
  if (password.value.trim().length < 8) { password.classList.add('is-invalid'); valid = false; } else password.classList.remove('is-invalid');

  const confirm = document.getElementById('confirm_password');
  if (confirm.value.trim() !== password.value.trim()) { confirm.classList.add('is-invalid'); valid = false; } else confirm.classList.remove('is-invalid');

  if (!valid) { e.preventDefault(); e.stopPropagation(); }
});
</script>
</body>
</html>

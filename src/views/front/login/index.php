<?php
session_start();

// ✅ si déjà connecté on va direct vers Home
if (isset($_SESSION['user'])) {
    header("Location: /PATISSERIEV/src/views/front/home/index.php");
    exit();
}

$errors = [];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Connexion — Douceurs & Délices</title>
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
.form-control {
  border-radius: 12px;
  border: 1px solid var(--rose-fonce);
}
label {
  font-weight: 500;
  color: var(--chocolat);
}
.invalid-feedback {
  font-size: 0.9em;
}
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="/PATISSERIEV/src/views/front/home/index.php">
      <i class="bi bi-cupcake"></i> Douceurs & Délices
      <span class="badge bg-light text-dark">Connexion</span>
    </a>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-5">
      <div class="card">
        <div class="card-header">
          <i class="bi bi-box-arrow-in-right"></i> Connexion
        </div>
        <div class="card-body p-4">

          <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
          <?php endif; ?>
          <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
          <?php endif; ?>

          <form id="loginForm" method="post" action="/PATISSERIEV/src/controllers/loginController.php" novalidate>

            <div class="mb-3">
              <label for="email" class="form-label"><i class="bi bi-envelope"></i> Email</label>
              <input type="email" name="email" id="email"
                class="form-control <?= isset($errors['email'])?'is-invalid':'' ?>"
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
              <div class="invalid-feedback"><?= $errors['email'] ?? "Veuillez entrer un email valide." ?></div>
            </div>

            <div class="mb-3">
              <label for="password" class="form-label"><i class="bi bi-lock"></i> Mot de passe</label>
              <div class="input-group">
                <input type="password" name="password" id="password"
                  class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>">
                <button type="button" class="btn btn-outline-secondary" id="togglePassword">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
              <div class="invalid-feedback"><?= $errors['password'] ?? "Le mot de passe doit contenir au moins 8 caractères." ?></div>
            </div>

            <div class="d-flex justify-content-between mb-3">
              <div class="form-check">
                <input type="checkbox" name="remember" class="form-check-input" id="remember">
                <label for="remember" class="form-check-label">Se souvenir de moi</label>
              </div>
              <a href="#" class="text-decoration-none" style="color: var(--rose-fonce);">Mot de passe oublié ?</a>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2">Se connecter</button>
          </form>

          <div class="mt-4 text-center">
            <p>Pas de compte ? <a href="/PATISSERIEV/src/views/front/register/index.php" class="fw-bold" style="color: var(--rose-fonce);">Créer un compte</a></p>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePassword').addEventListener('click', function() {
  const pwd = document.getElementById('password');
  const icon = this.querySelector('i');
  pwd.type = pwd.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('bi-eye');
  icon.classList.toggle('bi-eye-slash');
});

document.getElementById('loginForm').addEventListener('submit', function(e) {
  let valid = true;

  const email = document.getElementById('email');
  if (!email.value || !email.value.includes('@') || !email.value.includes('.')) {
    email.classList.add('is-invalid');
    valid = false;
  } else {
    email.classList.remove('is-invalid');
  }

  const password = document.getElementById('password');
  if (password.value.trim().length < 8) {
    password.classList.add('is-invalid');
    valid = false;
  } else {
    password.classList.remove('is-invalid');
  }

  if (!valid) {
    e.preventDefault();
    e.stopPropagation();
  }
});
</script>
</body>
</html>

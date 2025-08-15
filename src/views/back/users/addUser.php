<?php
require_once '../../../controllers/userController.php';
require_once '../../../models/User.php';

$ctl = new UserController();
$editUser = null;
$errors = [];

/* ---- MODE ÉDITION ---- */
if (isset($_GET['id'])) {
    $editUser = $ctl->find((int)$_GET['id']);
    if (!$editUser) {
        header('Location: indexUsers.php?msg=' . urlencode("Personne introuvable."));
        exit;
    }
}

/* ---- SUBMIT ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    // Récupération + sanitation
    $nom      = trim($_POST['nom'] ?? '');
    $prenom   = trim($_POST['prenom'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $role     = strtolower(trim($_POST['role'] ?? 'client'));
    $password = (string)($_POST['password'] ?? '');

    // Validation serveur (ne JAMAIS faire confiance au JS)
    if (mb_strlen($nom) < 4)    $errors['nom'] = "Le nom doit contenir au moins 4 caractères.";
    if (mb_strlen($prenom) < 4) $errors['prenom'] = "Le prénom doit contenir au moins 4 caractères.";

    // Email valide (+ règle Gmail si tu veux la conserver partout)
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Email invalide.";
    } elseif (!str_ends_with(strtolower($email), '@gmail.com')) {
        $errors['email'] = "L'email doit être un Gmail (@gmail.com).";
    }

    // Rôle autorisé
    if (!in_array($role, ['client','preparateur','admin'], true)) {
        $role = 'client';
    }

    // Mot de passe (obligatoire en add ; optionnel en update)
    if ($_POST['action'] === 'add') {
        if (mb_strlen($password) < 8) $errors['password'] = "Mot de passe: 8 caractères minimum.";
    } else { // update
        if ($password !== '' && mb_strlen($password) < 8) {
            $errors['password'] = "Mot de passe: 8 caractères minimum si vous le changez.";
        }
    }

    if (empty($errors)) {
        try {
            // ⚠️ ORDRE CORRECT: ($nom,$prenom,$email,$role,$password)
            $u = new User($nom, $prenom, $email, $role, $password);

            if ($_POST['action'] === 'add') {
                $ctl->add($u);
                header('Location: indexUsers.php?msg=' . urlencode("🍰 Membre ajouté avec succès."));
                exit;
            } else {
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) throw new Exception("ID invalide.");
                $ctl->update($u, $id);
                header('Location: indexUsers.php?msg=' . urlencode("🎂 Informations mises à jour."));
                exit;
            }
        } catch (PDOException $e) {
            // 23000 = contrainte (UNIQUE email)
            if ((string)$e->getCode() === '23000') {
                $errors['email'] = "⚠️ Cet email est déjà utilisé.";
            } else {
                $errors['db'] = "Erreur système: " . $e->getMessage();
            }
        } catch (Exception $e) {
            $errors['db'] = $e->getMessage();
        }
    }
}
?>

<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title><?= $editUser ? 'Modifier un membre' : 'Ajouter un membre' ?> — Douceurs & Délices</title>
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
      <span class="badge-soft">Gestion équipe & clients</span>
    </a>
    <div class="ms-auto">
      <a href="indexUsers.php" class="btn btn-light btn-sm">
        <i class="bi bi-arrow-left"></i> Retour
      </a>
    </div>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-6">

      <div class="card">
        <div class="card-header">
          <?= $editUser ? 'Modifier un membre' : 'Ajouter un membre' ?> <i class="bi bi-egg-fried"></i>
        </div>
        <div class="card-body p-4">

          <form id="userForm" method="post" novalidate>
            <?php if ($editUser): ?>
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int)$editUser['id'] ?>">
            <?php else: ?>
              <input type="hidden" name="action" value="add">
            <?php endif; ?>

            <!-- Nom -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person-badge"></i> Nom</label>
              <input name="nom" id="nom" class="form-control" required
                     value="<?= htmlspecialchars($editUser['nom'] ?? '') ?>">
              <div class="invalid-feedback">Le nom doit contenir au moins 4 caractères.</div>
            </div>

            <!-- Prénom -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person"></i> Prénom</label>
              <input name="prenom" id="prenom" class="form-control" required
                     value="<?= htmlspecialchars($editUser['prenom'] ?? '') ?>">
              <div class="invalid-feedback">Le prénom doit contenir au moins 4 caractères.</div>
            </div>

            

            <!-- Email -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-envelope-heart"></i> Email</label>
              <input name="email" id="email" type="email" 
  class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
  value="<?= htmlspecialchars($_POST['email'] ?? ($editUser['email'] ?? '')) ?>">
<div class="invalid-feedback">
  <?= htmlspecialchars($errors['email'] ?? "L'email doit contenir '@gmail.com'.") ?>
</div>

            <!-- Rôle -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person-gear"></i> Rôle</label>
              <select name="role" class="form-select" required>
                <?php
                  $roles = ['client'=>'client', 'preparateur'=>'preparateur', 'admin'=>'admin'];
                  $cur = $editUser['role'] ?? 'client';
                  foreach ($roles as $value => $label) {
                    $sel = $value === $cur ? 'selected' : '';
                    echo "<option $sel value=\"$value\">$label</option>";
                  }
                ?>
              </select>
            </div>

            <!-- Mot de passe -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-lock-fill"></i> Mot de passe</label>
              <input type="password" name="password" id="password" class="form-control"
                     placeholder="<?= $editUser ? 'Laisser vide pour garder l\'ancien' : '' ?>">
              <div class="invalid-feedback">Le mot de passe doit contenir au moins 8 caractères.</div>
            </div>

            <div class="d-flex gap-2 mt-4">
              <button type="submit" class="btn btn-primary flex-grow-1">
                <?= $editUser ? '💾 Enregistrer' : '➕ Ajouter' ?>
              </button>
              <a href="indexUsers.php" class="btn btn-outline-secondary flex-grow-1">↩ Retour</a>
            </div>
          </form>

        </div>
      </div>

    </div>
  </div>
</div>

<script>
document.getElementById('userForm').addEventListener('submit', function(e) {
  let valid = true;

  const nom = document.getElementById('nom');
  if (nom.value.trim().length < 4) {
    nom.classList.add('is-invalid');
    valid = false;
  } else {
    nom.classList.remove('is-invalid');
  }

  const prenom = document.getElementById('prenom');
  if (prenom.value.trim().length < 4) {
    prenom.classList.add('is-invalid');
    valid = false;
  } else {
    prenom.classList.remove('is-invalid');
  }

  const email = document.getElementById('email');
  if (!email.value.includes('@gmail.com')) {
    email.classList.add('is-invalid');
    valid = false;
  } else {
    email.classList.remove('is-invalid');
  }

  const password = document.getElementById('password');
  <?php if (!$editUser): ?>
    if (password.value.trim().length < 8) {
      password.classList.add('is-invalid');
      valid = false;
    } else {
      password.classList.remove('is-invalid');
    }
  <?php else: ?>
    if (password.value.trim() !== '' && password.value.trim().length < 8) {
      password.classList.add('is-invalid');
      valid = false;
    } else {
      password.classList.remove('is-invalid');
    }
  <?php endif; ?>

  if (!valid) {
    e.preventDefault();
    e.stopPropagation();
  }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

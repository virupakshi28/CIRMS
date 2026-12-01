<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

if (Auth::isLoggedIn()) {
    redirect(BASE_URL . 'dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (empty($username) || empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check uniqueness
        $stmt = db()->prepare("SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1");
        $stmt->execute([$email, $username]);
        if ($stmt->fetch()) {
            $error = 'Email or username is already taken.';
        } else {
            $stmt = db()->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'user')");
            $stmt->execute([$username, $email, Auth::hashPassword($password)]);
            flashSet('success', 'Account created! Please sign in.');
            redirect(BASE_URL . 'login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign Up — CIRMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <span class="shield">🛡️</span>
      <h1>Create Account</h1>
      <p>Join CIRMS as a User</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?= e($error) ?></div>
    <?php endif; ?>

    <?php $flash = flashGet(); if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <form method="POST" action="" id="register-form" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

      <div class="form-group">
        <label class="form-label" for="register-username">Username</label>
        <input type="text" id="register-username" name="username" class="form-control"
               placeholder="johndoe" required autocomplete="off"
               readonly onfocus="this.removeAttribute('readonly')"
               value="<?= e($_POST['username'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label class="form-label" for="register-email">Email Address</label>
        <input type="email" id="register-email" name="email" class="form-control"
               placeholder="you@company.com" required autocomplete="off"
               readonly onfocus="this.removeAttribute('readonly')"
               value="<?= e($_POST['email'] ?? '') ?>">
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="register-password">Password</label>
          <input type="password" id="register-password" name="password" class="form-control"
                 placeholder="Min. 8 chars" required autocomplete="new-password"
                 readonly onfocus="this.removeAttribute('readonly')">
          <button type="button" class="btn btn-secondary btn-sm toggle-password" data-target="password" style="margin-top:8px">Show Password</button>
        </div>
        <div class="form-group">
          <label class="form-label" for="register-confirm-password">Confirm Password</label>
          <input type="password" id="register-confirm-password" name="confirm_password" class="form-control"
                 placeholder="Repeat password" required autocomplete="new-password"
                 readonly onfocus="this.removeAttribute('readonly')">
          <button type="button" class="btn btn-secondary btn-sm toggle-password" data-target="confirm_password" style="margin-top:8px">Show Password</button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;padding:10px">
        Create Account →
      </button>
    </form>

    <div class="auth-divider">Already have an account?</div>
    <a href="login.php" class="btn btn-secondary w-full" style="justify-content:center">Sign In</a>
    <div style="text-align:center;margin-top:14px;">
      <a href="index.php" style="font-size:12px;color:var(--text-dim)">← Back to home</a>
    </div>
  </div>
</div>

<script>
  document.querySelectorAll('.toggle-password').forEach(function(button) {
    button.addEventListener('click', function() {
      var target = this.dataset.target;
      var field = document.querySelector('[name="' + target + '"]');
      if (!field) return;
      if (field.type === 'password') {
        field.type = 'text';
        this.textContent = 'Hide Password';
      } else {
        field.type = 'password';
        this.textContent = 'Show Password';
      }
    });
  });
</script>
</body>
</html>

<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

if (Auth::isLoggedIn()) {
    redirect(BASE_URL . 'dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (!Auth::login($email, $password)) {
        $error = 'Invalid credentials or account is disabled.';
    } else {
        redirect(BASE_URL . 'dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Cyber Incident Response Management System</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <span class="shield">🛡️</span>
      <h1>Cyber Incident Response Management System</h1>
      <p>Sign in to your account</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?= e($error) ?></div>
    <?php endif; ?>

    <?php $flash = flashGet(); if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <form method="POST" action="" id="login-form" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

      <div class="form-group">
        <label class="form-label" for="login-email">Email Address</label>
        <input type="email" id="login-email" name="email" class="form-control"
               placeholder="you@company.com" required
               autocomplete="off" autocapitalize="off" spellcheck="false"
               readonly onfocus="this.removeAttribute('readonly')"
               value="<?= e($_POST['email'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label class="form-label" for="login-password">Password</label>
        <input type="password" id="login-password" name="password" class="form-control"
               placeholder="••••••••" required
               autocomplete="off"
               readonly onfocus="this.removeAttribute('readonly')">
        <button type="button" class="btn btn-secondary btn-sm toggle-password" data-target="password" style="margin-top:8px">Show Password</button>
      </div>

      <button type="submit" class="btn btn-primary w-full" style="justify-content:center;padding:10px">
        Sign In →
      </button>
    </form>

    <div class="auth-divider">Don't have an account?</div>
    <a href="register.php" class="btn btn-secondary w-full" style="justify-content:center">Create Account</a>
    <div style="text-align:center;margin-top:14px;">
      <a href="forgot_password.php" style="font-size:12px;color:var(--accent)">Forgot password?</a>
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

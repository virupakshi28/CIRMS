<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

Auth::requireRole('admin');
$user  = Auth::currentUser();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? '';

    $validRoles = ['analyst', 'user'];
    if (empty($username) || empty($email) || empty($password) || empty($role)) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } elseif (!in_array($role, $validRoles)) {
        $error = 'Invalid role.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $stmt = db()->prepare("SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1");
        $stmt->execute([$email, $username]);
        if ($stmt->fetch()) {
            $error = 'Email or username already in use.';
        } else {
            $stmt = db()->prepare("INSERT INTO users (username, email, password_hash, role, created_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$username, $email, Auth::hashPassword($password), $role, $user['id']]);
            $newId = db()->lastInsertId();
            Auth::logAudit($user['id'], 'create_account', 'users', (int)$newId, "Created $role account: $username");
            flashSet('success', "Account for '$username' ($role) created successfully.");
            redirect(BASE_URL . 'admin/accounts.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account — CIRMS</title>
  <link rel="stylesheet" href="../../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="app-layout">
  <?php require_once __DIR__ . '/../../includes/layout/sidebar.php'; ?>
  <main class="main-content">
    <div class="topbar">
      <div class="topbar-title">➕ Create Account</div>
      <div class="topbar-actions">
        <a href="accounts.php" class="btn btn-secondary btn-sm">← All Accounts</a>
      </div>
    </div>
    <div class="page-body" style="max-width:560px">
      <?php if ($error): ?>
      <div class="alert alert-danger">⚠️ <?= e($error) ?></div>
      <?php endif; ?>

      <div class="card">
        <div class="alert alert-info" style="margin-bottom:18px">
          ℹ️ As Admin, you can create <strong>Analyst</strong> or <strong>User</strong> accounts. Users can also self-register through the public sign-up page.
        </div>

        <form method="POST" action="">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

          <div class="form-group">
            <label class="form-label">Role *</label>
            <select name="role" class="form-control" required>
              <option value="">— Select Role —</option>
              <option value="analyst" <?= ($_POST['role']??'')==='analyst'?'selected':'' ?>>Analyst (Employee)</option>
              <option value="user"    <?= ($_POST['role']??'')==='user'?'selected':'' ?>>User</option>
            </select>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Username *</label>
              <input type="text" name="username" class="form-control"
                     placeholder="johndoe" required
                     value="<?= e($_POST['username'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Email *</label>
              <input type="email" name="email" class="form-control"
                     placeholder="user@company.com" required
                     value="<?= e($_POST['email'] ?? '') ?>">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Temporary Password *</label>
            <input type="password" name="password" class="form-control"
                   placeholder="Min. 8 characters" required autocomplete="new-password">
            <button type="button" class="btn btn-secondary btn-sm toggle-password" data-target="password" style="margin-top:8px">Show Password</button>
            <div style="font-size:12px;color:var(--text-muted);margin-top:4px">
              Share this password with the user securely. Advise them to change it on first login.
            </div>
          </div>

          <div style="display:flex;gap:10px">
            <button type="submit" class="btn btn-primary">Create Account</button>
            <a href="accounts.php" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </main>
</div>
<script>
  document.querySelectorAll('.toggle-password').forEach(function(button) {
    button.addEventListener('click', function() {
      var target = this.dataset.target;
      var field = document.querySelector('[name="' + target + '"]');
      if (!field) return;
      if (field.type === 'password' || field.type === 'text') {
        if (field.type === 'password') {
          field.type = 'text';
          this.textContent = 'Hide Password';
        } else {
          field.type = 'password';
          this.textContent = 'Show Password';
        }
      }
    });
  });
</script>
</body>
</html>

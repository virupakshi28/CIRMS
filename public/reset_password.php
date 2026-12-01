<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();
    $email = trim($_POST['email'] ?? '');
    $otp = trim($_POST['otp'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($email) || empty($otp)) {
        $error = 'Email and OTP are required.';
    } elseif (empty($password)) {
        $error = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        // Validate OTP
        $stmt = db()->prepare("
            SELECT prt.user_id, u.username 
            FROM password_reset_tokens prt 
            JOIN users u ON prt.user_id = u.id 
            WHERE prt.otp = ? AND prt.expires_at > NOW()
        ");
        $stmt->execute([$otp]);
        $resetData = $stmt->fetch();
        
        if (!$resetData) {
            $error = 'Invalid or expired OTP.';
        } else {
            // Update password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = db()->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $resetData['user_id']]);
            
            // Delete OTP
            db()->prepare("DELETE FROM password_reset_tokens WHERE otp = ?")->execute([$otp]);
            
            flashSet('success', 'Password reset successfully. Please login with your new password.');
            redirect(BASE_URL . 'index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password — CIRMS</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body style="background:var(--bg-primary);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px">
  <div style="max-width:400px;width:100%">
    <div style="text-align:center;margin-bottom:30px">
      <h1 style="font-size:32px;margin-bottom:8px">🔐</h1>
      <h2 style="font-size:24px;font-weight:700;color:var(--text-primary)">Reset Password</h2>
      <p style="color:var(--text-muted)">Enter OTP and new password</p>
    </div>
    
    <?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?= e($error) ?></div>
    <?php endif; ?>
    
    <div class="card">
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
        </div>
        <div class="form-group">
          <label class="form-label">OTP</label>
          <input type="text" name="otp" class="form-control" placeholder="Enter 6-digit OTP" required maxlength="6" pattern="[0-9]{6}">
        </div>
        <div class="form-group">
          <label class="form-label">New Password</label>
          <input type="password" name="password" class="form-control" placeholder="Enter new password" required minlength="8">
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required minlength="8">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%">Reset Password</button>
      </form>
    </div>
    
    <div style="text-align:center;margin-top:20px">
      <a href="forgot_password.php" style="color:var(--accent);text-decoration:none">← Get New OTP</a>
      <span style="color:var(--text-dim)"> | </span>
      <a href="index.php" style="color:var(--text-dim);text-decoration:none">Back to Login</a>
    </div>
  </div>
</body>
</html>

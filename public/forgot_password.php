<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/email.php';

$error = '';
$success = '';
$step = $_GET['step'] ?? '1';
$email = $_GET['email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();
    
    if ($step === '1') {
        // Step 1: Send OTP
        $email = trim($_POST['email'] ?? '');
        
        if (empty($email)) {
            $error = 'Please enter your email address.';
        } else {
            $stmt = db()->prepare("SELECT id, username FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate 6-digit OTP
                $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $expiresAt = gmdate('Y-m-d H:i:s', strtotime('+30 minutes'));
                
                // Delete any existing OTPs for this user
                db()->prepare("DELETE FROM password_reset_tokens WHERE user_id = ?")->execute([$user['id']]);
                
                // Insert new OTP
                $stmt = db()->prepare("INSERT INTO password_reset_tokens (user_id, otp, expires_at) VALUES (?, ?, ?)");
                $stmt->execute([$user['id'], $otp, $expiresAt]);
                
                // Send OTP via email
                Email::sendOTP($email, $otp);
                
                // Redirect to step 2
                redirect(BASE_URL . 'forgot_password.php?step=2&email=' . urlencode($email));
            } else {
                $error = 'No account found with this email address.';
            }
        }
    } elseif ($step === '2') {
        // Step 2: Verify OTP
        $email = trim($_POST['email'] ?? '');
        $otp = trim($_POST['otp'] ?? '');
        
        if (empty($email) || empty($otp)) {
            $error = 'Email and OTP are required.';
        } else {
            // Validate OTP - use PHP time instead of database NOW() to avoid timezone issues
            $currentTime = gmdate('Y-m-d H:i:s');
            $stmt = db()->prepare("
                SELECT prt.user_id, u.username 
                FROM password_reset_tokens prt 
                JOIN users u ON prt.user_id = u.id 
                WHERE prt.otp = ? AND prt.expires_at > ?
            ");
            $stmt->execute([$otp, $currentTime]);
            $resetData = $stmt->fetch();
            
            if (!$resetData) {
                $error = 'Invalid or expired OTP.';
            } else {
                // OTP verified, redirect to step 3
                redirect(BASE_URL . 'forgot_password.php?step=3&email=' . urlencode($email) . '&otp=' . $otp);
            }
        }
    } elseif ($step === '3') {
        // Step 3: Reset password
        $email = trim($_POST['email'] ?? '');
        $otp = trim($_POST['otp'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($password)) {
            $error = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            // Validate OTP again - use PHP time instead of database NOW()
            $currentTime = gmdate('Y-m-d H:i:s');
            $stmt = db()->prepare("
                SELECT prt.user_id, u.username 
                FROM password_reset_tokens prt 
                JOIN users u ON prt.user_id = u.id 
                WHERE prt.otp = ? AND prt.expires_at > ?
            ");
            $stmt->execute([$otp, $currentTime]);
            $resetData = $stmt->fetch();
            
            if (!$resetData) {
                $error = 'Invalid or expired OTP.';
            } else {
                // Update password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = db()->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $resetData['user_id']]);
                
                // Delete OTP
                db()->prepare("DELETE FROM password_reset_tokens WHERE otp = ?")->execute([$otp]);
                
                flashSet('success', 'Password reset successfully. Please login with your new password.');
                redirect(BASE_URL . 'index.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password — CIRMS</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body style="background:var(--bg-primary);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px">
  <div style="max-width:400px;width:100%">
    <div style="text-align:center;margin-bottom:30px">
      <h1 style="font-size:32px;margin-bottom:8px">🛡️</h1>
      <h2 style="font-size:24px;font-weight:700;color:var(--text-primary)">Forgot Password</h2>
      <p style="color:var(--text-muted)"><?= $step === '1' ? 'Enter your email to get OTP' : ($step === '2' ? 'Enter OTP to verify' : 'Enter new password') ?></p>
    </div>
    
    <?php if ($error): ?>
    <div class="alert alert-danger">⚠️ <?= e($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
    <div class="alert alert-success">✓ <?= e($success) ?></div>
    <?php endif; ?>
    
    <div class="card">
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <?php if ($step === '1'): ?>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%">Get OTP</button>
        <?php elseif ($step === '2'): ?>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" value="<?= e($email) ?>" readonly>
        </div>
        <div class="form-group">
          <label class="form-label">OTP</label>
          <input type="text" name="otp" class="form-control" placeholder="Enter 6-digit OTP" required maxlength="6" pattern="[0-9]{6}">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%">Verify OTP</button>
        <div style="text-align:center;margin-top:15px">
          <a href="?step=1&email=<?= e($email) ?>" style="color:var(--accent);text-decoration:none">← Get New OTP</a>
        </div>
        <?php else: ?>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" value="<?= e($email) ?>" readonly>
        </div>
        <div class="form-group">
          <label class="form-label">OTP</label>
          <input type="text" name="otp" class="form-control" value="<?= e($_GET['otp'] ?? '') ?>" readonly>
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
        <div style="text-align:center;margin-top:15px">
          <a href="?step=1&email=<?= e($email) ?>" style="color:var(--accent);text-decoration:none">← Start Over</a>
        </div>
        <?php endif; ?>
      </form>
    </div>
    
    <div style="text-align:center;margin-top:20px">
      <a href="index.php" style="color:var(--text-dim);text-decoration:none">← Back to Login</a>
    </div>
  </div>
</body>
</html>

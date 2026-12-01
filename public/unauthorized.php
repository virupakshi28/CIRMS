<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Access Denied — CIRMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="auth-page">
  <div class="auth-card" style="text-align:center">
    <div style="font-size:56px;margin-bottom:16px">🚫</div>
    <h2 style="font-size:22px;margin-bottom:8px">Access Denied</h2>
    <p style="color:var(--text-muted);margin-bottom:24px">You don't have permission to view this page.</p>
    <a href="dashboard.php" class="btn btn-primary">← Back to Dashboard</a>
  </div>
</div>
</body>
</html>

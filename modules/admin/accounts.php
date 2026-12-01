<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

Auth::requireRole('admin');
$user = Auth::currentUser();

// Toggle active status
if ($_GET['action'] ?? '' === 'toggle' && isset($_GET['uid'])) {
    validateCsrf();
    $uid = (int)$_GET['uid'];
    if ($uid !== $user['id']) {
        $stmt = db()->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$uid]);
        Auth::logAudit($user['id'], 'toggle_user', 'users', $uid, 'Toggled user active status');
    }
    redirect(BASE_URL . 'admin/accounts.php');
}

// Delete user
if ($_GET['action'] ?? '' === 'delete' && isset($_GET['uid'])) {
    $uid = (int)$_GET['uid'];
    if ($uid !== $user['id']) {
        $stmt = db()->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$uid]);
        Auth::logAudit($user['id'], 'delete_user', 'users', $uid, 'Deleted user account');
        flashSet('success', 'Account deleted.');
    }
    redirect(BASE_URL . 'admin/accounts.php');
}

$users = db()->query(
    "SELECT u.*, COUNT(i.id) as incident_count
     FROM users u
     LEFT JOIN incidents i ON i.reported_by = u.id
     GROUP BY u.id
     ORDER BY u.created_at DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Accounts — CIRMS</title>
  <link rel="stylesheet" href="../../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="app-layout">
  <?php require_once __DIR__ . '/../../includes/layout/sidebar.php'; ?>
  <main class="main-content">
    <div class="topbar">
      <div class="topbar-title">👥 Manage Accounts</div>
      <div class="topbar-actions">
        <a href="create_account.php" class="btn btn-primary btn-sm">+ Create Account</a>
      </div>
    </div>
    <div class="page-body">
      <?php $flash = flashGet(); if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>

      <div class="card">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Incidents</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
              <tr>
                <td><span style="color:var(--text-dim)">#<?= $u['id'] ?></span></td>
                <td>
                  <strong><?= e($u['username']) ?></strong>
                  <?php if ($u['id'] == $user['id']): ?>
                  <span style="font-size:10px;color:var(--accent-hover);margin-left:4px">(you)</span>
                  <?php endif; ?>
                </td>
                <td style="color:var(--text-muted)"><?= e($u['email']) ?></td>
                <td>
                  <span class="badge" style="background:<?= $u['role']==='admin'?'#7c3aed22':($u['role']==='analyst'?'#1f6feb22':'#23863622') ?>;color:<?= $u['role']==='admin'?'#c084fc':($u['role']==='analyst'?'#79c0ff':'#4ade80') ?>">
                    <?= e($u['role']) ?>
                  </span>
                </td>
                <td><?= $u['incident_count'] ?></td>
                <td>
                  <span class="badge" style="background:<?= $u['is_active']?'#23863622':'#da363322' ?>;color:<?= $u['is_active']?'#4ade80':'#f87171' ?>">
                    <?= $u['is_active'] ? 'Active' : 'Disabled' ?>
                  </span>
                </td>
                <td style="color:var(--text-muted);font-size:12px"><?= timeAgo($u['created_at']) ?></td>
                <td>
                  <?php if ($u['id'] != $user['id']): ?>
                  <a href="?action=toggle&uid=<?= $u['id'] ?>&csrf_token=<?= csrfToken() ?>"
                     class="btn btn-secondary btn-sm"
                     onclick="return confirm('Toggle account status?')">
                    <?= $u['is_active'] ? 'Disable' : 'Enable' ?>
                  </a>
                  <a href="?action=delete&uid=<?= $u['id'] ?>"
                     class="btn btn-danger btn-sm"
                     onclick="return confirm('Permanently delete this account?')">
                    Delete
                  </a>
                  <?php else: ?>
                  <span style="color:var(--text-dim);font-size:12px">—</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>
</body>
</html>

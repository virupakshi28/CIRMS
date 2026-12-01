<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

Auth::requireRole('admin', 'analyst', 'user');
$user = Auth::currentUser();
$role = $user['role'];

// Stats
if ($role === 'user') {
    $where = "WHERE reported_by = {$user['id']}";
} else {
    $where = '';
}

$total      = db()->query("SELECT COUNT(*) FROM incidents $where")->fetchColumn();
$open       = db()->query("SELECT COUNT(*) FROM incidents $where " . ($where ? 'AND' : 'WHERE') . " status = 'open'")->fetchColumn();
$inProgress = db()->query("SELECT COUNT(*) FROM incidents $where " . ($where ? 'AND' : 'WHERE') . " status = 'in_progress'")->fetchColumn();
$resolved   = db()->query("SELECT COUNT(*) FROM incidents $where " . ($where ? 'AND' : 'WHERE') . " status IN ('resolved','closed')")->fetchColumn();

// Recent incidents
if ($role === 'user') {
    $stmt = db()->prepare("SELECT i.*, u.username as reporter FROM incidents i JOIN users u ON i.reported_by = u.id WHERE i.reported_by = ? ORDER BY i.created_at DESC LIMIT 8");
    $stmt->execute([$user['id']]);
} else {
    $stmt = db()->query("SELECT i.*, u.username as reporter FROM incidents i JOIN users u ON i.reported_by = u.id ORDER BY i.created_at DESC LIMIT 8");
}
$recent = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — CIRMS</title>
  <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="app-layout">
  <?php require_once __DIR__ . '/../includes/layout/sidebar.php'; ?>

  <main class="main-content">
    <div class="topbar">
      <div class="topbar-title">📊 Dashboard</div>
      <div class="topbar-actions">
        <span style="color:var(--text-muted);font-size:13px">Welcome back, <strong><?= e($user['username']) ?></strong></span>
        <?php if ($role === 'user' || $role === 'admin'): ?>
        <a href="user/report_incident.php" class="btn btn-primary btn-sm">+ Report Incident</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="page-body">
      <?php $flash = flashGet(); if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>

      <!-- Stats -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon blue">📋</div>
          <div class="stat-info">
            <div class="value"><?= $total ?></div>
            <div class="label">Total Incidents</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon red">🔴</div>
          <div class="stat-info">
            <div class="value"><?= $open ?></div>
            <div class="label">Open</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon yellow">🟡</div>
          <div class="stat-info">
            <div class="value"><?= $inProgress ?></div>
            <div class="label">In Progress</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">✅</div>
          <div class="stat-info">
            <div class="value"><?= $resolved ?></div>
            <div class="label">Resolved</div>
          </div>
        </div>
      </div>

      <!-- Recent Incidents -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">Recent Incidents</div>
          <?php if ($role === 'user'): ?>
          <a href="user/my_incidents.php" class="btn btn-secondary btn-sm">View All</a>
          <?php elseif ($role === 'analyst' || $role === 'admin'): ?>
          <a href="analyst/all_incidents.php" class="btn btn-secondary btn-sm">View All</a>
          <?php endif; ?>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#ID</th>
                <th>Title</th>
                <th>Type</th>
                <th>Severity</th>
                <th>Status</th>
                <th>Reported By</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recent)): ?>
              <tr><td colspan="7" class="text-center text-muted" style="padding:32px">No incidents found.</td></tr>
              <?php else: ?>
              <?php foreach ($recent as $inc): ?>
              <tr>
                <td><span style="color:var(--text-dim)">#<?= $inc['id'] ?></span></td>
                <td><strong><?= e($inc['title']) ?></strong></td>
                <td style="text-transform:capitalize"><?= e(str_replace('_', ' ', $inc['type'])) ?></td>
                <td><span class="badge <?= severityBadge($inc['severity']) ?>"><?= e($inc['severity']) ?></span></td>
                <td><span class="badge <?= statusBadge($inc['status']) ?>"><?= e(str_replace('_', ' ', $inc['status'])) ?></span></td>
                <td><?= e($inc['reporter']) ?></td>
                <td style="color:var(--text-muted);font-size:12px"><?= timeAgo($inc['created_at']) ?></td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

</body>
</html>

<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

Auth::requireRole('admin', 'analyst');
$user = Auth::currentUser();

$stmt = db()->prepare(
    "SELECT i.*, u.username as reporter
     FROM incidents i
     JOIN users u ON i.reported_by = u.id
     WHERE i.assigned_to = ?
     ORDER BY i.created_at DESC"
);
$stmt->execute([$user['id']]);
$incidents = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Assigned to Me — CIRMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="app-layout">
  <?php require_once __DIR__ . '/../../includes/layout/sidebar.php'; ?>
  <main class="main-content">
    <div class="topbar">
      <div class="topbar-title">📌 Assigned to Me</div>
    </div>
    <div class="page-body">
      <div class="card">
        <div class="card-header">
          <div class="card-title">My Assigned Incidents <span style="color:var(--text-dim);font-weight:400">(<?= count($incidents) ?>)</span></div>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#ID</th><th>Title</th><th>Type</th><th>Severity</th><th>Status</th><th>Reporter</th><th>Date</th><th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($incidents)): ?>
              <tr><td colspan="8" class="text-center text-muted" style="padding:40px">No incidents currently assigned to you.</td></tr>
              <?php else: ?>
              <?php foreach ($incidents as $inc): ?>
              <tr>
                <td><span style="color:var(--text-dim)">#<?= $inc['id'] ?></span></td>
                <td><strong><?= e($inc['title']) ?><?= $inc['attachment_path'] ? ' 📎' : '' ?></strong></td>
                <td style="text-transform:capitalize;font-size:12px"><?= e(str_replace('_',' ',$inc['type'])) ?></td>
                <td><span class="badge <?= severityBadge($inc['severity']) ?>"><?= e($inc['severity']) ?></span></td>
                <td><span class="badge <?= statusBadge($inc['status']) ?>"><?= e(str_replace('_',' ',$inc['status'])) ?></span></td>
                <td><?= e($inc['reporter']) ?></td>
                <td style="color:var(--text-muted);font-size:12px"><?= timeAgo($inc['created_at']) ?></td>
                <td>
                  <a href="update_incident.php?id=<?= $inc['id'] ?>" class="btn btn-primary btn-sm">Update</a>
                </td>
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

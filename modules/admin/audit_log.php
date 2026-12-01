<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

Auth::requireRole('admin');

$logs = db()->query(
    "SELECT a.*, u.username, u.role
     FROM audit_log a
     JOIN users u ON a.user_id = u.id
     ORDER BY a.created_at DESC
     LIMIT 200"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Audit Log — CIRMS</title>
  <link rel="stylesheet" href="../../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="app-layout">
  <?php require_once __DIR__ . '/../../includes/layout/sidebar.php'; ?>
  <main class="main-content">
    <div class="topbar">
      <div class="topbar-title">📜 Audit Log</div>
      <div class="topbar-actions">
        <span style="color:var(--text-muted);font-size:13px">Last 200 entries</span>
      </div>
    </div>
    <div class="page-body">
      <div class="card">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>User</th>
                <th>Role</th>
                <th>Action</th>
                <th>Target</th>
                <th>Details</th>
                <th>IP Address</th>
                <th>Time</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($logs)): ?>
              <tr><td colspan="8" class="text-center text-muted" style="padding:40px">No audit entries yet.</td></tr>
              <?php else: ?>
              <?php foreach ($logs as $log): ?>
              <tr>
                <td><span style="color:var(--text-dim)">#<?= $log['id'] ?></span></td>
                <td><strong><?= e($log['username']) ?></strong></td>
                <td>
                  <span class="badge" style="font-size:10px;background:var(--accent-light);color:var(--accent-hover)">
                    <?= e($log['role']) ?>
                  </span>
                </td>
                <td>
                  <code style="background:var(--bg-primary);padding:2px 7px;border-radius:4px;font-size:12px;color:var(--accent-hover)">
                    <?= e($log['action']) ?>
                  </code>
                </td>
                <td style="color:var(--text-muted);font-size:12px">
                  <?= $log['target_table'] ? e($log['target_table']) . ($log['target_id'] ? " #" . $log['target_id'] : '') : '—' ?>
                </td>
                <td style="color:var(--text-muted);font-size:12px;max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                  <?= $log['details'] ? e($log['details']) : '—' ?>
                </td>
                <td style="color:var(--text-dim);font-size:12px"><?= e($log['ip_address'] ?? '—') ?></td>
                <td style="color:var(--text-muted);font-size:12px"><?= timeAgo($log['created_at']) ?></td>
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

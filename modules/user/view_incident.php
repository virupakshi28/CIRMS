<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

Auth::requireRole('admin', 'user');
$user = Auth::currentUser();
$error = '';

$id = (int)($_GET['id'] ?? 0);

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    validateCsrf();
    $comment = trim($_POST['comment'] ?? '');
    
    if (empty($comment)) {
        $error = 'Comment cannot be empty.';
    } else {
        $stmt = db()->prepare("INSERT INTO incident_comments (incident_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->execute([$id, $user['id'], $comment]);
        flashSet('success', 'Comment added successfully.');
        redirect(BASE_URL . 'user/view_incident.php?id=' . $id);
    }
}
$stmt = db()->prepare(
    "SELECT i.*, u.username as reporter, a.username as analyst_name
     FROM incidents i
     JOIN users u ON i.reported_by = u.id
     LEFT JOIN users a ON i.assigned_to = a.id
     WHERE i.id = ?" . ($user['role'] === 'user' ? " AND i.reported_by = ?" : "")
);
$params = [$id];
if ($user['role'] === 'user') {
    $params[] = $user['id'];
}
$stmt->execute($params);
$inc = $stmt->fetch();

// Fetch comments
$commentStmt = db()->prepare(
    "SELECT c.*, u.username as commenter
     FROM incident_comments c
     JOIN users u ON c.user_id = u.id
     WHERE c.incident_id = ?
     ORDER BY c.created_at ASC"
);
$commentStmt->execute([$id]);
$comments = $commentStmt->fetchAll();

if (!$inc) {
    flashSet('danger', 'Incident not found or access denied.');
    redirect(BASE_URL . 'user/my_incidents.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Incident #<?= $inc['id'] ?> — CIRMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="app-layout">
  <?php require_once __DIR__ . '/../../includes/layout/sidebar.php'; ?>
  <main class="main-content">
    <div class="topbar">
      <div class="topbar-title">Incident #<?= $inc['id'] ?></div>
      <div class="topbar-actions">
        <a href="my_incidents.php" class="btn btn-secondary btn-sm">← Back</a>
      </div>
    </div>
    <div class="page-body" style="max-width:720px">
      <?php if ($error): ?>
      <div class="alert alert-danger">⚠️ <?= e($error) ?></div>
      <?php endif; ?>
      <?php $flash = flashGet(); if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>
      <div class="card mb-4">
        <div class="card-header">
          <h2 style="font-size:17px;font-weight:700"><?= e($inc['title']) ?></h2>
          <span class="badge <?= statusBadge($inc['status']) ?>"><?= e(str_replace('_',' ',$inc['status'])) ?></span>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:18px">
          <div>
            <div class="form-label">Type</div>
            <div style="text-transform:capitalize"><?= e(str_replace('_',' ',$inc['type'])) ?></div>
          </div>
          <div>
            <div class="form-label">Severity</div>
            <span class="badge <?= severityBadge($inc['severity']) ?>"><?= e($inc['severity']) ?></span>
          </div>
          <div>
            <div class="form-label">Reported By</div>
            <div><?= e($inc['reporter']) ?></div>
          </div>
          <div>
            <div class="form-label">Assigned Analyst</div>
            <div><?= $inc['analyst_name'] ? e($inc['analyst_name']) : '<span style="color:var(--text-dim)">Unassigned</span>' ?></div>
          </div>
          <div>
            <div class="form-label">Submitted</div>
            <div style="color:var(--text-muted)"><?= e($inc['created_at']) ?></div>
          </div>
          <div>
            <div class="form-label">Last Updated</div>
            <div style="color:var(--text-muted)"><?= e($inc['updated_at']) ?></div>
          </div>
        </div>
        <div class="form-label">Description</div>
        <div style="background:var(--bg-primary);border:1px solid var(--border);border-radius:var(--radius);padding:14px;line-height:1.7;white-space:pre-wrap"><?= e($inc['description']) ?></div>

        <?php if ($inc['attachment_path']): ?>
        <div style="margin-top:18px">
          <div class="form-label">Attachment</div>
          <a href="<?= BASE_URL . $inc['attachment_path'] ?>" target="_blank" class="btn btn-secondary btn-sm" style="display:inline-flex;align-items:center;gap:6px">
            📎 Download/View Attachment
          </a>
        </div>
        <?php endif; ?>

        <?php if ($inc['resolution_notes']): ?>
        <div style="margin-top:18px">
          <div class="form-label">Resolution Notes</div>
          <div style="background:var(--bg-primary);border:1px solid var(--border);border-radius:var(--radius);padding:14px;line-height:1.7;white-space:pre-wrap;border-color:#23863655"><?= e($inc['resolution_notes']) ?></div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Comments Section -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">Comments (<?= count($comments) ?>)</div>
        </div>
        
        <!-- Comment Form -->
        <div style="padding:20px;border-bottom:1px solid var(--border)">
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="form-group">
              <textarea name="comment" class="form-control" rows="3" placeholder="Add a comment..." required></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Post Comment</button>
          </form>
        </div>

        <!-- Comments List -->
        <div style="padding:0">
          <?php if (empty($comments)): ?>
          <div style="padding:30px;text-align:center;color:var(--text-muted)">
            No comments yet. Be the first to comment!
          </div>
          <?php else: ?>
          <?php foreach ($comments as $comment): ?>
          <div style="padding:16px 20px;border-bottom:1px solid var(--border)">
            <div style="display:flex;gap:12px;align-items:flex-start">
              <div style="width:36px;height:36px;background:var(--accent);border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:14px;flex-shrink:0">
                <?= strtoupper(substr($comment['commenter'], 0, 1)) ?>
              </div>
              <div style="flex:1">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                  <strong style="color:var(--text-primary)"><?= e($comment['commenter']) ?></strong>
                  <span style="color:var(--text-dim);font-size:12px"><?= timeAgo($comment['created_at']) ?></span>
                </div>
                <div style="color:var(--text-muted);line-height:1.6"><?= e($comment['comment']) ?></div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>
</body>
</html>

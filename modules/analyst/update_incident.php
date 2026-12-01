<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/email.php';

Auth::requireRole('admin', 'analyst');
$user = Auth::currentUser();

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare(
    "SELECT i.*, u.username as reporter FROM incidents i JOIN users u ON i.reported_by = u.id WHERE i.id = ?"
);
$stmt->execute([$id]);
$inc = $stmt->fetch();

if (!$inc) {
    flashSet('danger', 'Incident not found.');
    redirect(BASE_URL . 'analyst/all_incidents.php');
}

if ($user['role'] === 'analyst' && $inc['assigned_to'] !== $user['id']) {
    flashSet('danger', 'You are not authorized to update this incident.');
    redirect(BASE_URL . 'analyst/assigned.php');
}

// Fetch analysts for assignment
$analysts = db()->query("SELECT id, username FROM users WHERE role IN ('analyst','admin') AND is_active = 1 ORDER BY username")->fetchAll();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();
    $status           = $_POST['status'] ?? '';
    $assigned_to      = $_POST['assigned_to'] ? (int)$_POST['assigned_to'] : null;
    $resolution_notes = trim($_POST['resolution_notes'] ?? '');
    $severity         = $_POST['severity'] ?? $inc['severity'];

    $validStatuses = ['open','in_progress','resolved','closed'];
    if (!in_array($status, $validStatuses)) {
        $error = 'Invalid status.';
    } else {
        $oldAssignedTo = $inc['assigned_to'];
        $oldStatus = $inc['status'];
        
        $stmt = db()->prepare(
            "UPDATE incidents SET status=?, assigned_to=?, resolution_notes=?, severity=? WHERE id=?"
        );
        $stmt->execute([$status, $assigned_to, $resolution_notes ?: null, $severity, $id]);
        Auth::logAudit($user['id'], 'update_incident', 'incidents', $id, "Status set to $status");
        
        // Send email notification if assigned to a different analyst
        if ($assigned_to && $assigned_to != $oldAssignedTo) {
            $assignee = db()->prepare("SELECT email, username FROM users WHERE id = ?");
            $assignee->execute([$assigned_to]);
            $assigneeData = $assignee->fetch();
            if ($assigneeData) {
                Email::incidentAssigned($assigneeData['email'], $id, $inc['title'], $user['username']);
            }
        }
        
        // Send email notification if status changed
        if ($status != $oldStatus) {
            $reporter = db()->prepare("SELECT email FROM users WHERE id = ?");
            $reporter->execute([$inc['reported_by']]);
            $reporterData = $reporter->fetch();
            if ($reporterData) {
                Email::incidentStatusChanged($reporterData['email'], $id, $inc['title'], $status, $user['username']);
            }
        }
        
        flashSet('success', "Incident #$id updated successfully.");
        redirect(BASE_URL . 'analyst/all_incidents.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Update Incident #<?= $id ?> — CIRMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="app-layout">
  <?php require_once __DIR__ . '/../../includes/layout/sidebar.php'; ?>
  <main class="main-content">
    <div class="topbar">
      <div class="topbar-title">Update Incident #<?= $id ?></div>
      <div class="topbar-actions">
        <a href="all_incidents.php" class="btn btn-secondary btn-sm">← All Incidents</a>
      </div>
    </div>
    <div class="page-body" style="max-width:720px">
      <?php if ($error): ?>
      <div class="alert alert-danger">⚠️ <?= e($error) ?></div>
      <?php endif; ?>

      <!-- Incident Details (read-only) -->
      <div class="card mb-4">
        <div class="card-header">
          <div class="card-title"><?= e($inc['title']) ?></div>
          <span class="badge <?= statusBadge($inc['status']) ?>"><?= e(str_replace('_',' ',$inc['status'])) ?></span>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px">
          <div><div class="form-label">Type</div><div style="text-transform:capitalize"><?= e(str_replace('_',' ',$inc['type'])) ?></div></div>
          <div><div class="form-label">Current Severity</div><span class="badge <?= severityBadge($inc['severity']) ?>"><?= e($inc['severity']) ?></span></div>
          <div><div class="form-label">Reporter</div><div><?= e($inc['reporter']) ?></div></div>
          <div><div class="form-label">Reported</div><div style="color:var(--text-muted)"><?= timeAgo($inc['created_at']) ?></div></div>
        </div>
        <div class="form-label">Description</div>
        <div style="background:var(--bg-primary);border:1px solid var(--border);border-radius:var(--radius);padding:14px;white-space:pre-wrap;line-height:1.7"><?= e($inc['description']) ?></div>

        <?php if ($inc['attachment_path']): ?>
        <div style="margin-top:14px">
          <div class="form-label">Attachment</div>
          <a href="<?= BASE_URL . $inc['attachment_path'] ?>" target="_blank" class="btn btn-secondary btn-sm" style="display:inline-flex;align-items:center;gap:6px">
            📎 Download/View Attachment
          </a>
        </div>
        <?php endif; ?>
      </div>

      <!-- Update Form -->
      <div class="card">
        <div class="card-title mb-4">Update Status & Assignment</div>
        <form method="POST" action="">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Status *</label>
              <select name="status" class="form-control" required>
                <option value="open"        <?= $inc['status']==='open'?'selected':'' ?>>Open</option>
                <option value="in_progress" <?= $inc['status']==='in_progress'?'selected':'' ?>>In Progress</option>
                <option value="resolved"    <?= $inc['status']==='resolved'?'selected':'' ?>>Resolved</option>
                <option value="closed"      <?= $inc['status']==='closed'?'selected':'' ?>>Closed</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Severity</label>
              <select name="severity" class="form-control">
                <option value="low"      <?= $inc['severity']==='low'?'selected':'' ?>>Low</option>
                <option value="medium"   <?= $inc['severity']==='medium'?'selected':'' ?>>Medium</option>
                <option value="high"     <?= $inc['severity']==='high'?'selected':'' ?>>High</option>
                <option value="critical" <?= $inc['severity']==='critical'?'selected':'' ?>>Critical</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Assign To Analyst</label>
            <select name="assigned_to" class="form-control">
              <option value="">— Unassigned —</option>
              <?php foreach ($analysts as $analyst): ?>
              <option value="<?= $analyst['id'] ?>" <?= $inc['assigned_to'] == $analyst['id'] ? 'selected' : '' ?>>
                <?= e($analyst['username']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Resolution / Progress Notes</label>
            <textarea name="resolution_notes" class="form-control" rows="5"
                      placeholder="Describe actions taken, findings, or resolution steps..."><?= e($inc['resolution_notes'] ?? '') ?></textarea>
          </div>

          <div style="display:flex;gap:10px">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="all_incidents.php" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </main>
</div>
</body>
</html>

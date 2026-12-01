<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

Auth::requireRole('admin', 'user');
$user = Auth::currentUser();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();
    $title       = trim($_POST['title'] ?? '');
    $type        = $_POST['type'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $severity    = $_POST['severity'] ?? '';
    $attachmentPath = '';

    // Handle file upload
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['attachment'];
        $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf', 'text/plain'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'txt'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!in_array($mimeType, $allowedTypes, true) || !in_array($ext, $allowedExtensions, true)) {
            $error = 'Invalid file type. Allowed: JPG, PNG, PDF, TXT';
        } elseif ($file['size'] > $maxSize) {
            $error = 'File too large. Maximum size: 5MB';
        } else {
            $filename = uniqid('incident_', true) . '.' . $ext;
            $uploadDir = __DIR__ . '/../../public/uploads/';
            
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                $attachmentPath = 'uploads/' . $filename;
            } else {
                $error = 'Failed to upload file.';
            }
        }
    }

    $validTypes     = ['phishing','malware','ddos','data_breach','unauthorized_access','ransomware','social_engineering','other'];
    $validSeverities = ['low','medium','high','critical'];

    if (empty($title) || empty($type) || empty($description) || empty($severity)) {
        $error = 'All fields are required.';
    } elseif (!in_array($type, $validTypes) || !in_array($severity, $validSeverities)) {
        $error = 'Invalid type or severity.';
    } else {
        $stmt = db()->prepare("INSERT INTO incidents (title, type, description, severity, reported_by, attachment_path) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $type, $description, $severity, $user['id'], $attachmentPath]);
        $incidentId = db()->lastInsertId();
        Auth::logAudit($user['id'], 'create_incident', 'incidents', (int)$incidentId, "Created incident: $title");
        flashSet('success', "Incident #$incidentId reported successfully.");
        redirect(BASE_URL . 'user/my_incidents.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Report Incident — CIRMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="app-layout">
  <?php require_once __DIR__ . '/../../includes/layout/sidebar.php'; ?>
  <main class="main-content">
    <div class="topbar">
      <div class="topbar-title">➕ Report New Incident</div>
      <div class="topbar-actions">
        <a href="my_incidents.php" class="btn btn-secondary btn-sm">← My Incidents</a>
      </div>
    </div>
    <div class="page-body" style="max-width:680px">
      <?php if ($error): ?>
      <div class="alert alert-danger">⚠️ <?= e($error) ?></div>
      <?php endif; ?>

      <div class="card">
        <form method="POST" action="" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

          <div class="form-group">
            <label class="form-label">Incident Title *</label>
            <input type="text" name="title" class="form-control"
                   placeholder="Brief description of the incident" required
                   value="<?= e($_POST['title'] ?? '') ?>">
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Incident Type *</label>
              <select name="type" class="form-control" required>
                <option value="">— Select Type —</option>
                <option value="phishing"            <?= ($_POST['type']??'')==='phishing'?'selected':'' ?>>Phishing</option>
                <option value="malware"             <?= ($_POST['type']??'')==='malware'?'selected':'' ?>>Malware</option>
                <option value="ddos"                <?= ($_POST['type']??'')==='ddos'?'selected':'' ?>>DDoS Attack</option>
                <option value="data_breach"         <?= ($_POST['type']??'')==='data_breach'?'selected':'' ?>>Data Breach</option>
                <option value="unauthorized_access" <?= ($_POST['type']??'')==='unauthorized_access'?'selected':'' ?>>Unauthorized Access</option>
                <option value="ransomware"          <?= ($_POST['type']??'')==='ransomware'?'selected':'' ?>>Ransomware</option>
                <option value="social_engineering"  <?= ($_POST['type']??'')==='social_engineering'?'selected':'' ?>>Social Engineering</option>
                <option value="other"               <?= ($_POST['type']??'')==='other'?'selected':'' ?>>Other</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Severity *</label>
              <select name="severity" class="form-control" required>
                <option value="">— Select Severity —</option>
                <option value="low"      <?= ($_POST['severity']??'')==='low'?'selected':'' ?>>🟢 Low</option>
                <option value="medium"   <?= ($_POST['severity']??'')==='medium'?'selected':'' ?>>🟡 Medium</option>
                <option value="high"     <?= ($_POST['severity']??'')==='high'?'selected':'' ?>>🟠 High</option>
                <option value="critical" <?= ($_POST['severity']??'')==='critical'?'selected':'' ?>>🔴 Critical</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label">Detailed Description *</label>
            <textarea name="description" class="form-control" rows="6"
                      placeholder="Describe what happened, when it occurred, what systems are affected, and any steps already taken..."
                      required><?= e($_POST['description'] ?? '') ?></textarea>
          </div>

          <div class="form-group">
            <label class="form-label">Attachment (Optional)</label>
            <input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf,.txt,.zip">
            <small style="color:var(--text-muted);margin-top:6px;display:block">Allowed: JPG, PNG, GIF, PDF, TXT, ZIP (Max 5MB)</small>
          </div>

          <div style="display:flex;gap:10px">
            <button type="submit" class="btn btn-primary">Submit Incident Report</button>
            <a href="my_incidents.php" class="btn btn-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </main>
</div>
</body>
</html>

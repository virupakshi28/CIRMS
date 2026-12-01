<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

Auth::requireRole('admin', 'analyst');
$user = Auth::currentUser();

$statusFilter   = $_GET['status'] ?? '';
$severityFilter = $_GET['severity'] ?? '';
$searchQuery    = trim($_GET['search'] ?? '');
$dateFrom       = $_GET['date_from'] ?? '';
$dateTo         = $_GET['date_to'] ?? '';
$export         = $_GET['export'] ?? '';

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    validateCsrf();
    $bulkAction = $_POST['bulk_action'];
    $selectedIds = $_POST['selected_ids'] ?? '';
    
    if (empty($selectedIds)) {
        flashSet('danger', 'No incidents selected.');
        redirect(BASE_URL . 'analyst/all_incidents.php');
    }
    
    $selectedIds = explode(',', $selectedIds);
    $placeholders = str_repeat('?,', count($selectedIds) - 1) . '?';
    
    if ($bulkAction === 'assign') {
        $assignedTo = $_POST['assigned_to'] ? (int)$_POST['assigned_to'] : null;
        $stmt = db()->prepare("UPDATE incidents SET assigned_to = ? WHERE id IN ($placeholders)");
        $params = array_merge([$assignedTo], $selectedIds);
        $stmt->execute($params);
        flashSet('success', count($selectedIds) . ' incidents assigned successfully.');
    } elseif ($bulkAction === 'status') {
        $newStatus = $_POST['new_status'];
        $stmt = db()->prepare("UPDATE incidents SET status = ? WHERE id IN ($placeholders)");
        $params = array_merge([$newStatus], $selectedIds);
        $stmt->execute($params);
        flashSet('success', count($selectedIds) . ' incidents status updated successfully.');
    }
    
    redirect(BASE_URL . 'analyst/all_incidents.php');
}

// Fetch analysts for bulk assignment
$analysts = db()->query("SELECT id, username FROM users WHERE role IN ('analyst','admin') AND is_active = 1 ORDER BY username")->fetchAll();

$statusFilter   = $_GET['status'] ?? '';
$severityFilter = $_GET['severity'] ?? '';
$searchQuery    = trim($_GET['search'] ?? '');
$dateFrom       = $_GET['date_from'] ?? '';
$dateTo         = $_GET['date_to'] ?? '';
$export         = $_GET['export'] ?? '';

$where = [];
$params = [];

if ($statusFilter)   { $where[] = "i.status = ?";   $params[] = $statusFilter; }
if ($severityFilter) { $where[] = "i.severity = ?"; $params[] = $severityFilter; }
if ($searchQuery)    { $where[] = "(i.title LIKE ? OR i.type LIKE ?)"; $params[] = "%$searchQuery%"; $params[] = "%$searchQuery%"; }
if ($dateFrom)       { $where[] = "DATE(i.created_at) >= ?"; $params[] = $dateFrom; }
if ($dateTo)         { $where[] = "DATE(i.created_at) <= ?"; $params[] = $dateTo; }

if ($user['role'] === 'analyst') {
    $where[] = "i.assigned_to = ?";
    $params[] = $user['id'];
}

$sql = "SELECT i.*, u.username as reporter, a.username as analyst_name
        FROM incidents i
        JOIN users u ON i.reported_by = u.id
        LEFT JOIN users a ON i.assigned_to = a.id"
       . ($where ? " WHERE " . implode(' AND ', $where) : '')
       . " ORDER BY i.created_at DESC";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$incidents = $stmt->fetchAll();

// CSV Export
if ($export === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="incidents_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Title', 'Type', 'Severity', 'Status', 'Reporter', 'Assigned To', 'Created At', 'Updated At']);
    foreach ($incidents as $inc) {
        fputcsv($output, [
            $inc['id'],
            $inc['title'],
            $inc['type'],
            $inc['severity'],
            $inc['status'],
            $inc['reporter'],
            $inc['analyst_name'] ?? 'Unassigned',
            $inc['created_at'],
            $inc['updated_at']
        ]);
    }
    fclose($output);
    exit;
}

// PDF Export
if ($export === 'pdf') {
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="incidents_' . date('Y-m-d') . '.html"');
    ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Incidents Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { color: #333; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .footer { margin-top: 20px; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <h1>Incidents Report</h1>
    <p>Generated on: <?= date('Y-m-d H:i:s') ?></p>
    <?php if ($statusFilter): ?><p>Status: <?= e($statusFilter) ?></p><?php endif; ?>
    <?php if ($severityFilter): ?><p>Severity: <?= e($severityFilter) ?></p><?php endif; ?>
    <?php if ($searchQuery): ?><p>Search: <?= e($searchQuery) ?></p><?php endif; ?>
    <?php if ($dateFrom): ?><p>From: <?= e($dateFrom) ?></p><?php endif; ?>
    <?php if ($dateTo): ?><p>To: <?= e($dateTo) ?></p><?php endif; ?>
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Type</th>
                <th>Severity</th>
                <th>Status</th>
                <th>Reporter</th>
                <th>Assigned To</th>
                <th>Created At</th>
                <th>Updated At</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($incidents as $inc): ?>
            <tr>
                <td><?= $inc['id'] ?></td>
                <td><?= e($inc['title']) ?></td>
                <td><?= e($inc['type']) ?></td>
                <td><?= e($inc['severity']) ?></td>
                <td><?= e($inc['status']) ?></td>
                <td><?= e($inc['reporter']) ?></td>
                <td><?= e($inc['analyst_name'] ?? 'Unassigned') ?></td>
                <td><?= $inc['created_at'] ?></td>
                <td><?= $inc['updated_at'] ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="footer">
        <p>Total incidents: <?= count($incidents) ?></p>
        <p>Cyber Incident Response Management System</p>
    </div>
</body>
</html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>All Incidents — CIRMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<div class="app-layout">
  <?php require_once __DIR__ . '/../../includes/layout/sidebar.php'; ?>
  <main class="main-content">
    <div class="topbar">
      <div class="topbar-title">🗂️ All Incidents</div>
    </div>
    <div class="page-body">
      <!-- Bulk Actions Form -->
      <div class="card mb-4" style="display:none" id="bulkActions">
        <div class="card-header">
          <div class="card-title">Bulk Actions</div>
        </div>
        <div style="padding:20px">
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="bulk_action" value="">
            <input type="hidden" name="selected_ids" id="selectedIds" value="">
            <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
              <select id="bulkActionType" class="form-control" style="width:auto">
                <option value="">Select Action...</option>
                <option value="assign">Assign to Analyst</option>
                <option value="status">Change Status</option>
              </select>
              <select id="bulkAssignTo" name="assigned_to" class="form-control" style="width:auto;display:none">
                <option value="">Select Analyst...</option>
                <?php foreach ($analysts as $analyst): ?>
                <option value="<?= $analyst['id'] ?>"><?= e($analyst['username']) ?></option>
                <?php endforeach; ?>
              </select>
              <select id="bulkStatus" name="new_status" class="form-control" style="width:auto;display:none">
                <option value="">Select Status...</option>
                <option value="open">Open</option>
                <option value="in_progress">In Progress</option>
                <option value="resolved">Resolved</option>
                <option value="closed">Closed</option>
              </select>
              <button type="submit" class="btn btn-primary btn-sm">Apply</button>
              <button type="button" class="btn btn-secondary btn-sm" onclick="toggleBulkActions(false)">Cancel</button>
            </div>
          </form>
        </div>
      </div>

      <!-- Filters -->
      <div class="card mb-4">
        <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
          <div class="form-group" style="margin:0;flex:2;min-width:200px">
            <label class="form-label">Search</label>
            <input type="text" name="search" class="form-control" placeholder="Search by title or type..." value="<?= e($searchQuery) ?>">
          </div>
          <div class="form-group" style="margin:0;flex:1;min-width:140px">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
              <option value="">All</option>
              <option value="open"        <?= $statusFilter==='open'?'selected':'' ?>>Open</option>
              <option value="in_progress" <?= $statusFilter==='in_progress'?'selected':'' ?>>In Progress</option>
              <option value="resolved"    <?= $statusFilter==='resolved'?'selected':'' ?>>Resolved</option>
              <option value="closed"      <?= $statusFilter==='closed'?'selected':'' ?>>Closed</option>
            </select>
          </div>
          <div class="form-group" style="margin:0;flex:1;min-width:140px">
            <label class="form-label">Severity</label>
            <select name="severity" class="form-control">
              <option value="">All</option>
              <option value="low"      <?= $severityFilter==='low'?'selected':'' ?>>Low</option>
              <option value="medium"   <?= $severityFilter==='medium'?'selected':'' ?>>Medium</option>
              <option value="high"     <?= $severityFilter==='high'?'selected':'' ?>>High</option>
              <option value="critical" <?= $severityFilter==='critical'?'selected':'' ?>>Critical</option>
            </select>
          </div>
          <div class="form-group" style="margin:0;flex:1;min-width:140px">
            <label class="form-label">From</label>
            <input type="date" name="date_from" class="form-control" value="<?= e($dateFrom) ?>">
          </div>
          <div class="form-group" style="margin:0;flex:1;min-width:140px">
            <label class="form-label">To</label>
            <input type="date" name="date_to" class="form-control" value="<?= e($dateTo) ?>">
          </div>
          <button type="submit" class="btn btn-primary btn-sm">Search</button>
          <a href="all_incidents.php" class="btn btn-secondary btn-sm">Reset</a>
        </form>
      </div>

      <div class="card">
        <div class="card-header">
          <div class="card-title">Incidents <span style="color:var(--text-dim);font-weight:400">(<?= count($incidents) ?>)</span></div>
          <div style="display:flex;gap:8px">
            <a href="?export=csv&status=<?= e($statusFilter) ?>&severity=<?= e($severityFilter) ?>&search=<?= e($searchQuery) ?>&date_from=<?= e($dateFrom) ?>&date_to=<?= e($dateTo) ?>" class="btn btn-secondary btn-sm">📥 Export CSV</a>
            <a href="?export=pdf&status=<?= e($statusFilter) ?>&severity=<?= e($severityFilter) ?>&search=<?= e($searchQuery) ?>&date_from=<?= e($dateFrom) ?>&date_to=<?= e($dateTo) ?>" class="btn btn-secondary btn-sm">📄 Export PDF</a>
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th><input type="checkbox" id="selectAll" onchange="toggleSelectAll()"></th>
                <th>#ID</th>
                <th>Title</th>
                <th>Type</th>
                <th>Severity</th>
                <th>Status</th>
                <th>Reporter</th>
                <th>Assigned To</th>
                <th>Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($incidents)): ?>
              <tr><td colspan="10" class="text-center text-muted" style="padding:40px">No incidents found.</td></tr>
              <?php else: ?>
              <?php foreach ($incidents as $inc): ?>
              <tr>
                <td><input type="checkbox" class="incident-checkbox" value="<?= $inc['id'] ?>" onchange="checkSelection()"></td>
                <td><span style="color:var(--text-dim)">#<?= $inc['id'] ?></span></td>
                <td><strong><?= e($inc['title']) ?><?= $inc['attachment_path'] ? ' 📎' : '' ?></strong></td>
                <td style="text-transform:capitalize;font-size:12px"><?= e(str_replace('_',' ',$inc['type'])) ?></td>
                <td><span class="badge <?= severityBadge($inc['severity']) ?>"><?= e($inc['severity']) ?></span></td>
                <td><span class="badge <?= statusBadge($inc['status']) ?>"><?= e(str_replace('_',' ',$inc['status'])) ?></span></td>
                <td><?= e($inc['reporter']) ?></td>
                <td style="color:var(--text-muted);font-size:12px"><?= $inc['analyst_name'] ? e($inc['analyst_name']) : '—' ?></td>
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
<script>
function toggleSelectAll() {
  const selectAll = document.getElementById('selectAll');
  const checkboxes = document.querySelectorAll('.incident-checkbox');
  checkboxes.forEach(cb => cb.checked = selectAll.checked);
  checkSelection();
}

function checkSelection() {
  const checkboxes = document.querySelectorAll('.incident-checkbox:checked');
  const bulkActions = document.getElementById('bulkActions');
  const selectedIds = document.getElementById('selectedIds');
  
  if (checkboxes.length > 0) {
    bulkActions.style.display = 'block';
    selectedIds.value = Array.from(checkboxes).map(cb => cb.value).join(',');
  } else {
    bulkActions.style.display = 'none';
  }
}

function toggleBulkActions(show) {
  document.getElementById('bulkActions').style.display = show ? 'block' : 'none';
}

document.getElementById('bulkActionType').addEventListener('change', function() {
  document.getElementById('bulkAssignTo').style.display = this.value === 'assign' ? 'inline-block' : 'none';
  document.getElementById('bulkStatus').style.display = this.value === 'status' ? 'inline-block' : 'none';
  document.querySelector('form input[name="bulk_action"]').value = this.value;
});
</script>
</body>
</html>

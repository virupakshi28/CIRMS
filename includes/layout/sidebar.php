<?php
require_once __DIR__ . '/../helpers.php';

// Force cache refresh
$version = time() . rand(1000, 9999);

$user = Auth::currentUser();
$role = $user['role'];
$initial = strtoupper(substr($user['username'], 0, 1));
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>

<aside class="sidebar" id="sidebar">

    <!-- Logo -->
    <div class="sidebar-logo">
        <div class="logo-icon">🛡️</div>
        <div class="logo-text">Cyber Incident Response Management System</div>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">

        <!-- Main -->
        <div class="sidebar-section-label">Main</div>

        <a href="<?= BASE_URL ?>dashboard.php"
           class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-icon">📊</span>
            Dashboard
        </a>

        <!-- User/Admin -->
        <?php if ($role === 'user' || $role === 'admin'): ?>

            <div class="sidebar-section-label">Incidents</div>

            <a href="<?= BASE_URL ?>user/my_incidents.php"
               class="nav-item <?= $currentPage === 'my_incidents' ? 'active' : '' ?>">
                <span class="nav-icon">📋</span>
                My Incidents
            </a>

            <a href="<?= BASE_URL ?>user/report_incident.php"
               class="nav-item <?= $currentPage === 'report_incident' ? 'active' : '' ?>">
                <span class="nav-icon">➕</span>
                Report Incident
            </a>

        <?php endif; ?>

        <!-- Analyst/Admin -->
        <?php if ($role === 'analyst' || $role === 'admin'): ?>

            <div class="sidebar-section-label">Analyst</div>

            <a href="<?= BASE_URL ?>analyst/all_incidents.php"
               class="nav-item <?= $currentPage === 'all_incidents' ? 'active' : '' ?>">
                <span class="nav-icon">🗂️</span>
                All Incidents
            </a>

            <a href="<?= BASE_URL ?>analyst/assigned.php"
               class="nav-item <?= $currentPage === 'assigned' ? 'active' : '' ?>">
                <span class="nav-icon">📌</span>
                Assigned to Me
            </a>

        <?php endif; ?>

        <!-- Admin Only -->
        <?php if ($role === 'admin'): ?>

            <div class="sidebar-section-label">Administration</div>

            <a href="<?= BASE_URL ?>admin/accounts.php"
               class="nav-item <?= $currentPage === 'accounts' ? 'active' : '' ?>">
                <span class="nav-icon">👥</span>
                Manage Accounts
            </a>

            <a href="<?= BASE_URL ?>admin/create_account.php"
               class="nav-item <?= $currentPage === 'create_account' ? 'active' : '' ?>">
                <span class="nav-icon">➕</span>
                Create Account
            </a>

            <a href="<?= BASE_URL ?>admin/audit_log.php"
               class="nav-item <?= $currentPage === 'audit_log' ? 'active' : '' ?>">
                <span class="nav-icon">📜</span>
                Audit Log
            </a>

        <?php endif; ?>

    </nav>

    <!-- Footer -->
    <div class="sidebar-footer">

        <div class="user-card">
            <div class="user-avatar"><?= e($initial) ?></div>

            <div class="user-info">
                <div class="name"><?= e($user['username']) ?></div>
                <span class="role-tag"><?= e($role) ?></span>
            </div>
        </div>

        <a href="<?= BASE_URL ?>logout.php"
           class="btn btn-secondary btn-sm w-full mt-2"
           style="justify-content:center">
            🚪 Logout
        </a>

    </div>

</aside>
<?php require_once __DIR__ . '/chatbot_widget.php'; ?>
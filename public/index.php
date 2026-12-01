<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

if (Auth::isLoggedIn()) {
    redirect(BASE_URL . 'dashboard.php');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>Cyber Incident Response Management System</title>

  <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
</head>

<body>

<!-- Navigation -->
<nav class="landing-nav">

  <div class="brand">
    🛡️ Cyber Incident Response Management System
  </div>

  <div class="landing-nav-links">
    <a href="#features" class="btn btn-secondary btn-sm">Features</a>
    <a href="login.php" class="btn btn-secondary btn-sm">Login</a>
    <a href="register.php" class="btn btn-primary btn-sm">Sign Up</a>
  </div>

</nav>

<!-- Hero -->
<section class="landing-hero">

  <div class="hero-badge">
    🔐 Enterprise Cybersecurity Platform
  </div>

  <h1>
    Manage & Resolve<br>
    <span>Security Incidents</span><br>
    With Confidence
  </h1>

  <p>
    A role-based incident management system for security teams.
    Report, track, and resolve cybersecurity incidents — fast.
  </p>

  <div class="hero-actions">

    <a href="register.php"
       class="btn btn-primary"
       style="font-size:15px;padding:11px 24px">
       Get Started Free →
    </a>

    <a href="login.php"
       class="btn btn-secondary"
       style="font-size:15px;padding:11px 24px">
       Sign In
    </a>

  </div>

</section>

<!-- Features -->
<section class="landing-section" id="features">

  <div class="section-label">
    Why CIRMS
  </div>

  <div class="section-title">
    Everything your security team needs
  </div>

  <div class="section-sub">
    Built for modern security operations — from first report to full resolution.
  </div>

  <div class="features-grid">

    <div class="feature-card">
      <div class="feature-icon">🔒</div>
      <h3>Role-Based Access Control</h3>
      <p>
        Admin, Analyst, and User roles with strict permission boundaries.
        Everyone sees exactly what they need.
      </p>
    </div>

    <div class="feature-card">
      <div class="feature-icon">📋</div>
      <h3>Incident Ticketing</h3>
      <p>
        Submit incidents with title, type, severity, and description.
        Track progress from open to resolved in real time.
      </p>
    </div>

    <div class="feature-card">
      <div class="feature-icon">📊</div>
      <h3>Live Dashboard</h3>
      <p>
        At-a-glance statistics on total, pending, in-progress,
        and resolved incidents across your organisation.
      </p>
    </div>

    <div class="feature-card">
      <div class="feature-icon">👥</div>
      <h3>Team Management</h3>
      <p>
        Admins create and manage Analyst and User accounts.
        Full audit log for all actions taken.
      </p>
    </div>

    <div class="feature-card">
      <div class="feature-icon">🛡️</div>
      <h3>Secure by Design</h3>
      <p>
        CSRF protection, password hashing, session management,
        and input sanitisation built in from day one.
      </p>
    </div>

    <div class="feature-card">
      <div class="feature-icon">🤖</div>
      <h3>Cyber Security Assistant</h3>
      <p>
        AI-powered chatbot for instant answers on phishing, ransomware,
        incident response, and more — available on the home page and inside the app.
      </p>
    </div>

  </div>

</section>

<!-- CTA -->
<section style="text-align:center;padding:60px 24px;background:linear-gradient(135deg,#1f6feb11,#0d111700);">

  <h2 style="font-size:28px;font-weight:700;margin-bottom:12px;">
    Ready to secure your organisation?
  </h2>

  <p style="color:var(--text-muted);margin-bottom:28px;font-size:15px;">
    Create your account in seconds — no credit card required.
  </p>

  <a href="register.php"
     class="btn btn-primary"
     style="font-size:15px;padding:12px 32px">
     Create Free Account →
  </a>

</section>

<!-- Footer -->
<footer class="landing-footer">
  <p>
    © <?= date('Y') ?> CIRMS. Built for enterprise security operations.
  </p>
</footer>

<?php require_once __DIR__ . '/../includes/layout/chatbot_widget.php'; ?>

</body>
</html>
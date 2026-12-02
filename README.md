# CIRMS - Cyber Incident Response Management System

A web-based system for managing, tracking, and monitoring cybersecurity incidents. Built with PHP, MySQL, HTML, CSS, and JavaScript, with role-based access control (RBAC), secure authentication, analyst assignment, and audit logging.

## Features

- **Secure authentication**: register, log in, log out, and reset a forgotten password
- **Role-based access control**: pages and actions are restricted by user role, with an unauthorized page for blocked access
- **Incident reporting**: users can report incidents, view their own incidents, and open incident details
- **Analyst assignment**: incidents can be assigned to analysts for investigation
- **Audit logging**: important actions are recorded for accountability
- **Incident tracking and monitoring**: follow the status of incidents from report to resolution
- **Chatbot integration**: chat history is stored in the database (see `CHATBOT_INTEGRATION.md`)

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP (PDO) |
| Database | MySQL / MariaDB |
| Frontend | HTML, CSS, JavaScript |
| Local server | XAMPP, or PHP's built-in server |

## Project Structure

```
php-rbac-project/
├── sql/
│   └── schema.sql              ← Run this first to create DB + seed admin
├── includes/
│   ├── config.php              ← DB credentials, app settings
│   ├── db.php                  ← PDO singleton
│   ├── auth.php                ← Auth class (login, session, RBAC)
│   ├── helpers.php             ← Utilities (CSRF, flash, badges, etc.)
│   └── layout/
│       └── sidebar.php         ← Role-aware sidebar nav
├── assets/
│   ├── css/style.css           ← Full dark enterprise stylesheet
│   └── js/
├── modules/
│   ├── user/                   ← User module pages
│   ├── analyst/                ← Analyst module pages
│   └── admin/                  ← Admin module pages
└── public/                       ← Web root (point Apache/Nginx here)
    ├── index.php               ← Public landing page
    ├── login.php               ← Login
    ├── register.php            ← Public sign-up (creates User role)
    ├── logout.php
    ├── dashboard.php           ← Role-adaptive dashboard
    ├── user/                   ← User-facing pages
    ├── analyst/                ← Analyst-facing pages
    └── admin/                  ← Admin-facing pages
```

---

## Setup Instructions

### 1. Database Setup

```sql
-- In MySQL / phpMyAdmin, run:
SOURCE /path/to/php-rbac-project/sql/schema.sql;
```

This creates the database, all tables, and a default Admin account.

### 2. Configure Environment

Copy `.env.example` to `.env` and set the database and application values for your environment.
The application reads these variables through `includes/config.php`.

Common variables:

```text
DB_HOST=127.0.0.1
DB_PORT=3306
DB_USER=root
DB_PASS=
DB_NAME=rbac_incident_db
DB_CHARSET=utf8mb4

SESSION_LIFETIME=3600
MAIL_TEST_MODE=true
MAIL_FROM=noreply@example.com
MAIL_FROM_NAME=CIRMS System
```

The `.env` file holds your real settings and is ignored by Git, so it is never uploaded.

### 4. Run the application

Using PHP's built-in server:

```bash
php -S localhost:8000 -t public
```

Then insert the returned hash:

```sql
INSERT INTO users (username, email, password_hash, role)
VALUES ('admin', 'admin@example.com', '$2y$...', 'admin');
```

---

## Roles & Permissions

| Feature                     | Admin | Analyst | User |
|-----------------------------|-------|---------|------|
| View Dashboard              | ✅    | ✅      | ✅   |
| Report Incident             | ✅    | ❌      | ✅   |
| View Own Incidents          | ✅    | ❌      | ✅   |
| View All Incidents          | ✅    | ✅      | ❌   |
| Update Incident Status      | ✅    | ✅      | ❌   |
| Assign Incidents to Analyst | ✅    | ✅      | ❌   |
| Create User/Analyst Account | ✅    | ❌      | ❌   |
| Manage All Accounts         | ✅    | ❌      | ❌   |
| View Audit Log              | ✅    | ❌      | ❌   |

---

## Incident Types
`phishing`, `malware`, `ddos`, `data_breach`, `unauthorized_access`, `ransomware`, `social_engineering`, `other`

## Severity Levels
`low` → `medium` → `high` → `critical`

## Status Workflow
`open` → `in_progress` → `resolved` → `closed`

---

## Security Features

- CSRF tokens on all forms
- Password hashing with `bcrypt` (cost 12)
- Session regeneration on login
- Prepared statements (PDO) — no SQL injection
- Role enforcement on every page
- Audit log for all key actions
- `htmlspecialchars` on all output (XSS protection)

---

## PHP Requirements

- PHP 8.1+
- Extensions: `pdo`, `pdo_mysql`, `mbstring`, `json`
- MySQL 8.0+ or MariaDB 10.6+

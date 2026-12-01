# Cyber Security Assistant — Integration Guide

## Overview

AI-powered cybersecurity chatbot for **User**, **Analyst**, and **Admin** modules. Non-security questions receive:

> Sorry, I can answer only cybersecurity-related questions.

## Folder Structure (new files only)

```
php-rbac-project/
├── sql/
│   └── chat_history.sql              ← Migration for existing databases
├── includes/
│   ├── chatbot/
│   │   └── ChatbotService.php        ← Validation, knowledge base, DB helpers
│   └── layout/
│       └── chatbot_widget.php        ← HTML widget (FAB + popup)
├── public/
│   └── api/
│       └── chatbot.php               ← AJAX endpoint (chat, history, clear)
├── assets/
│   ├── css/chatbot.css               ← Cyber-themed UI
│   └── js/chatbot.js                 ← Frontend logic
└── CHATBOT_INTEGRATION.md            ← This file
```

## Database Setup

**New install:** `sql/schema.sql` already includes `chat_history`.

**Existing database:** run in phpMyAdmin or MySQL CLI:

```sql
SOURCE sql/chat_history.sql;
```

Table schema:

| Column      | Type        | Description              |
|-------------|-------------|--------------------------|
| id          | INT         | Primary key              |
| user_id     | INT         | FK → users.id            |
| user_role   | ENUM        | admin / analyst / user   |
| message     | TEXT        | User question            |
| response    | TEXT        | Bot reply                |
| created_at  | TIMESTAMP   | Message time             |

## Modified Existing Files

| File | Change |
|------|--------|
| `includes/layout/sidebar.php` | One line: `require chatbot_widget.php` |
| `sql/schema.sql` | Added `chat_history` table (no changes to existing tables) |

**Not modified:** login, register, index, auth, incidents, dashboards logic, or any existing table definitions.

## Pages With Chatbot

Automatically shown on every page that includes `sidebar.php`:

- Dashboard
- User: my_incidents, report_incident, view_incident
- Analyst: all_incidents, assigned, update_incident
- Admin: accounts, create_account, audit_log

Public pages (login, register, landing) are **excluded**.

## API Endpoints

`POST public/api/chatbot.php`

| action   | Parameters        | Description                    |
|----------|-------------------|--------------------------------|
| chat     | message           | Send question, get response    |
| history  | —                 | Load last 30 messages          |
| clear    | —                 | Delete user's chat history     |

All requests require active session + CSRF token.

## Security Features

- Session authentication (`Auth::requireRole`)
- CSRF token validation
- Prepared statements (PDO)
- Input sanitization (strip tags, length limit 500)
- Rate limit: 1 req/sec, max 30/min per session
- XSS: escaped output in UI; HTML only from server KB
- Cybersecurity-only filter via keyword + knowledge matching

## Optional External API

To add OpenAI/other API later, extend `ChatbotService::generateResponse()` after the knowledge-base match. Keep the cybersecurity validator **before** any external call.

## Deployment (XAMPP)

1. Copy project files to `C:\xampp\htdocs\rbac-incident-system\`
2. Import `sql/chat_history.sql` if DB already exists
3. Hard refresh browser (`Ctrl+Shift+R`)
4. Log in as any role and open Dashboard — FAB appears bottom-right

## Testing

| Question | Expected |
|----------|----------|
| What is phishing? | Detailed phishing answer |
| What is ransomware? | Ransomware guidance |
| What is cricket? | Rejection message |
| Who is Salman Khan? | Rejection message |
| What is 2+2? | Rejection message |

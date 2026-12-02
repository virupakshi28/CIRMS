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
.
├── assets/             Static files (CSS, JS, images)
├── includes/           Config, database connection, and helper functions
├── modules/            Application logic by feature
├── public/             Web root: login, register, dashboards, user pages
│   ├── user/           Pages for reporting and viewing incidents
│   └── uploads/        Uploaded files (not tracked by Git)
├── sql/                Database scripts
│   ├── schema.sql
│   ├── password_reset.sql
│   └── chat_history.sql
├── .env.example        Example environment settings
├── CHATBOT_INTEGRATION.md
└── LICENSE
```

## Requirements

- PHP 8.0 or newer
- MySQL or MariaDB
- A web server (Apache via XAMPP, or PHP's built-in server)

## Setup

### 1. Clone the repository

```bash
git clone https://github.com/virupakshi28/CIRMS.git
cd CIRMS
```

### 2. Create the database

Create a database named `rbac_incident_db`, then import the SQL files in this order:

```bash
mysql -u root -p -e "CREATE DATABASE rbac_incident_db CHARACTER SET utf8mb4;"
mysql -u root -p rbac_incident_db < sql/schema.sql
mysql -u root -p rbac_incident_db < sql/password_reset.sql
mysql -u root -p rbac_incident_db < sql/chat_history.sql
```

You can also import them through phpMyAdmin (select the database, click **Import**, and upload each file).

### 3. Configure the environment

Copy the example file and edit it with your own values:

```bash
cp .env.example .env
```

On Windows PowerShell use `Copy-Item .env.example .env`.

```env
APP_ENV=development
APP_NAME=CIRMS
BASE_URL=http://localhost:8000/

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

Then open `http://localhost:8000/` in your browser.

Using XAMPP: place the project in `htdocs`, start Apache and MySQL, and set `BASE_URL` in `.env` to match the project's URL.

## Security Notes

- Database queries use PDO with prepared statements.
- Session cookies are set to `HttpOnly` and `SameSite=Strict`, and `Secure` is enabled over HTTPS.
- Never commit your real `.env` file or any file containing passwords or API keys.
- Before deploying, set `APP_ENV=production`, use a strong database password, and turn off mail test mode only when real mail is configured.

## Contributing

1. Fork the repository
2. Create a branch: `git checkout -b feature/your-feature`
3. Commit your changes: `git commit -m "Add your feature"`
4. Push the branch: `git push origin feature/your-feature`
5. Open a pull request

## License

This project is licensed under the terms in the [LICENSE](LICENSE) file.

## Author

Developed by [virupakshi28](https://github.com/virupakshi28).

# AJCE Events

Event portal for **Amal Jyothi College of Engineering** and visiting colleges. Teachers publish campus events; signed-in students and teachers browse, register, pay (when required), and collect certificates.

Live site: [https://events.ajce.in](https://events.ajce.in)

Stack: PHP 8, MariaDB/MySQL, HTML/CSS/JavaScript, Bootstrap 5, Firebase Auth (Google / Microsoft SSO for AJCE accounts).

## Features

- Public landing page with **Login to Access** modal
- **AES login** for official AJCE emails (`@amaljyothi.ac.in`, `@ajce.in`, and department subdomains)
- **Other college login / register** for external students and teachers
- Google and Microsoft SSO (Firebase) for AES accounts
- Passwordless registration → email link to set password
- Teacher tools: create/manage events, registrations, payments, reports, certificate design
- Student tools: explore events, registrations, payments, certificates
- Audience rules: AES users see all published events; other-college users see external-facing events

## Requirements

- Apache with PHP 8+
- MariaDB or MySQL 8+
- Composer is **not** required

## Project layout

```text
AJCE-Events/
├── index.php                 # Redirects to the public landing page
├── frontend/
│   ├── public/               # Landing, event list, event details
│   ├── auth/                 # Login, register, SSO endpoint, password flows
│   ├── student/              # Student dashboard and tools
│   ├── teacher/              # Teacher dashboard and tools
│   └── assets/               # CSS, JS, images, uploads
├── backend/
│   ├── config/               # App + database settings
│   └── includes/             # Auth, services, layouts
├── database/
│   ├── schema.sql            # Tables and roles
│   ├── events.sql            # Optional sample event SQL
│   ├── seed.php              # Demo AJCE accounts
│   └── seed_events.php       # Sample events
└── storage/                  # Local mail capture when APP_DEBUG is on
```

## Local setup (XAMPP)

1. Clone this repo into your Apache document root (or point a vhost at the folder).

2. Copy the local database override:

   ```bat
   copy backend\config\database.local.php.example backend\config\database.local.php
   ```

   If the example file is missing, create `backend/config/database.local.php`:

   ```php
   <?php
   declare(strict_types=1);

   define('DB_HOST', '127.0.0.1');
   define('DB_PORT', '3307'); // or 3306
   define('DB_NAME', 'ajce_event_management');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_CHARSET', 'utf8mb4');
   ```

3. Create the database and import schema:

   ```bat
   mysql -u root -h 127.0.0.1 -P 3307 -e "CREATE DATABASE IF NOT EXISTS ajce_event_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -h 127.0.0.1 -P 3307 ajce_event_management < database\schema.sql
   php database\seed.php
   php database\seed_events.php
   ```

4. Start Apache and open the site root (or `/AJCE-Events/` if that is the folder name under `htdocs`).

When `database.local.php` exists, the app runs in local/debug mode and can show verification codes on screen (XAMPP usually has no mail server).

## Production notes

- Point the document root at this project (or deploy into `public_html`).
- Do **not** deploy `database.local.php`.
- Set live credentials in `backend/config/database.php` (or a server-only override that is not committed).
- Ensure `events.ajce.in` (or your host) is listed under Firebase Authentication → Authorized domains.
- Google and Microsoft providers must be enabled in the Firebase project used by `auth.ajce.in`.

## Demo accounts

Password for both demo accounts: `Ajce@2026`

| Role | Name | Email |
| --- | --- | --- |
| AJCE student | Diya Mathew | demo.student@amaljyothi.ac.in |
| AJCE teacher | Anil George | demo.faculty@amaljyothi.ac.in |

Visiting students and external teachers can register from the public form. External teacher tools stay limited until an administrator approves the account.

## Auth summary

| Audience | How they sign in |
| --- | --- |
| AJCE (AES) | Email/password, or Google / Microsoft SSO |
| Other college | Register, verify email / set password, then Other college login |

Passwords are stored with PHP `password_hash()`. SSO sessions are verified with Firebase ID tokens before a local account is created or opened.

## License

Private college project for Amal Jyothi College of Engineering / AJCE Events.

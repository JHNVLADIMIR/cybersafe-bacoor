# Poblacion Cyber Safety Portal

**Report cyber incidents. Track cases. Stay safe online.**

A PHP 8 and MySQL web application for secure cyber incident reporting and awareness in Barangay Poblacion, Bacoor, Cavite. It uses procedural PHP with PDO, Bootstrap 5, vanilla JavaScript, and Chart.js.

## Requirements

- XAMPP for Windows with PHP 8.1+ and MySQL/MariaDB
- Apache and MySQL enabled in the XAMPP Control Panel
- PHP extensions `pdo_mysql`, `fileinfo`, and `mbstring`

## Setup

1. Place this project at `C:\xampp\htdocs\cirs`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Import the database schema from the project directory:

   ```powershell
   Set-Location C:\xampp\htdocs\cirs
   C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
   ```

   If the command-line import is unavailable, import `database\schema.sql` using [phpMyAdmin](http://localhost/phpmyadmin).
4. Confirm the schema import:

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root -e "USE cirs_db; SHOW TABLES;"
   ```

5. Open [http://localhost/cirs/](http://localhost/cirs/).

The default connection is configured in `config/db.php`: host `localhost`, database `cirs_db`, user `root`, and an empty password. Change it there if your local MySQL credentials differ. Do not use the empty-password defaults on a public server.

## Demo accounts

All three seeded accounts use `Password123!`.

| Role | Email |
| --- | --- |
| Administrator | `admin@cirs.local` |
| Cyber Desk Officer | `officer@cirs.local` |
| Resident | `resident@cirs.local` |

New resident registrations are pending until an administrator approves them. An account is locked after five failed sign-in attempts; an administrator can restore an account from **User management**.

## Main capabilities

- Public resident registration and application-status lookup
- Role-based sign-in, session renewal, CSRF protection, output escaping, and prepared SQL statements
- Resident profile management, incident submission, private report tracking, evidence attachments, and advisories
- Officer case review, status history, agency referrals, advisory publishing, and handled-case summaries
- Administrator registration approvals, account and role management, incident types, case statistics, and audit history
- JPG/JPEG, PNG, and PDF evidence only, up to 5 MB per file; uploaded names are replaced with random identifiers
- Responsive dashboard layout, theme toggle, and role-aware navigation

## Folder structure

```text
cirs/
├── admin/                  # Administrator pages
├── assets/
│   ├── css/theme.css        # Light/dark design system
│   └── js/app.js            # Shared frontend interactions
├── config/db.php           # PDO configuration
├── database/schema.sql     # Database schema and demo seeds
├── includes/                # Authentication, CSRF, helpers, and layout
├── officer/                 # Case and advisory management pages
├── resident/                # Resident reporting and profile pages
├── uploads/evidence/        # Private evidence storage (.htaccess protected)
├── index.php                # Public landing page
├── login.php                # Sign-in
└── register.php             # Resident registration
```

The evidence directory includes an Apache `.htaccess` rule to prevent script execution. Keep Apache's override rules enabled for this directory and do not expose its contents through a separate static file server.

## GitHub

The initial local commit contains the project source and excludes uploaded evidence. Create an empty repository on GitHub, then add its URL and push:

```powershell
Set-Location C:\xampp\htdocs\cirs
git remote add origin https://github.com/YOUR-USERNAME/YOUR-REPOSITORY.git
git push -u origin main
```

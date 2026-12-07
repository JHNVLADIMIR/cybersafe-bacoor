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
3. Optionally copy `.env.example` to `.env` and set `CIRS_DB_HOST`, `CIRS_DB_NAME`, `CIRS_DB_USER`, and `CIRS_DB_PASSWORD`. For the XAMPP default root account, the unmodified example is suitable. `.env` is ignored by Git.
4. Import the database schema from the project directory:

   ```powershell
   cmd /c "cd /d C:\xampp\htdocs\cirs && C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql"
   ```

   If the command-line import is unavailable, import `database\schema.sql` using [phpMyAdmin](http://localhost/phpmyadmin). If upgrading the older CIRS schema instead of creating a fresh database, apply migrations `001` and `002` exactly once, in order, then run the evidence verification backfill:

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root -e "source C:/xampp/htdocs/cirs/database/migrations/001_security_hardening.sql"
   C:\xampp\mysql\bin\mysql.exe -u root -e "source C:/xampp/htdocs/cirs/database/migrations/002_evidence_provenance_status.sql"
   C:\xampp\php\php.exe C:\xampp\htdocs\cirs\database\backfill_evidence.php
   ```

5. Confirm the schema import:

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root -e "USE cirs_db; SHOW TABLES;"
   ```

6. Open [http://localhost/cirs/](http://localhost/cirs/).

Database defaults are read by `config/db.php`: host `localhost`, database `cirs_db`, user `root`, and an empty password. Do not use the empty-password defaults on a public server. Production deployment requires TLS, a dedicated least-privilege DB account, protected environment configuration, and a reviewed retention policy.

## Demo accounts

All three seeded accounts use `Password123!`. Change these demo credentials before exposing any installation beyond a trusted local machine.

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
- JPG/JPEG, PNG, and PDF evidence only, up to 5 MB per file; extension, MIME, and file signature are checked; uploaded names are replaced with random identifiers; downloads require case access and are SHA-256 verified
- IP/user-agent audit context, per-IP authentication throttling, session expiry, account session-version invalidation, privacy notice consent, and CSV audit/case-summary exports
- Responsive dashboard layout, theme toggle, and role-aware navigation

## Database upgrade and demo data

- Fresh installation: import `database/schema.sql`.
- Existing schema: take a database backup, apply migrations `001` and `002` once, in order, then run `database/backfill_evidence.php`. The migrations are intentionally not idempotent. Backfill verifies legacy files and records recoverable metadata; missing or invalid files are explicitly marked unavailable and cannot be downloaded.
- Optional screenshot cases: import `database/seed_demo.sql` after the demo accounts exist. It adds 12 fake cases and sample case-history/referral records; it does not add fake evidence files.

## Upload configuration

The application enforces a 5 MiB limit per file and up to five files per report. XAMPP PHP also needs upload limits at least as large as the maximum request size; review `C:\xampp\php\php.ini` and set `file_uploads=On`, `upload_max_filesize=5M`, `post_max_size=30M`, and `max_file_uploads=5`. Restart Apache after editing `php.ini`.

Evidence and application logs are private to the application. The Apache `.htaccess` rules must be honored (`AllowOverride` enabled); if using another web server, configure equivalent deny and no-execution rules. A production deployment should move evidence outside the document root.

## Tests

Run the lightweight regression checks from PowerShell:

```powershell
C:\xampp\php\php.exe tests\run.php
```

The lockout check uses a temporary test account inside a database transaction and rolls the row back. These checks complement, but do not replace, a full browser-based workflow, penetration test, or automated accessibility audit.

See [docs/AUDIT.md](docs/AUDIT.md), [docs/TEST_RESULTS.md](docs/TEST_RESULTS.md), and [docs/SCREENSHOT_GUIDE.md](docs/SCREENSHOT_GUIDE.md) for audit scope, current checks, limitations, and screenshot steps.

## Folder structure

```text
cirs/
├── admin/                  # Administrator pages
├── assets/
│   ├── css/theme.css        # Light/dark design system
│   └── js/app.js            # Shared frontend interactions
├── config/db.php           # PDO configuration
├── database/
│   ├── schema.sql           # Fresh-install schema and demo accounts
│   ├── migrations/          # One-time upgrade script for older installs
│   └── seed_demo.sql        # Optional 12-case screenshot data
├── docs/                    # Audit, test results, and screenshot guide
├── includes/                # Security, authorization, CSRF, helpers, and layout
├── officer/                 # Case and advisory management pages
├── resident/                # Resident reporting and profile pages
├── storage/logs/            # Private error logs
├── tests/                   # PHP security regression checks
├── uploads/evidence/        # Private evidence storage (.htaccess protected)
├── index.php                # Public landing page
├── login.php                # Sign-in
└── register.php             # Resident registration
```

The evidence directory includes an Apache `.htaccess` deny rule. Evidence links use `download_evidence.php`, which checks access and integrity before streaming. Keep Apache overrides enabled for this directory and do not expose its contents through a separate static file server.

## GitHub

The initial local commit contains the project source and excludes uploaded evidence. Create an empty repository on GitHub, then add its URL and push:

```powershell
Set-Location C:\xampp\htdocs\cirs
git remote add origin https://github.com/YOUR-USERNAME/YOUR-REPOSITORY.git
git push -u origin main
```

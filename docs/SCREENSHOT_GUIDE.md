# Screenshot Guide

Use the local app at `http://localhost/cirs/`. Sign in with the demo role account in `README.md`. Replace demo data with safe, fictional values only; never show real resident data in school documents.

## Pages to capture

1. **Public landing page** — `index.php`: hero, three reporting steps, recent scam advisories and agency/help footer.
2. **Resident homepage** — `resident/dashboard.php`: report totals, active cases, unread updates and recent reports.
3. **Resident report form** — `resident/submit_report.php`: form labels, required fields and evidence drop zone before file selection.
4. **Evidence validation** — on the report form, choose an unsupported file or a file larger than 5 MiB and capture the inline error; do not upload real personal data.
5. **Resident case list** — `resident/my_reports.php`: reference search, status, pagination/empty state and unread update banner.
6. **Resident case detail** — `resident/view_report.php`: timeline, report information and authorized evidence link.
7. **Resident advisories** — `resident/advisories.php`: newest-first advisory cards.
8. **Officer homepage and queue** — `officer/dashboard.php`, `officer/reports.php`: summary cards, search and status filter.
9. **Officer case handling** — `officer/case.php` and `officer/referral.php`: status/remarks, timeline, evidence links and external agency reference form.
10. **Officer case summary** — `officer/summary.php`: officer-handled cases and CSV export.
11. **Admin homepage** — `admin/dashboard.php`: registrations, reports, case summary and review link.
12. **Admin access controls** — `admin/registrations.php`, `admin/users.php`, `admin/reset_password.php`: approval, masked personal details, role/status controls and reset process.
13. **Admin statistics/audit** — `admin/statistics.php`, `admin/audit_logs.php`: charts, server-side audit search, IP context and CSV download.
14. **Privacy notice** — `privacy.php`: purpose, sharing, safeguards, retention caveat and registration consent.
15. **Dark theme and responsive layout** — capture dashboard and form at 360 px, 768 px, and 1280 px widths; include focus state and mobile sidebar.

## Submit Incident Report code images

For code screenshots, use a readable editor font and capture the entire relevant block with line numbers:

- `resident/submit_report.php`: request method and CSRF verification; server-side field/type/size/signature validation; transaction, reference number, database insert, evidence move/hash metadata, and audit log/rollback.
- `resident/submit_report.php`: client-facing form including `required`/`accept` fields, feedback containers, CSRF field, and evidence drop zone.
- `assets/js/app.js`: drag/drop and client-side file size/type feedback. Explain that client validation improves usability only; the PHP checks remain authoritative.
- `includes/evidence.php`: shared MIME/signature and size guard.

Do not crop out the file name or comments that make it clear which lines are server-side versus browser-side. The feature deliberately has no resident edit/delete action after submit.

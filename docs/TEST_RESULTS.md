# Test Results

**Run date:** 2026-12-07
**Environment:** PHP 8.2 CLI from XAMPP, local Apache/MySQL, `cirs_db`.

## Automated checks

| Check | Result | Notes |
|---|---|---|
| `php -l` for every PHP file | PASS | 42 PHP files linted with XAMPP PHP 8.2.12. |
| Focused regression script | PASS | 32 checks: CSP page scoping, role allow/deny helpers, report-owner policy, five-failure lockout, CSRF comparison, upload MIME/signature/count/size/provenance rejection, XSS escaping, CSV formula mitigation, password policy, and SQLi-shaped bound input. |
| Migration on existing local DB | PASS | `001_security_hardening.sql` applied once; expected `session_version`, evidence provenance, resident-seen and audit request metadata columns added. |
| Legacy evidence migration | PASS | `002_evidence_provenance_status.sql` applied; backfill script ran with zero pending legacy rows in the local database. |
| Demo seed | PASS | 12 sample reports and 2 referral records loaded. |
| Fresh schema import | PASS | Imported into a temporary validation database; all 9 tables were created and the test database was removed afterward. |
| Prepared statement mode | PASS | PDO configured with emulated prepares disabled; SQL-injection-shaped email remains a literal bound value in regression test. |
| Route-specific CSP in browser | PASS | Admin dashboard denies inline style attributes; statistics charts render with the route-specific Chart.js policy; incident-type confirmation modal opens without CSP console errors. |

The PHP script uses a short transaction with a temporary account for lockout behavior and rolls it back. The upload tests validate shared guards/signatures; they do not emulate Apache multipart upload internals.

## Role-by-page access matrix

`Allowed` means the intended role has access. `Denied` means the page is protected by `require_role()` or guest-only routing. Individual object access must still be checked in SQL.

| Page/module | Guest | Resident | Officer | Administrator |
|---|---|---|---|---|
| Landing, registration, privacy notice | Allowed | Allowed | Allowed | Allowed |
| Sign-in / registration status | Allowed | Allowed | Allowed | Allowed |
| Resident dashboard/profile/report submit/list/detail/advisories | Denied | Allowed (own cases only) | Denied | Denied |
| Officer dashboard/report queue/case/referral/advisory CRUD/summary/export | Denied | Denied | Allowed | Allowed for shared report queue only; admin does not get officer-only advisory/summary functions |
| Admin dashboard/registrations/users/password reset/types/statistics/audit/export | Denied | Denied | Denied | Allowed |
| Evidence download | Denied | Own report only | Any case | Any case |
| Logout | Denied | POST + CSRF | POST + CSRF | POST + CSRF |

The access matrix is based on route guards and shared policy helpers, with helper-level role and IDOR regression tests. Direct HTTP denial for every route has not been exhaustively crawled.

## User workflow

| Step | Result | Verification |
|---|---|---|
| Register a new resident and check pending status with private code | PASS | Completed in the browser with synthetic test data; the lookup returned Pending. |
| Admin approval and approved resident login | PASS | Approved through the admin POST form and signed in as the synthetic resident. |
| Resident report submission with evidence | PASS | Submitted required fields and a temporary 1×1 PNG; generated a unique reference and evidence record. |
| Officer status update and agency referral | PASS | Added Under Review remarks, then referred to DICT with a test reference. Both appeared in the case timeline. |
| Resident sees updates and unread notifications | PASS | Resident view showed both entries and a badge count of 2; marking read cleared the badge. |
| Resident IDOR and role denial | PASS | Resident request for another resident's report returned 404; admin audit page returned HTTP 403 to resident. |
| Evidence authorization and integrity stream | PASS | Evidence download passed MIME/size/hash checks and produced download audit events. |
| Admin statistics and audit | PASS | Three chart canvases rendered; audit search found the synthetic report submission event. |

Temporary test account, report, evidence, and file fixture were removed after verification. The optional 12-record demo dataset remains.

Do not treat “not re-executed” as a successful end-to-end assertion. Re-run the workflow after deployment and capture the screenshots described in `docs/SCREENSHOT_GUIDE.md`.

## Responsive/accessibility checks

Browser viewport checks at 360, 768, and 1280 px were run on the administrator audit, statistics, and dashboard pages; each had document width equal to viewport width (no horizontal page overflow). This is a sample rather than every page. Automated contrast, full WCAG criteria, and screen-reader testing remain release checks.

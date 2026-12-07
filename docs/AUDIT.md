# Security, SRS, and Quality Audit

**Application:** Poblacion Cyber Safety Portal, Barangay Poblacion, Bacoor, Cavite
**Review date:** 2026-12-07
**Scope:** PHP 8 procedural application, PDO/MySQL persistence, evidence handling, authorization, shared UI and local XAMPP operation. This is a source review and local verification, not a penetration test, legal opinion, or certification.

## Standards translated into project checks

| Reference | Checks applied to this app |
|---|---|
| [OWASP Top 10:2021](https://owasp.org/Top10/) | A01: deny-by-default role checks and report ownership in SQL; A02: password hashing, session controls, TLS deployment requirement; A03: prepared SQL and output encoding; A04: CSRF, safe state changes, constrained uploads; A05: secure headers and production configuration; A06: track PHP/runtime/library updates; A07: approved-account checks, generic login errors, lockout and IP throttle; A08: keep credentials out of Git and protect evidence; A09: log security actions without exposing secrets; A10: validate and constrain all user-controlled values. |
| [OWASP ASVS 4.0.3](https://owasp.org/www-project-application-security-verification-standard/) Level 2 | Verify authentication and account lifecycle; server-side authorization on each object; session cookie flags, renewal and expiry; CSRF tokens for mutations; contextual output encoding; native PDO prepared statements; upload allowlist, size/type/signature checks and private download; safe errors/security headers; audit relevant actions; privacy-relevant data protection. ASVS control IDs should be assigned in a formal release assessment before claiming conformance. |
| [Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html) | Generic authentication response; strong password handling; approved-only login; five-failure account lock and IP-based request limiting; rehash on sign-in; account recovery restricted to staff. |
| [Session Management Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html) | Strict session mode; cookies only, HttpOnly, SameSite=Strict, Secure under HTTPS; session ID rotation at login; 15-minute inactivity and 8-hour absolute lifetime; session-version checks after privilege changes. |
| [File Upload Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html) | JPEG/PNG/PDF allowlist; 5 MiB limit; extension + `finfo` + signature checks; random storage names; Apache deny rule; authorized PHP streaming; upload actor, size, MIME, SHA-256, timestamps and download audit. |
| [CSRF Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html) | Session-bound unpredictable tokens, constant-time comparison, token verification on POST mutation handlers; GETs are used only for display/search/download. |
| [XSS Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html) | HTML text and attributes pass through `htmlspecialchars`; scripts are external or nonce-authorized; no inline event handlers; CSP is defense in depth, not a substitute for encoding. |
| [SQL Injection Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html) | PDO native prepares, user values bound separately; only fixed allowlisted SQL fragments are selected conditionally; tests cover injection-shaped input. |
| [PHP The Right Way](https://phptherightway.com/) and [PSR-12](https://www.php-fig.org/psr/psr-12/) | Central config/helpers; strict typing in key shared modules; explicit exceptions, prepared PDO, small functions, consistent formatting, docblocks and no framework dependency. Full PSR-12 conformance has not been run through a dedicated formatter/linter. |
| [Philippine Data Privacy Act, RA 10173](https://privacy.gov.ph/data-privacy-act/) | Collect only account/case fields needed for intake and follow-up; privacy notice and explicit registration consent; mask contact/email in user lists; restrict role/object access; retain an audit trail; require a DPO-approved retention and disposal schedule before production. |
| [WCAG 2.2](https://www.w3.org/TR/WCAG22/) AA | Semantic labels, skip link, visible focus, keyboard-operable controls, current-page navigation, accessible status/strength feedback, reduced-motion support, responsive layouts and contrast-aware theme tokens. Automated contrast, screen-reader, and full 360/768/1280 manual coverage remain release checks. |
| Digital evidence / [NIST SP 800-86](https://csrc.nist.gov/pubs/sp/800/86/final) | Preserve the submitted original; record uploader, time, size, MIME and SHA-256; verify hash before download; log access; limit access to authorized case roles; document agency handoff/reference. NIST's forensic handling guide is general guidance, not a chain-of-custody certification for this application. |
| Public reporting-service expectations | Resident-facing reporting, reference-based tracking, evidence intake, clear progress timeline, referral outcome/reference, public advisories and privacy guidance are supported. Official [PNP Anti-Cybercrime Group](https://acg.pnp.gov.ph/), [DICT](https://dict.gov.ph/), and [NBI](https://nbi.gov.ph/) material is useful for handoff guidance; this review does not assert that this barangay portal is integrated with those agencies or substitutes for their official filing channels. |

## SRS compliance checklist

| Requirement | Result | Evidence / qualification |
|---|---|---|
| Guest registration is pending; admin approves; only approved users sign in; four roles exist | PASS | `register.php`, `admin/registrations.php`, `login.php`, `includes/auth.php`, `database/schema.sql`. |
| Lockout after five failures; password hashing; unique emails | PASS | Atomic counter in `includes/functions.php`; `users.email` unique; bcrypt cost 12 and login rehash in `login.php`. |
| Required incident fields, unique reference, initial Submitted status | PASS | `resident/submit_report.php`; DB unique key/default in schema. |
| Evidence images/PDF, 5 MiB each; own reports only; submitted reports immutable to resident | PASS | `includes/evidence.php`; upload page; ownership predicate in resident SQL and `download_evidence.php`; no resident edit/delete route. |
| Officer/Admin access all reports; status history; referrals with agency and reference | PASS | `officer/reports.php`, `officer/case.php`, `officer/referral.php`; role protected and updates timestamped. |
| Newest-first advisories; officers manage content | PASS | `resident/advisories.php`, `officer/advisories.php` and `officer/advisory_form.php`. |
| Required audit events; admin-only logs and statistics | PASS | Shared `log_action()` calls, `admin/audit_logs.php`, `admin/statistics.php`; app provides no audit update/delete feature. |
| Officer summary limited to cases handled by that officer | PASS | `officer/summary.php` and `officer/export_summary.php` filter via `case_updates.officer_id`. |

## Findings and remediation status

### Critical

No confirmed critical defects remain in the locally verified scope. This is not a claim that the system has passed a penetration test.

### High

No confirmed high-severity defects remain in the locally verified scope. Production deployment controls listed under limitations are mandatory and are not demonstrated by a local XAMPP test.

### Medium

1. **Retention is not formally approved or automated.** The notice requires a barangay DPO-approved retention schedule. No purge duration is guessed because automatically deleting incident records/evidence without the barangay's case-retention policy risks unlawful or premature destruction. This remains a production governance prerequisite, not a value the code can safely choose.

### Remediated during follow-up

1. Application-authored inline `style` attributes and DOM style mutations were replaced with stylesheet classes. Script policy uses a per-response nonce and does not permit inline scripts. The `style-src-attr` exception is restricted to Chart.js and SweetAlert2 routes; other routes deny inline style attributes. Browser checks confirmed charts render, the confirmation modal opens, and neither route reports CSP violations.
2. Migration `002` marks pre-existing evidence as `legacy_pending`; the CLI backfill verifies paths, extension, MIME, size, signature and SHA-256, records the reporter as uploader (the original application accepted evidence only from residents), and marks unverifiable files unavailable. The download route denies pending/unavailable files. The current local database had zero legacy evidence rows.
3. Audit rows have no update/delete application route. A production database account should still be least-privilege and forward logs to an external append-only destination.
4. Account lockout and IP limiting are in place; shared-NAT tuning and edge-level distributed rate limiting remain production gateway concerns.

### Low

1. The local demo accounts share the published sample password. Replace them before exposure; they are for local screenshots only.
2. The Apache upload/log protections require `.htaccess` to be honored. Move evidence outside the document root and configure equivalent server rules outside XAMPP.
3. Download access logging records each event in the application DB, but no signed chain-of-custody manifest or externally trusted timestamp is produced.

## Scorecard (0-10)

Scores reflect implemented source and the local checks recorded in `docs/TEST_RESULTS.md`, not independent certification.

| Category | Before | After | Evidence and remaining gap |
|---|---:|---:|---|
| Security | 5 | 8 | `includes/security.php:10-100`, `includes/auth.php:15-64`, `login.php:10-40`, `includes/evidence.php:8-54`, `download_evidence.php:7-70`. Scripts use a nonce; application styles are externalized; inline style attributes are permitted only on Chart.js/SweetAlert2 routes. Retention approval, least-privilege deployment, and external append-only logs remain. |
| Business-rule compliance | 7 | 9 | `register.php:9-46`, `admin/registrations.php:8-25`, `resident/submit_report.php:22-159`, `resident/view_report.php:9-48`, `officer/case.php`, `officer/referral.php`, `officer/summary.php`. Reference tracking and unread updates are in `resident/my_reports.php:9-68`. |
| Database design | 6 | 9 | `database/schema.sql:2-113`, `database/migrations/001_security_hardening.sql:1-23`, `database/migrations/002_evidence_provenance_status.sql:1-11`. InnoDB/utf8mb4, FKs, unique/index constraints, enums, and provenance-aware legacy migration. |
| Code quality/architecture | 5 | 8 | Shared functions/policy/evidence in `includes/functions.php:12-187`, `includes/policy.php:8-26`, `includes/evidence.php:8-51`; procedural style avoids unnecessary framework dependencies. Some older page formatting/repetition remains. |
| UI/UX | 7 | 8 | Tokens at `assets/css/theme.css:4-39`, breakpoints at `assets/css/theme.css:221-259`, resident search at `resident/my_reports.php:59-68`, password meter at `assets/js/app.js:38-66`. Full cross-browser regression not completed. |
| Accessibility | 5 | 7 | Skip link `includes/header.php:37-38`, focus and reduced motion `assets/css/theme.css:48,258-259`, labels and feedback in forms. Full WCAG contrast/assistive-technology audit is outstanding. |
| Performance | 6 | 8 | Server pagination/search: `officer/reports.php:9-69`, `resident/my_reports.php:9-68`, `admin/audit_logs.php:8-48`; indexes `database/schema.sql:50-51,108-110`. Admin user list and some secondary screens remain unpaginated; no load test. |
| Error handling/logging | 5 | 8 | Generic exception response and protected log location `includes/security.php:48-88`; audit IP/UA `includes/functions.php:116-127`. Operational rotation, monitoring, and retention need deployment policy. |
| Documentation | 4 | 9 | Setup and limits in `README.md`; source summaries, compliance, and remaining gaps in this file and `docs/TEST_RESULTS.md`; the DPO policy itself is external. |
| Testability | 3 | 8 | `tests/run.php:1-105` contains 32 checks; full local browser flow is recorded in `docs/TEST_RESULTS.md`. No CI pipeline or full PHPUnit/integration matrix. |

Categories below 9 remain below that target for the reasons shown, rather than being represented as fully certified. Highest value next steps: obtain the DPO-approved retention schedule, complete accessibility/device checks, and deploy with a least-privilege account, TLS, and off-host logs.

## Sources and access notes

Official standards pages above were consulted for this review. A standards summary is not a line-by-line ASVS assessment. Government sites describe their own services; the portal records referrals but has no API integration. Agency portal access and current submission processes must be confirmed by the barangay before residents are directed to them.

# Iteration 9 — Security, Accessibility, and Polish

## Security review (NFR-02)

The security review identified these confirmed findings; each has been fixed:

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟠 HIGH | `admin/scholarship_save.php` | 20-38 | Admin mutations lacked authenticated role checks; loopback and debug checks were not sufficient. | 9/10 |
| 2 | 🟡 MEDIUM | `admin/scholarship_export.php` | 145-147, 202-230 | CSV cells could contain spreadsheet formula prefixes from imported text. | 9/10 |
| 3 | 🟡 MEDIUM | `includes/security.php` | 15-23 | Session cookies did not set the Secure attribute for HTTPS requests. | 9/10 |

Fixes:

- Every PHP entry point in `admin/` requires an Administrator or Super-admin session; the audit log is Super-admin-only. Anonymous requests go to sign-in, and other roles receive HTTP 403.
- CSV values beginning with formula characters (including after whitespace) are prefixed as text. A focused CLI test covers null, regular text, and formula-prefixed values.
- Session cookies use Secure on HTTPS. Account pages and authenticated actions reject plain HTTP when `APP_DEBUG` is false. Authenticated sessions expire after 30 minutes idle.
- The first Super-admin can be created through the CLI-only `tools/create_initial_super_admin.php`; it refuses web requests and refuses to create another active Super-admin.
- Local integration checks confirmed anonymous admin access redirects to sign-in, a Student is denied access, and a Super-admin can access the dashboard and audit log.

## Accessibility review (NFR-03)

- Added a keyboard-focusable “Skip to main content” link and focus target to each page with a main landmark.
- Added visible keyboard focus styling and reduced-motion handling in the shared stylesheet.
- Added accessible names and text summaries for both public and admin charts.
- Browser checks found no unlabeled form controls or images missing `alt` text on the tested page templates.
- Keyboard checks confirmed the skip link moves focus to the main content and the mobile navigation and admin dropdown can be opened.

## Responsive checks (NFR-01)

Tested page templates at 375px, 768px, and 1280px. All reported no horizontal page overflow.

| Page group | Templates checked | Widths | Result |
|---|---:|---|---|
| Public and account entry | 9 | 375px, 768px, 1280px | Pass |
| Student and Parent | 6 | 375px, 768px, 1280px | Pass |
| Admin | 13 | 375px, 768px, 1280px | Pass |

## Performance check (NFR-04)

Measured five local HTTP requests per route with the current 274-scholarship dataset:

| Route | Median | Range | Target |
|---|---:|---:|---:|
| Filtered scholarship search | 233 ms | 210–308 ms | Under 2 seconds |
| Admin dashboard, including usage queries | 77 ms | 74–110 ms | Under 2 seconds |

No additional indexes were added because the measured pages are comfortably below the target on the current dataset.

## Admin usage statistics (FR-DASH-03)

The role-protected admin dashboard displays users by role, the five most-saved active scholarships, and the five most-searched states and fields. Search analytics retain only selected filter IDs; search keywords and visitor identities are not recorded.

## Staging deployment

Not completed: no staging host, deployment target, or authorized deployment mechanism was available in this workspace. Before deployment, configure `APP_DEBUG=false`, HTTPS, and the server-only database settings.

# Pathways to Scholarships

ICS 325 Final Project — Fall 2026

## Project Overview

Pathways to Scholarships is a web application designed to help middle and high school students and their families find scholarships based on state, grade level, and field of study.

## Required Technologies

- HTML5
- CSS3
- JavaScript
- jQuery
- Bootstrap 5
- PHP 8.x
- MySQL 8.x
- PDO prepared statements

## Development

This project follows the professor's 10-iteration development plan.

Current iteration: Iteration 9 — Security, Accessibility, and Polish.

## Family Accounts

- Register as a Student or Parent at `pages/register.php`, then sign in at `pages/login.php`.
- Students manage their own profile; Parents can create and manage multiple child profiles.
- Choose a profile on the scholarships page to save or remove scholarships. Saved scholarships support application-status tracking.
- Use `pages/my_matches.php` for profile-based matches, `pages/upcoming_deadlines.php` for due dates, and `pages/parent_dashboard.php` for a family's combined view.
- Profile and saved-scholarship requests are scoped to the signed-in account; IDs supplied by another user are rejected.
- Administrators see role-based usage statistics; search metrics record selected filters, not keywords or visitor identities.

## Initial Administrator Setup

Admin pages require an authenticated Administrator or Super-admin account.
Self-registration is limited to Student and Parent accounts. To create the
first Super-admin, run `tools/create_initial_super_admin.php` from the PHP CLI
with `PATHWAYS_INITIAL_ADMIN_NAME`, `PATHWAYS_INITIAL_ADMIN_EMAIL`, and
`PATHWAYS_INITIAL_ADMIN_PASSWORD` set in the process environment. The script
refuses web requests and will not create another account once an active
Super-admin exists.

For staging/production, set `APP_DEBUG` to `false` in the server-only
configuration and serve the app over HTTPS. Authenticated requests are rejected
over plain HTTP when debug mode is disabled.

Iteration 9 security, accessibility, responsive, performance, and deployment
status is recorded in `docs/iteration-9-checklist.md`.

Run the focused PHP checks with:

```text
php tests/php/csv_export_value_test.php
php tests/php/security_session_test.php
```

## Team Workflow

Development work is completed on feature branches and merged into main through reviewed pull requests.

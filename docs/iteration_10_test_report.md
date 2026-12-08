# Iteration 10 — End-to-End Test Report

## Test Environment

- Date: December 7, 2026
- Application: Pathways to Scholarships
- Environment: Local XAMPP, PHP, and MySQL-compatible database
- Browser: Google Chrome
- Local URL: http://127.0.0.1:8080/
- Roles: Visitor, Student, Parent, Administrator, Super-admin

## Visitor Tests

| ID | Test steps | Expected result | Actual result | Status |
|---|---|---|---|---|
| V01 | Open public website | Public pages available | Public pages accessible | Pass |
| V02 | Search scholarships | Matching records displayed | Search results displayed | Pass |
| V03 | Open scholarship details | Scholarship information displayed | Details accessible | Pass |

## Student Tests

| ID | Test steps | Expected result | Actual result | Status |
|---|---|---|---|---|
| S01 | Log in as Student | Student account accessible | Login successful | Pass |
| S02 | Open academic profile | Profile displayed | Profile accessible | Pass |
| S03 | Open My Matches | Personalized results | 114 matches: 90 national, 24 state/local | Pass |
| S04 | Open saved scholarships | Saved records displayed | Records displayed | Pass |
| S05 | Change application status | Status persisted | In Progress; Status saved | Pass |
| S06 | Open upcoming deadlines | Upcoming deadlines displayed | 3 deadlines within 30 days | Pass |
| S07 | Access admin dashboard | Access denied | HTTP 403 Forbidden | Pass |

## Parent Tests

| ID | Test steps | Expected result | Actual result | Status |
|---|---|---|---|---|
| P01 | Open child profiles | Both profiles displayed | Two profiles displayed | Pass |
| P02 | Select Child One | Profile-specific matches | 50 matches: 39 national, 11 state/local | Pass |
| P03 | Select Child Two | Matching results change | 32 national matches | Pass |
| P04 | Switch saved scholarship profiles | Separate saved records | Different records displayed for each child | Pass |
| P05 | Access admin dashboard | Access denied | HTTP 403 Forbidden | Pass |

## Administrator Tests

| ID | Test steps | Expected result | Actual result | Status |
|---|---|---|---|---|
| A01 | Open dashboard | Charts and statistics displayed | Dashboard rendered | Pass |
| A02 | Filter scholarships by Minnesota | Filtered records displayed | 26 matching records | Pass |
| A03 | Open existing scholarship edit form | Existing values displayed | Form populated | Pass |
| A04 | Open import history and batch 18 | Previous validation results displayed | 297 rows; 92 warnings; 205 duplicates; 0 errors | Pass |
| A05 | Open data quality dashboard | Quality indicators displayed | Eight checks displayed | Pass |
| A06 | Open coverage report | Coverage statistics displayed | 17 states covered; 123 national records | Pass |
| A07 | Access Super-admin user management | Access denied | HTTP 403 Forbidden | Pass |
| A08 | Open provider management | Provider records displayed | Provider table rendered | Pass |
| A09 | Open usage statistics | Four aggregate reports displayed | All four reports displayed | Pass |
| A10 | Download CSV export | Export generated and audited | CSV export audit entries recorded | Pass |

## Super-admin Tests

| ID | Test steps | Expected result | Actual result | Status |
|---|---|---|---|---|
| SA01 | Open user management | User accounts displayed | Four active accounts displayed | Pass |
| SA02 | Open reference data | Lookup tables available | Six reference groups displayed | Pass |
| SA03 | Open audit log | Recorded actions displayed | Login, export, and import events displayed | Pass |
| SA04 | Inspect last active Super-admin | Deactivation restricted | Disabled deactivation control displayed | Pass - UI only |

## Historical Automated Evidence

Iteration 9 reports recorded:

- 340/340 access-control checks.
- 376/376 security checklist checks.
- 23/23 security integration checks.
- 213/213 browser accessibility and responsive checks.
- Zero detected automated accessibility violations.

These are historical results, not a new execution of the
complete automated suites against the Iteration 10 release.

## Remaining Verification

- Full automated regression on the final release candidate.
- Create, update, delete, and password reset workflows not
  individually repeated during this manual test round.
- Server-side last-active-Super-admin protection regression.
- Import commit and rollback regression on an isolated database.
- Final responsive and accessibility regression.
- External user acceptance testing.
- Production desktop and mobile verification.

## Conclusion

Core workflows across all five roles were demonstrated locally.
No new blocking defects were identified in the documented
manual checks. Full release acceptance remains pending.

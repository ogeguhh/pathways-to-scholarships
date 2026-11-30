# Iterations 1–7 Correction and Regression Report

Date: November 30, 2026

## Automated Test Results

| Test Group | Passed | Failed |
|---|---:|---:|
| Role-based access control | 340 | 0 |
| Duplicate detection | 8 | 0 |
| Registration validation | 8 | 0 |
| Search regression | 24 | 0 |
| Scholarship CRUD lifecycle | 6 | 0 |
| Account lifecycle | 18 | 0 |
| Bulk operations and provider management | 11 | 0 |
| Total | 415 | 0 |

## Browser Verification

- AJAX scholarship search: Passed
- AJAX pagination: Passed
- Super-admin interface protection: Passed
- Public and admin dashboard rendering: Passed

## Requirements Addressed

- FR-IMP-06: Instructor-approved composite duplicate key.
- FR-IMP-09: Import uploader and contributor attribution.
- FR-ADM-01: Scholarship CRUD and soft archiving.
- FR-ADM-03: Verification and administrator attribution.
- FR-ADM-04: Provider editing and merging.
- FR-ADM-05: Bulk archive and verification.
- FR-DQ-01: Six-month stale threshold and similar-name detection.
- FR-DQ-02: Active dataset CSV exports.
- FR-DQ-03: State and national theme coverage.
- FR-DASH-01: Required Chart.js visualizations.
- FR-DASH-02: Required summary statistics.
- FR-AUTH: Registration, authentication and access control.
- FR-SA-02: Account activation and deactivation.
- FR-SA-03: Temporary password reset and mandatory change.
- FR-SA-05: Administrative audit logging.

## Verified Dataset

- Active scholarships: 302
- National scholarships: 117
- State/local scholarships: 185
- States covered: 18
- Known listed award dollars: $949,650
- Scholarships with known award amounts: 146
- Middle school accessible scholarships: 16
- Missing official URLs: 0
- Invalid historical dates: 0
- Duplicate active composite keys: 0

## Local Search Performance

- Average: 0.013 seconds
- Slowest: 0.155 seconds
- Required target: Under 2 seconds

## Implementation Decisions

- Duplicate key: normalized URL plus scholarship name.
- Similar-name detection threshold: 85 percent.
- Potential duplicates require manual review.
- Combined imports support optional contributor attribution.
- Unknown contributor identities are not fabricated.
- Award totals use the lower known amount for ranges.
- AJAX search updates results after form submission.

## Known Limitations

- 94 national scholarships lack assigned themes.
- 39 active scholarships lack verification dates.
- 11 invalid class import rows were excluded.
- Full dataset availability depends on class submissions.
- Exact search filter accuracy requires further testing.
- Session inactivity and concurrent administrator protection
  require additional targeted verification.
- Optional XLSX contributor support requires testing.
- Fresh installation and historical deliverables require review.
- Full accessibility, responsive and production performance
  testing remain for later iterations.
- Passing assertions do not establish exhaustive requirements
  compliance.

## Next Iteration

Iteration 8: Student and Parent Features.
Requirements FR-USER-01 through FR-USER-06.

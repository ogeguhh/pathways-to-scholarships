# Iteration 10 — Fresh Database Installation

## Test Environment

- Date: December 7, 2026
- Database engine: MariaDB 10.4.28
- Test database: pathways_release_test
- Original development database: unchanged

## Installation Files

1. sql/schema_v1.sql
2. sql/seed_final_dataset.sql

Both SQL files were successfully imported into a newly
created, isolated database.

## Results

| Verification | Actual result |
|---|---:|
| Database tables | 21 |
| Active scholarships | 301 |
| Archived scholarships | 0 |
| National scholarships | 123 |
| State/local scholarships | 178 |
| Providers | 220 |
| States including National | 51 |
| Roles | 5 |
| Grade levels | 7 |
| Categories | 28 |
| Fields of study | 50 |
| National themes | 29 |
| Scholarship-grade associations | 419 |
| Scholarship-category associations | 373 |
| Scholarship-field associations | 393 |
| Private account and activity records | 0 |
| Invalid provider references | 0 |
| Duplicate groups | 0 |
| Demo scholarships | 0 |
| Private scholarship references | 0 |

## Result

PASS — Fresh schema and final dataset installation.

The distributable dataset excludes archived scholarships,
private accounts, saved scholarships, contact messages,
search history, audit history, and historical import batches.

## Limitations

Administrative accounts must be created separately using
the existing secure account setup procedure.

Free-text scholarship information requires privacy review
before public distribution.

Production database compatibility and application testing
against the newly installed database remain to be verified.

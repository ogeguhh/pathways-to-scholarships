# Pathways to Scholarships — Administrator Guide

## Administrator Access

Log in using an authorized Administrator or Super-admin account.
Administrative accounts cannot be created through public registration.

## Scholarship Management

1. Open Manage Scholarships.
2. Search, sort, or filter scholarship records.
3. Create or edit scholarship information.
4. Review official URLs and eligibility requirements.
5. Mark verified records when information has been confirmed.
6. Archive records that should no longer appear in active results.
7. Use bulk actions for appropriate verification or archival operations.

## Importing Scholarship Data

1. Open Import Scholarships.
2. Download the recommended data template.
3. Prepare CSV or XLSX files using the required fields.
4. Upload the files.
5. Review the import validation report.
6. Correct blocking errors and investigate warnings.
7. Commit approved Ready and Warning records.
8. Review the committed records and import history.

### Validation Statuses

- Ready: Passed validation.
- Warning: Eligible for import after review.
- Duplicate: Excluded as a duplicate.
- Error: Blocking validation problem.

Duplicate identification uses normalized official URL and
scholarship name. Different awards sharing a URL are flagged
for review rather than automatically treated as identical.

## Import Rollback

Use the available rollback workflow for an incorrect
committed batch. Back up the database and review the
affected records before performing rollback.

Never roll back the final master dataset merely to test
the feature. Use an isolated regression database.

## Provider Management

Review provider names and types. Merge duplicate provider
records only after confirming that they represent the same
organization.

## Data Quality and Coverage

Review expired deadlines, missing fields, stale verification
dates, missing grade associations, classification inconsistencies,
and possible duplicates.

Use the coverage report to identify state and national theme
gaps. Do not invent eligibility information to fill missing values.

## Exporting Data

Open the administrative dashboard or scholarship management
page and download the CSV export. Apply filters when a
subset of the dataset is required.

The export uses the recommended scholarship data fields.
Review the exported dataset before sharing it externally.

## Usage Statistics

The administrative dashboard reports:

- Users by role.
- Most-saved scholarships.
- Most-searched states.
- Most-searched fields of study.

## Super-admin Responsibilities

Super-admin accounts additionally manage:

- User account creation and role assignment.
- Account activation and deactivation.
- Temporary password resets.
- Reference data.
- Administrative audit records.

Preserve at least one active Super-admin account.
Review audit records for important system activity.

## Operational Security

Use strong unique passwords, HTTPS, restricted database
permissions, regular backups, and private configuration files.
Do not publish development credentials or personal user data.


# Pathways to Scholarships

ICS 325 Final Project — Fall 2026

## Project Overview

Pathways to Scholarships is a web application designed
to help middle and high school students and their families
find scholarships based on state, grade level, field of
study, and other eligibility requirements.

## Technologies

- HTML5
- CSS3
- JavaScript
- jQuery
- Bootstrap 5
- PHP 8.x
- MySQL 8.x
- PDO prepared statements
- Apache
- Python 3 for automated testing

## Current Development Status

Iteration 10 — Final Integration, Testing, Documentation,
and Production Release Preparation.

Target release: v1.0.

Local integration and core role-based testing have been
performed. External user acceptance testing and production
deployment verification remain release requirements.

## Implemented Features

### Public Features

- Scholarship search and filtering
- Scholarship details
- Scholarship facts
- About page
- Frequently asked questions
- Contact page
- Student and Parent registration
- Account login and logout

### Registered User Features

- Personal account profile
- Profile updates
- Secure password changes
- Role-based navigation
- Mandatory temporary password replacement

### Administrator Features

- Administrative dashboard
- Scholarship management
- Provider management and merging
- CSV data imports
- Import validation
- Import history and rollback
- Scholarship verification and archiving
- Bulk scholarship operations
- CSV export
- Data quality dashboard
- Coverage reporting

### Super-admin Features

- User management dashboard
- User account creation
- User role changes
- Account activation and deactivation
- Administrative password resets
- Last active Super-admin protection
- Reference data management
- Reference data dependency protection
- Administrative audit log viewer
- Audit log filtering

## Security Features

- Password hashing and verification
- PHP session authentication
- Session ID regeneration
- 30-minute session inactivity timeout
- Role-based access control
- Server-side input validation
- CSRF protection
- PDO prepared statements
- HTML output escaping
- Password-based session invalidation
- Internal directory access restrictions
- Private database configuration excluded from Git

## User Roles

| Role | Permissions |
|---|---|
| Visitor | Public website access |
| Student | Public features and personal account management |
| Parent | Public features and personal account management |
| Administrator | Scholarship, provider, and import management |
| Super-admin | Administrator permissions and system management |

## Project Structure

- admin/ - Administrative pages and actions
- assets/ - CSS, JavaScript, and website assets
- docs/ - Project documentation and testing reports
- imports/ - Local imported data
- includes/ - Shared PHP functions and configuration
- pages/ - Public and registered user pages
- scripts/ - Command-line setup utilities
- sql/ - Database schema and seed files
- tests/ - Automated testing scripts

## Local Installation

### 1. Requirements

Install Apache, PHP 8.x, and MySQL 8.x.

MAMP can be used to provide the required local
development environment.

PHP must have PDO MySQL and mbstring support enabled.

### 2. Configure the Web Server

Set the Apache document root to the project directory.

For MAMP, the default local website address is:

http://localhost:8888/

Apache must support .htaccess access-control directives.

After cloning the repository, protect the local Git
directory by running:

    printf "Require all denied\n" > .git/.htaccess

This file is local to each Git repository and is not
included in commits.

### 3. Configure the Database

Create a local MySQL database named:

    pathways_scholarships_rebuild

For a new, empty database, execute the following SQL
files in order:

1. sql/schema_v1.sql
2. sql/seed_reference.sql
3. sql/seed_sample.sql

The development user seed is no longer required for
new Iteration 7 installations.

Existing installations should retain their database
and should not rerun the initial schema.

### 4. Configure the Database Connection

Copy the example configuration file:

    cp includes/config.example.php includes/config.php

Update includes/config.php with your local MySQL
host, port, database name, username, and password.

The private configuration file must not be committed
to GitHub.

### 5. Create Administrative Accounts

From the project root, run:

    php scripts/seed_admins.php

The script creates the following accounts:

- superadmin@example.test
- admin@example.test

Enter unique, strong passwords when prompted.

The script also deactivates the previous placeholder
development administrator if present and passwordless.

Run the seed script only when these administrative
accounts do not already exist.

### 6. Launch the Website

Start Apache and MySQL.

Open the website using the configured local server
address.

For MAMP:

http://localhost:8888/

## Iteration 7 Testing

The automated access-control testing script is:

    python3 tests/access_control_test.py

The script uses the local test database, existing test
accounts, and specific record IDs.

Register the required Student and Parent test accounts
and adjust the test record IDs if necessary before
running against a different database.

Passwords are entered interactively and are not stored
in the testing script.

### Recorded Automated Test Results

- Total tests: 340
- Passed: 340
- Failed: 0
- Pass rate: 100%

All five user roles were tested.

The automated tests cover HTTP access restrictions,
direct URL access, navigation visibility, request
methods, and selected CSRF rejection.

These results do not represent a comprehensive
production security assessment.

### Testing Documentation

- docs/access_control_matrix.csv
- docs/access_control_report.md

## Team Workflow

Development work is completed on feature branches
and merged into main through reviewed pull requests.

Local database credentials, account passwords, and
private installation notes must not be committed
to the repository.

## Iteration 7 - Import Corrections

### Duplicate Detection

Following the professor's clarification, duplicate scholarships
are identified using a combination of:

- Normalized official scholarship URL
- Scholarship name (case-insensitive)

Different scholarships may share the same official URL.

This rule applies to CSV imports, existing active scholarships,
manual scholarship management, and database uniqueness enforcement.

### Date Validation

The import validator now converts two-digit years into
four-digit years. For example, 1/15/27 becomes 2027-01-15.

Invalid calendar dates and years outside 1900-2100
are rejected by the date parser.

### Existing Database Installations

If your database was created before this correction:

1. Back up your existing database.
2. Open MySQL Workbench and connect to your database.
3. Select your existing scholarship database.
4. Open sql/migration_iteration7_duplicate_key.sql.
5. Execute the entire migration script once.
6. Re-upload any pending CSV import batches.

The migration preserves existing scholarship records.
Previously staged or validated batches are marked as failed
because they were evaluated using the old duplicate rule.

Do not run the migration more than once.

The migration does not repair dates from previous imports.
Review previously imported dates if necessary.

### Fresh Installations

New installations should use the updated sql/schema_v1.sql.
Do not run the duplicate key migration on a fresh database
created using the updated schema.

### Class Dataset Validation Results

The combined class dataset contained 273 submitted rows.

| Status | Previous Rule | Updated Rule |
|---|---:|---:|
| Ready | 45 | 70 |
| Warning | 161 | 174 |
| Duplicate | 56 | 18 |
| Error | 11 | 11 |
| Eligible for import | 206 | 244 |

All 244 eligible records were successfully imported
into the local development database.

During post-import verification, 33 incorrectly converted
dates were identified and repaired using the original
submitted values.

The final local database contained 302 active scholarships
and 3 archived scholarships.

Local database contents are not automatically transferred
through GitHub. Each team member must import the dataset
into their own database.


## Iteration 10 — Final Integration

### Additional Implemented Features

- Personalized scholarship matching.
- Student academic profiles.
- Multiple child profiles for Parent accounts.
- Profile-specific saved scholarships.
- Scholarship application status tracking.
- Upcoming deadlines at 30, 60, and 90 days.
- Administrative usage statistics.
- Login and CSV export audit logging.
- Improved scholarship data normalization.
- Duplicate URL warning detection.
- Expanded data quality reporting.
- Updated responsive visual design.

### Local Dataset Snapshot — December 7, 2026

| Metric | Count |
|---|---:|
| Total scholarship records | 306 |
| Active scholarship records | 301 |
| Archived scholarship records | 5 |
| National scholarships | 123 |
| State/local scholarships | 178 |
| Active records with grade associations | 278 |
| Active records missing grade associations | 23 |
| States with state/local coverage | 17 |
| Scholarship categories | 28 |
| Fields of study | 50 |
| Database tables | 21 |

These figures represent a development database snapshot,
not a guarantee of final production dataset completeness.

### Latest Master Import

Final_Master_Scholarships.csv, batch 18:

- Submitted rows: 297
- Ready: 0
- Warning: 92
- Duplicate: 205
- Error: 0
- Batch status: Committed

Earlier dataset statistics in this README are retained
as historical iteration results.

### XAMPP Local Development

The application was also tested using XAMPP on macOS.

Start the local database service, configure
includes/config.php, and run from the project root:

```sh
/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8080
```

Open http://127.0.0.1:8080/.

The PHP development server is for local testing only.
Use an appropriately configured production web server
with HTTPS and internal directory access restrictions.

### Final Documentation

- [End-to-end testing](docs/iteration_10_test_report.md)
- [User guide](docs/user_guide.md)
- [Administrator guide](docs/admin_guide.md)
- [Known limitations](docs/known_limitations.md)
- [Database ERD](docs/scholarships-erd.md)
- [Performance and usage statistics](docs/iteration_9_performance_usage.md)
- [User acceptance testing](docs/iteration_10_uat_report.md)

### Release Requirements

- Complete external user acceptance testing.
- Verify final dataset completeness and export.
- Verify fresh database installation.
- Verify production deployment and HTTPS.
- Complete final presentation and demonstration.
- Approve the final release and create the v1.0 Git tag.

Do not publish private configuration files, account
passwords, personal profile data, or unrestricted
development database backups.


## Final Dataset Installation — Iteration 10

The cleaned scholarship dataset is included in sql/seed_final_dataset.sql for team testing.

It contains 301 active scholarships and the associated reference data. Existing user accounts, saved scholarships, import history, audit history, and archived scholarships are excluded.

Team members should install this dataset into a new local database to preserve their existing work. This testing dataset is not a final production release.

For a new installation using the cleaned scholarship dataset:

1. Create an empty MySQL or MariaDB database.
2. Import sql/schema_v1.sql.
3. Import sql/seed_final_dataset.sql.
4. Configure includes/config.php with the database connection.
5. Follow the existing secure administrator setup instructions.
6. Start the application and verify public and authenticated access.

The final dataset seed already contains reference data.

Do not additionally import seed_reference.sql,
seed_development.sql, or seed_sample.sql when using
the final dataset installation procedure.

Do not import the final dataset into an existing populated
database without a backup and an appropriate migration plan.

### Verified Fresh Installation

- Database tables: 21
- Active scholarships: 301
- National scholarships: 123
- State/local scholarships: 178
- Private account and activity records: 0
- Duplicate groups: 0
- Installation errors: 0

Verified locally using MariaDB 10.4.28.

See docs/iteration_10_installation_report.md for results.

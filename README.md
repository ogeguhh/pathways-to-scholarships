# Pathways to Scholarships

ICS 325 Final Project — Fall 2026
Metropolitan State University

## Team Members

- Bryan Ogega
- Amen Wodles
- Mohamed Muse

## Project Overview

Pathways to Scholarships helps middle and high school
students and their families discover scholarship
opportunities based on academic interests, grade level,
location, and eligibility requirements.

## Release

Iteration 10 — Final Release Preparation
Target version: v1.0

Hosted application:
https://pathwaystoscholarships.infinityfreeapp.com/

## Technologies

- HTML5, CSS3, JavaScript and jQuery
- Bootstrap 5
- PHP 8.x
- MySQL
- PDO prepared statements
- Apache
- Python, Playwright and axe for automated testing
- GitHub Actions for deployment

## User Roles and Features

### Visitor
- Scholarship search and filtering
- Scholarship details
- Scholarship facts, FAQ and contact pages
- Student and Parent registration

### Student
- Personalized academic profile
- Scholarship matching
- Saved scholarships
- Application status tracking
- Upcoming deadlines

### Parent
- Multiple child profiles
- Profile-specific scholarship recommendations
- Separate saved scholarships for each child
- Application progress tracking

### Administrator
- Scholarship and provider management
- Scholarship imports and validation
- Import history and rollback
- Data quality and coverage reports
- CSV dataset export
- Usage statistics

### Super-admin
- User management and role assignment
- Account activation and deactivation
- Administrative password resets
- Reference data management
- Audit log monitoring
- Last active Super-admin protection

## Security

- Password hashing
- Session authentication
- Role-based access control
- CSRF protection
- Server-side validation
- Prepared SQL statements
- HTML output escaping
- Private database configuration

## Final Local Dataset

| Category | Count |
|---|---:|
| Active scholarships | 300 |
| National scholarships | 123 |
| State/local scholarships | 177 |
| Providers | 220 |
| Archived scholarships | 0 |
| Database tables | 21 |

## Testing Results

| Test Suite | Passed | Total |
|---|---:|---:|
| Access control | 340 | 340 |
| Security integration | 23 | 23 |
| Browser accessibility and responsiveness | 213 | 213 |
| Manual workflow checks | 18 | 18 |
| Total | 594 | 594 |

Browser checks covered 375px, 768px and 1280px.

Results represent local testing and do not establish
complete production security or accessibility compliance.

## Local Installation

1. Install MAMP or Apache, PHP and MySQL.
2. Clone the repository.
3. Set the web server document root to the project folder.
4. Create a new, empty MySQL database.
5. Import sql/schema_v1.sql.
6. Import the reviewed release dataset when available.
   For a sample installation, use seed_reference.sql
   followed by seed_sample.sql instead.
7. Copy includes/config.example.php to includes/config.php.
8. Configure the local database connection.
9. Run php scripts/seed_admins.php to create administrative accounts.
10. Start Apache and MySQL.
11. Open http://localhost:8888/ when using default MAMP settings.

Never commit database credentials or account passwords.

## Documentation

- [User Guide](docs/user_guide.md)
- [Administrator Guide](docs/admin_guide.md)
- [Database ERD](docs/scholarships-erd.md)
- [Installation Report](docs/iteration_10_installation_report.md)
- [Final Verification Report](docs/iteration_10_final_verification.md)
- [UAT Report](docs/iteration_10_uat_report.md)
- [Known Limitations](docs/known_limitations.md)

## Deployment

GitHub Actions deploys application files to InfinityFree
when changes are merged into main.

Database contents and private configuration are managed
separately to protect existing accounts and application data.

## Team Workflow

Development is completed on feature branches and merged
through reviewed pull requests.

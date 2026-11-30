# Iteration 8 - Student and Parent Personalization

## Project
Pathways to Scholarships

## Requirements Implemented

| Requirement | Implementation |
|---|---|
| FR-USER-01 | Student profile with state, grade and multiple interests |
| FR-USER-02 | Parent management of multiple child profiles |
| FR-USER-03 | Personalized scholarship matching |
| FR-USER-04 | Profile-specific AJAX save and unsave |
| FR-USER-05 | Application status tracking |
| FR-USER-06 | Upcoming deadlines with 30, 60 and 90-day filters |

The Parent Dashboard consolidates all children's saved scholarships,
application statuses and upcoming deadlines.

## Security Controls

- Server-side role authorization
- Profile ownership validation
- Prepared SQL statements
- Escaped HTML output
- CSRF protection
- POST-only modification endpoints
- Transactional database updates
- Foreign-key integrity

## Automated Security Results

| Category | Passed | Total |
|---|---:|---:|
| Role-based access | 35 | 35 |
| Cross-account URL access | 12 | 12 |
| Unauthorized POST requests | 10 | 10 |
| AJAX role restrictions | 6 | 6 |
| CSRF and input validation | 11 | 11 |
| Deadline filters | 8 | 8 |
| Parent dashboard content | 5 | 5 |
| Database integrity | 4 | 4 |
| Total | 91 | 91 |

The initial run returned 90/91 because the test expected HTTP 200
for a Student who already had a profile. A targeted follow-up
verified the intentional HTTP 302 redirect to the owned profile
and successful loading of its edit page.

Detailed results: iteration_8_security_results.csv

## Additional Verification

- My Matches service: 5/5 tests passed.
- Student and Parent profile creation verified.
- Multiple interests persisted correctly.
- AJAX bookmarking browser checks completed.
- Application status changes persisted.
- Deadline calculations verified against existing records.
- PHP syntax validation passed.
- Homepage and login returned HTTP 200.
- Protected database snapshots remained unchanged.

## Database

No schema migration was required.

Existing tables reused:
- student_profiles
- profile_interests
- saved_scholarships

Original scholarship dataset preserved:
- 302 active scholarships
- 3 archived scholarships

## Implementation Decisions

- Students maintain one personal profile.
- Matching requires at least one overlapping interest.
- Expired and archived scholarships are excluded from matches.
- Application statuses can be changed to correct mistakes.
- Due soon means seven calendar days or fewer.
- Parent Dashboard defaults to a 30-day deadline overview.

## Remaining Verification Limitations

- Controlled positive Student matching and multi-result sorting.
- Exact deadline boundary tests.
- Full browser verification of dashboard layout and highlighting.
- Comprehensive rerun of previous iteration regression tests.
- Concurrent requests and session-expiration testing.

These cases are not represented as completed tests.

## Deployment

No additional dependencies or database migrations are required.
The existing PHP, MySQL, Bootstrap and jQuery stack is retained.

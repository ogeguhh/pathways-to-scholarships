# Iteration 9 - Team Handoff

## Project

Pathways to Scholarships

## Contributor

Bryan Ogega

## Completed Contribution

### Bullet 1 - Security (NFR-02)

- Reviewed database query construction and output escaping.
- Hardened sessions and HTTP security headers.
- Restricted external links to HTTP and HTTPS.
- Hardened CSV upload validation.
- Added CSV formula injection protection.
- Improved malformed request parameter handling.
- Verified sensitive internal files are inaccessible.
- Passed 340/340 access-control regression checks.
- Passed 23/23 final security integration checks.

### Bullet 2 - Accessibility (NFR-03)

- Restored the shared stylesheet.
- Corrected navigation and button contrast.
- Corrected warning badge contrast.
- Added accessible account field labels.
- Added keyboard focus styling.
- Improved keyboard access to scrollable tables.
- Passed 213/213 automated browser checks.
- Zero detected axe accessibility violations.

### Bullet 3 - Responsive Design (NFR-01)

Tested 71 role/page combinations at each viewport:

- 375px: 71/71 passed.
- 768px: 71/71 passed.
- 1280px: 71/71 passed.

No horizontal page overflow was detected.

## Remaining Team Responsibilities

### Bullet 4 - Performance and Usability

- Measure scholarship search response times.
- Verify the required search performance target.
- Review database indexes and query execution plans.
- Optimize queries where necessary.
- Review usability and destructive-action confirmations.
- Document performance results.

### Bullet 5 - Administrative Usage Statistics

Implement FR-DASH-03 in the administrative dashboard:

- Registered users by role.
- Most frequently saved scholarships.
- Most searched states.
- Most searched fields of study.

Existing database sources:
- users
- roles
- saved_scholarships
- scholarships
- search_log
- states
- fields_of_study

The scholarship search already records anonymous
state, grade and field filter IDs in search_log.

Review the existing logging behavior before changing it.

### Bullet 6 - Staging Deployment

- Deploy the application to the staging environment.
- Configure PHP and MySQL.
- Import the required database schema and dataset.
- Configure private database credentials.
- Verify HTTPS and Secure session cookies.
- Verify internal files cannot be accessed publicly.
- Test deployed public and authenticated features.
- Document the staging URL and installation steps.

## Development Notes

- No database schema changes were introduced.
- No new production dependencies were introduced.
- Playwright and axe-core are development-only test tools.
- Existing local configuration remains unchanged.
- Raw browser JSON reports are retained locally because
  they may contain sensitive rendered HTML.

## Testing Evidence

See the following reports in docs/:

- iteration_9_security_checklist.md
- iteration_9_access_control_report.md
- iteration_9_access_control_matrix.csv
- iteration_9_security_integration.csv
- iteration_9_accessibility_responsive_report.md
- iteration_9_browser_audit_before.csv
- iteration_9_browser_audit.csv

## Known Limitations

Automated browser testing does not establish complete
WCAG compliance. Full manual keyboard navigation,
screen-reader testing and physical device testing
remain unverified.

Production security must be verified during staging.

## Git Workflow

Contribution branch: iteration-9-ogega

Review and merge this contribution before continuing
the remaining FP9 requirements.

Do not create the iter-09 completion tag until the
entire team has completed Iteration 9.

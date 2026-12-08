# Iteration 9 — performance and usage statistics

## Implementation
The existing administrator dashboard now includes four aggregate reports. No schema migration or changes to the existing search logger are required. Top lists are limited to ten, with deterministic ordering. Counts reflect existing data, not fabricated activity.

## Performance evidence (pending database execution)
Run from the repository root against a local copy of the full dataset (never generate test records on production):

```sh
php scripts/iteration9_performance.php > docs/iteration_9_performance_before.json
```

On Windows use `C:\xampp\php\php.exe` instead of `php` if needed. Configure `includes/config.php` locally; do not commit it. The script uses read-only queries, one warm-up and 20 measured executions per case. It records dataset sizes, existing indexes, median/p95 and EXPLAIN plans. Search cases are representative SQL, not end-to-end browser timings. Review the real dataset size and add synthetic records to a disposable database only if necessary.

Review slow queries against the actual NFR performance threshold. Consider the optional candidate index below only if the plans and timings justify it. Check existing indexes first; do not add an equivalent index. Apply to the test database only:

```sql
CREATE INDEX idx_fp9_status_deadline ON scholarships (status, application_deadline);
```

Repeat the benchmark into `docs/iteration_9_performance_after.json` on the same dataset. Keep the index only if results justify it; otherwise remove it with `DROP INDEX idx_fp9_status_deadline ON scholarships;`. No automatic schema changes are included. Record the measured results and decision before approving a production migration. Do not commit credentials or private data.

## Acceptance checks (pending live environment)
- Administrator and Super-admin can see all four reports; other roles and logged-out users cannot.
- Compare each aggregate with known database counts; verify empty tables and zero-count roles.
- Save and unsave a scholarship; verify the count changes. Submit different state and field filters; verify the corresponding counts. Repeated identical searches may be suppressed by existing session logic.
- Re-run existing access-control, security and browser audit scripts on the updated app at 375, 768 and 1280 pixels; manually check keyboard navigation and contrast.
- After merge, inspect the existing InfinityFree deployment workflow result. Confirm live URL, HTTPS, secure session cookies, admin authorization, and database connectivity. Record URL and results here. No deployment or live tests have been performed by this patch.

## Final integration verification — December 7, 2026

### Corrections
- Resolved MySQL collation conflicts in state and field usage queries.
- Corrected insufficient color contrast on the Export Dataset button.
- Added keyboard focus and accessible labels to usage statistics tables.
- No database schema changes were required.

### Performance results
The benchmark was successfully executed against the local dataset.

- Scholarships: 305
- Users: 8
- Saved scholarships: 4
- Search log records: 14
- Benchmark cases completed: 12/12
- Highest median query time: 0.243 ms
- Highest P95 query time: 0.914 ms

No additional indexes were added because the measured SQL
execution times did not justify them on the current dataset.

### Functional verification
- All four administrative usage reports displayed successfully.
- Saving a scholarship increased the bookmark count from 4 to 5.
- Searching Minnesota increased its recorded count from 5 to 6.
- Administrator and Super-admin dashboard access verified.
- Unauthorized dashboard access correctly restricted.

### Regression testing

| Test suite | Passed | Failed |
|---|---:|---:|
| Access control | 340 | 0 |
| Security integration | 23 | 0 |
| Accessibility and responsiveness | 213 | 0 |
| SQL benchmark cases | 12 | 0 |

Responsive and accessibility checks passed at 375px,
768px, and 1280px.

### Remaining verification
- End-to-end webpage response times.
- Manual accessibility checks where automated results are incomplete.
- Unsave and dynamic field-count update tests.
- Hosted staging verification following deployment.

SQL benchmark timings represent database execution times,
not complete webpage loading times.

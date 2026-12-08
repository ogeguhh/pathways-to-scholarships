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


## Iteration 10 — Local Benchmark Results

Benchmark executed on December 7, 2026.

Evidence: iteration_9_performance_before.json.

The local database contained 306 scholarship records.

| Representative query | Median (ms) | P95 (ms) |
|---|---:|---:|
| Unfiltered search count | 1.26 | 2.82 |
| Unfiltered search page | 3.15 | 5.66 |
| State-filtered count | 0.76 | 2.37 |
| State-filtered page | 1.56 | 2.90 |
| Field-filtered count | 1.34 | 3.81 |
| Field-filtered page | 4.69 | 6.76 |
| Grade-filtered count | 2.73 | 8.64 |
| Grade-filtered page | 6.20 | 11.88 |

The measured representative search queries were fast on
the current local dataset. No additional index was added
because the observed timings did not justify a migration.

The benchmark measures SQL execution, not browser rendering,
network latency, or concurrent production requests.

The administrative usage section was consolidated into a
single shared component. All four reports were displayed
during local administrative testing.

Production performance and full release regression remain
pending verification.

# Iteration 9 - Security Checklist (NFR-02)

## Implemented Security Controls

- Native PDO prepared statements.
- Server-side authentication and role authorization.
- Profile ownership validation.
- CSRF protection for modification requests.
- Password hashing and session regeneration.
- HttpOnly and SameSite session cookies.
- HTTP security headers and cache protection.
- HTTP/HTTPS external URL validation.
- Restricted access to internal files.
- Upload size, extension and content validation.
- CSV spreadsheet formula neutralization.

## Verification Results

| Test | Passed | Total |
|---|---:|---:|
| Access-control regression | 340 | 340 |
| CSV formula protection | 12 | 12 |
| External URL validation | 9 | 9 |
| Internal file protection | 7 | 7 |
| Modified PHP syntax checks | 8 | 8 |
| Total | 376 | 376 |

Additional verified controls:
- Malformed keyword parameter handling.
- HttpOnly and SameSite cookie attributes.
- Clickjacking protection.
- MIME-sniffing protection.
- Referrer policy.
- Cache protection.

## Previous Iteration Evidence

Iteration 8 recorded 91 successful security assertions,
including cross-account URL and AJAX manipulation tests.

## Remaining Verification

- Full upload and export integration testing.
- Comprehensive SQL injection and XSS source review.
- Repeat FP8 ownership tests after FP9 changes.
- HTTPS and Secure cookie verification on staging.
- Content Security Policy compatibility review.
- Concurrent request and session-expiration testing.

Local automated results do not establish complete production security.

## Final Security Review

The remaining dynamic SQL construction was reviewed.
Submitted values use bound parameters, while dynamic
table names, column names and sorting choices use allowlists.

Additional corrections:
- Malformed scholarship search parameter handling.
- Malformed user management filter handling.
- Reference table parameter validation.
- Nested multipart upload structure validation.
- Corrected outdated authorization comments.

## Final Integration Results

23 of 23 automated integration tests passed.

Verified:
- Malformed search and administrative filters.
- Reflected HTML escaping.
- Unauthorized administrative export rejection.
- Invalid file extension rejection.
- Binary CSV rejection.
- Invalid UTF-8 rejection.
- Invalid CSV headings and template rejection.
- Invalid CSRF token rejection.
- Valid header-only CSV staging.
- CSV attachment response.
- Exact 29-column export template.
- Export of 302 active scholarship records.
- No unneutralized formula prefixes in exported records.
- Unauthorized reference table rejection.

Evidence:
- tests/iteration_9_security_integration.py
- docs/iteration_9_security_integration.csv

The integration tests address the upload and export
verification items identified earlier in this report.

## Remaining Security Limitations

- Production HTTPS and Secure cookie verification.
- Comprehensive stored XSS and JavaScript sink testing.
- Concurrent request and session-expiration testing.
- Full nonempty CSV and XLSX upload regression testing.
- Content Security Policy compatibility review.
- Repeat of the separate Iteration 8 ownership suite.

The reviewed dynamic SQL paths showed no identified
SQL injection vulnerability. This is not a complete
penetration test or production security certification.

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

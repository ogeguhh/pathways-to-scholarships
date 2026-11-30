# Iteration 9 - Accessibility and Responsive Design

## Requirements

- NFR-01: Responsive design
- NFR-03: Accessibility

## Testing Method

Automated browser testing using Playwright 1.60.0,
Chromium, and axe-core 4.10.3.

71 role/page combinations were tested at each of
the three required viewport widths.

## Before and After Results

| Metric | Before | After |
|---|---:|---:|
| Total browser checks | 213 | 213 |
| Passed | 0 | 213 |
| Requires review | 213 | 0 |
| Execution errors | 0 | 0 |
| Horizontal overflow failures | 0 | 0 |

## Responsive Testing

| Viewport | Passed | Total |
|---|---:|---:|
| Mobile 375px | 71 | 71 |
| Tablet 768px | 71 | 71 |
| Desktop 1280px | 71 | 71 |

## Account Role Coverage

| Role | Passed | Total |
|---|---:|---:|
| Visitor | 27 | 27 |
| Student | 30 | 30 |
| Parent | 36 | 36 |
| Administrator | 48 | 48 |
| Super-admin | 72 | 72 |

## Corrections Implemented

- Restored missing shared CSS stylesheet.
- Improved navigation text contrast.
- Corrected warning badge text contrast.
- Improved outlined information button contrast.
- Added visible keyboard focus styling.
- Added accessible labels to account role and status.
- Made coverage and import validation tables focusable.
- Preserved responsive Bootstrap layouts.

## Final Automated Results

- Zero detected axe accessibility violations.
- Zero horizontal page overflow.
- Zero JavaScript errors.
- Zero failed resource requests.
- Basic keyboard focus checks passed.
- All 213 browser checks passed.

## Reproduction

Testing tools are development-only dependencies.

python3 -m venv /tmp/pathways-fp9-testing

/tmp/pathways-fp9-testing/bin/python -m pip install playwright==1.60.0

/tmp/pathways-fp9-testing/bin/python -m playwright install chromium

curl -fL https://cdn.jsdelivr.net/npm/axe-core@4.10.3/axe.min.js -o /tmp/pathways-axe.min.js

/tmp/pathways-fp9-testing/bin/python tests/iteration_9_browser_audit.py

Requires a running local application and existing test accounts.
Passwords are entered interactively.

## Limitations

Automated accessibility testing does not establish complete
WCAG compliance. Full keyboard navigation, screen-reader
testing, inconclusive contrast checks, interactive states,
and physical device testing remain outside this audit.

Representative pages and form states were tested.
No production dependencies or database schema changes
were introduced.

## Evidence

- iteration_9_browser_audit_before.csv
- iteration_9_browser_audit.csv
- iteration_9_browser_findings_before.json
- iteration_9_browser_findings.json
- tests/iteration_9_browser_audit.py

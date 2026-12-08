# Pathways to Scholarships — Known Limitations

## Dataset Snapshot

As of December 7, 2026:

- 306 total scholarship records.
- 301 active and 5 archived records.
- 33 expired deadline flags.
- 141 missing key-field flags.
- 23 active records missing grade associations.
- 1 school-level and grade inconsistency.
- 6 possible duplicate flags.
- 204 total issue flags affecting 185 unique records.
- 17 of 50 states have state/local scholarship coverage.
- 123 national scholarships lack assigned national themes.

Issue categories may overlap. These counts do not represent
204 distinct defective scholarships.

## Data Completeness

Some original submissions lack deadlines, award amounts,
verification dates, grade levels, or contributing student
attribution. Missing information is retained as unknown
rather than fabricated.

Complete coverage of all Data Science class submissions
has not been independently established.

## Geographic Eligibility

Scholarships open to residents of multiple states may be
classified as National under the project classification rule.

National classification does not necessarily mean eligibility
in every state. Personalized matches may include opportunities
with additional residency restrictions.

## Duplicate Detection

Identical normalized URLs and scholarship names are used
for duplicate identification. Different names sharing a URL
require review because one provider may offer several awards.

Potential duplicates with different URLs require manual review.

## Matching

Matching uses recorded state, grade, and academic interests.
It does not establish full eligibility for every scholarship.

Missing grade associations can prevent otherwise relevant
scholarships from appearing in grade-based matches.

## Administrative Table

The scholarship management table uses custom JavaScript
sorting, filtering, and pagination rather than the DataTables
library. Instructor acceptance of this implementation
should be confirmed if the library itself is mandatory.

## Performance

Local SQL benchmarks were conducted against 306 scholarship
records. Results do not establish production response times
or scalability under concurrent traffic.

## Accessibility and Security

Previous automated checks passed, but automated results
do not establish complete WCAG compliance or production
security certification.

Final release regression, physical device testing, HTTPS,
secure cookie verification, and external user acceptance
testing remain necessary.

## Production Release

Development sample records, test accounts, and test import
batches must be reviewed before production deployment.
Private database configuration and personal account data
must not be included in public repository files.

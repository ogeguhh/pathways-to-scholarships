<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Data Quality Dashboard
 *
 * Reports scholarship data quality issues without
 * modifying scholarship records.
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/config.php';

// Administrative authorization.
require_role('Administrator');

ensure_session();

$pdo = getDBConnection();

// Each quality check is read-only.

$qualityChecks = [

    'Expired Deadlines' => [
        'description' =>
            'Scholarships with application deadlines in the past.',
        'icon' => 'bi-calendar-x',
        'anchor' => 'expired-deadlines',
        'sql' => "
            SELECT
                scholarship_id,
                scholarship_name,
                application_deadline AS issue_value
            FROM scholarships
            WHERE status = 'active'
              AND application_deadline < CURRENT_DATE()
            ORDER BY application_deadline ASC
        "
    ],

    'Stale Verification Dates' => [
        'description' =>
            'Scholarships verified more than six months ago. Missing dates are reported under Missing Key Fields.',
        'icon' => 'bi-clock-history',
        'anchor' => 'stale-verification',
        'sql' => "
            SELECT
                scholarship_id,
                scholarship_name,
                verification_date AS issue_value
            FROM scholarships
            WHERE status = 'active'
              AND verification_date IS NOT NULL
              AND verification_date < DATE_SUB(
                  CURRENT_DATE(), INTERVAL 6 MONTH
              )
            ORDER BY verification_date ASC
        "
    ],

    'Missing Key Fields' => [
        'description' =>
            'Scholarships with missing important information, including names, official URLs, deadlines or verification dates.',
        'icon' => 'bi-file-earmark-excel',
        'anchor' => 'missing-fields',
        'sql' => "
            SELECT
                scholarship_id,
                scholarship_name,

                CONCAT_WS(', ',

                    IF(
                        scholarship_name IS NULL
                        OR TRIM(scholarship_name) = '',
                        'Name',
                        NULL
                    ),

                    IF(
                        official_url IS NULL
                        OR TRIM(official_url) = '',
                        'Official URL',
                        NULL
                    ),

                    IF(
                        application_deadline IS NULL
                        AND rolling_deadline = 0,
                        'Deadline',
                        NULL
                    ),

                    IF(
                        verification_date IS NULL,
                        'Verification Date',
                        NULL
                    )

                ) AS issue_value

            FROM scholarships

            WHERE status = 'active'

              AND (
                  scholarship_name IS NULL

                  OR TRIM(scholarship_name) = ''

                  OR official_url IS NULL

                  OR TRIM(official_url) = ''

                  OR (
                      application_deadline IS NULL
                      AND rolling_deadline = 0
                  )

                  OR verification_date IS NULL
              )

            ORDER BY scholarship_name
        "
    ],

    'Missing Grade Levels' => [
        'description' =>
            'Active scholarships without grade associations. Review original eligibility requirements before assigning grades.',
        'icon' => 'bi-mortarboard',
        'anchor' => 'missing-grade-levels',
        'sql' => "
            SELECT
                s.scholarship_id,
                s.scholarship_name,

                CONCAT(
                    'No grade levels assigned. School level: ',
                    COALESCE(
                        NULLIF(TRIM(s.school_level), ''),
                        'Not specified'
                    )
                ) AS issue_value

            FROM scholarships s

            WHERE s.status = 'active'

              AND NOT EXISTS (
                  SELECT 1
                  FROM scholarship_grades sg
                  WHERE sg.scholarship_id = s.scholarship_id
              )

            ORDER BY s.scholarship_name
        "
    ],

    'Missing Scholarship Categories' => [
        'description' =>
            'Active scholarships without an assigned scholarship category.',
        'icon' => 'bi-tags',
        'anchor' => 'missing-categories',
        'sql' => "
            SELECT
                s.scholarship_id,
                s.scholarship_name,
                'No scholarship categories assigned'
                    AS issue_value

            FROM scholarships s

            WHERE s.status = 'active'

              AND NOT EXISTS (
                  SELECT 1
                  FROM scholarship_categories sc
                  WHERE sc.scholarship_id = s.scholarship_id
              )

            ORDER BY s.scholarship_name
        "
    ],

    'Missing Fields of Study' => [
        'description' =>
            'Active scholarships without an assigned field of study or area of interest.',
        'icon' => 'bi-book',
        'anchor' => 'missing-fields-of-study',
        'sql' => "
            SELECT
                s.scholarship_id,
                s.scholarship_name,
                'No fields of study assigned'
                    AS issue_value

            FROM scholarships s

            WHERE s.status = 'active'

              AND NOT EXISTS (
                  SELECT 1
                  FROM scholarship_fields sf
                  WHERE sf.scholarship_id = s.scholarship_id
              )

            ORDER BY s.scholarship_name
        "
    ],

    'School-Level and Grade Inconsistencies' => [
        'description' =>
            'Scholarships with assigned grades that conflict with their recorded school level. Middle school is treated as grades 6–8 and high school as grades 9–12.',
        'icon' => 'bi-exclamation-diamond',
        'anchor' => 'grade-inconsistencies',
        'sql' => "
            SELECT
                s.scholarship_id,
                s.scholarship_name,

                CONCAT(
                    'School level: ',
                    s.school_level,
                    ' | Conflicting grades: ',

                    GROUP_CONCAT(
                        DISTINCT g.grade_number
                        ORDER BY g.grade_number
                        SEPARATOR ', '
                    )

                ) AS issue_value

            FROM scholarships s

            JOIN scholarship_grades sg
                ON sg.scholarship_id = s.scholarship_id

            JOIN grade_levels g
                ON g.grade_id = sg.grade_id

            WHERE s.status = 'active'

              AND (
                  (
                      s.school_level = 'Middle School'
                      AND g.grade_number NOT BETWEEN 6 AND 8
                  )

                  OR

                  (
                      s.school_level = 'High School'
                      AND g.grade_number NOT BETWEEN 9 AND 12
                  )
              )

            GROUP BY
                s.scholarship_id,
                s.scholarship_name,
                s.school_level

            ORDER BY s.scholarship_name
        "
    ],

    'Possible Duplicates' => [
        'description' =>
            'Scholarships from the same provider with similar names and different normalized URLs. These are candidates for manual review.',
        'icon' => 'bi-files',
        'anchor' => 'possible-duplicates',
        'sql' => "
            SELECT
                s.scholarship_id,
                s.scholarship_name,
                s.official_url,

                other.scholarship_id AS other_id,
                other.scholarship_name AS other_name,
                other.official_url AS other_url

            FROM scholarships s

            JOIN scholarships other
                ON other.provider_id = s.provider_id
               AND other.scholarship_id > s.scholarship_id

            WHERE s.status = 'active'
              AND other.status = 'active'

              AND s.normalized_url IS NOT NULL
              AND other.normalized_url IS NOT NULL

              AND BINARY s.normalized_url <>
                  BINARY other.normalized_url

            ORDER BY s.scholarship_name
        "
    ]
];

// Normalize scholarship names for duplicate comparisons.

function normalizeDuplicateName(string $name): string
{
    $name = mb_strtolower(trim($name), 'UTF-8');

    $name = preg_replace(
        '/[^\p{L}\p{N}]+/u',
        ' ',
        $name
    );

    return trim($name ?? '');
}

// Similarity is a review aid, not an automatic duplicate rule.

function scholarshipNamesAreSimilar(
    string $first,
    string $second
): bool {

    $first = normalizeDuplicateName($first);
    $second = normalizeDuplicateName($second);

    if ($first === '' || $second === '') {
        return false;
    }

    if ($first === $second) {
        return true;
    }

    similar_text($first, $second, $percentage);

    return $percentage >= 85;
}

// Execute all configured quality checks.

$results = [];

foreach ($qualityChecks as $name => $check) {

    $stmt = $pdo->query($check['sql']);

    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Process potential duplicate pairs.

    if ($name === 'Possible Duplicates') {

        $flagged = [];

        foreach ($records as $pair) {

            if (!scholarshipNamesAreSimilar(
                (string) ($pair['scholarship_name'] ?? ''),
                (string) ($pair['other_name'] ?? '')
            )) {
                continue;
            }

            $id = (int) $pair['scholarship_id'];
            $otherId = (int) $pair['other_id'];

            foreach ([
                [
                    $id,
                    $pair['scholarship_name'],
                    $pair['official_url'],
                    $otherId,
                    $pair['other_name'],
                    $pair['other_url']
                ],
                [
                    $otherId,
                    $pair['other_name'],
                    $pair['other_url'],
                    $id,
                    $pair['scholarship_name'],
                    $pair['official_url']
                ]
            ] as $match) {

                [
                    $recordId,
                    $recordName,
                    $url,
                    $matchingId,
                    $matchingName,
                    $matchingUrl
                ] = $match;

                if (!isset($flagged[$recordId])) {

                    $flagged[$recordId] = [
                        'scholarship_id' => $recordId,
                        'scholarship_name' => $recordName,
                        'issue_value' => (string) $url
                    ];
                }

                $flagged[$recordId]['issue_value'] .=
                    ' | Possible match #' . $matchingId .
                    ': ' . $matchingName .
                    ' (' . $matchingUrl . ')';
            }
        }

        $records = array_values($flagged);
    }

    $results[$name] = [
        'description' => $check['description'],
        'icon' => $check['icon'],
        'anchor' => $check['anchor'],
        'records' => $records
    ];
}

// Calculate dashboard summary statistics.

$totalFlags = 0;
$uniqueFlaggedRecords = [];
$checksWithIssues = 0;

foreach ($results as $result) {

    $recordCount = count($result['records']);

    $totalFlags += $recordCount;

    if ($recordCount > 0) {
        $checksWithIssues++;
    }

    foreach ($result['records'] as $record) {

        $uniqueFlaggedRecords[
            (int) $record['scholarship_id']
        ] = true;
    }
}

$uniqueIssueCount = count($uniqueFlaggedRecords);

$checksPassed = count($results) - $checksWithIssues;

// Calculate grade coverage statistics.

$coverageStmt = $pdo->query("
    SELECT
        COUNT(*) AS active_scholarships,

        COALESCE(
            SUM(
                CASE WHEN EXISTS (
                    SELECT 1
                    FROM scholarship_grades sg
                    WHERE sg.scholarship_id = s.scholarship_id
                )
                THEN 1 ELSE 0 END
            ),
            0
        ) AS with_grade_levels

    FROM scholarships s
    WHERE s.status = 'active'
");

$coverage = $coverageStmt->fetch(PDO::FETCH_ASSOC);

$activeScholarships = (int) (
    $coverage['active_scholarships'] ?? 0
);

$withGradeLevels = (int) (
    $coverage['with_grade_levels'] ?? 0
);

$missingGradeLevels =
    $activeScholarships - $withGradeLevels;

$gradeCoverage = $activeScholarships > 0
    ? ($withGradeLevels / $activeScholarships) * 100
    : 0.0;

// Summary cards.

$summaryCards = [
    [
        'label' => 'Quality Checks',
        'value' => (string) count($results),
        'icon' => 'bi-clipboard-check',
        'description' => 'Automated review categories.',
        'color' => ''
    ],
    [
        'label' => 'Total Issue Flags',
        'value' => number_format($totalFlags),
        'icon' => 'bi-flag',
        'description' => 'Combined record flags across all checks.',
        'color' => $totalFlags > 0
            ? 'text-danger'
            : 'text-success'
    ],
    [
        'label' => 'Flagged Scholarships',
        'value' => number_format($uniqueIssueCount),
        'icon' => 'bi-database-exclamation',
        'description' => 'Unique records requiring review.',
        'color' => ''
    ],
    [
        'label' => 'Checks Without Issues',
        'value' => $checksPassed . ' / ' . count($results),
        'icon' => 'bi-check-circle',
        'description' => 'Review categories with no detected issues.',
        'color' => 'text-success'
    ]
];

$pageTitle = 'Data Quality Dashboard | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Dashboard hero -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">

                        Administration &bull; Data Quality

                    </div>

                    <h1 class="mb-3">

                        Data Quality Dashboard

                    </h1>

                    <p class="mb-4">

                        Identify incomplete scholarship records,
                        outdated information, eligibility inconsistencies
                        and potential duplicates before exporting or
                        sharing the dataset.

                    </p>

                    <div class="d-flex flex-wrap gap-3">

                        <a href="/admin/dashboard.php"
                           class="btn btn-light">

                            <i class="bi bi-arrow-left me-2"
                               aria-hidden="true"></i>

                            Admin Dashboard

                        </a>

                        <a href="/admin/coverage_report.php"
                           class="btn btn-outline-light">

                            <i class="bi bi-bar-chart me-2"
                               aria-hidden="true"></i>

                            Coverage Report

                        </a>

                    </div>

                </div>

                <div class="col-lg-3 text-center d-none d-lg-block">

                    <i class="bi bi-shield-check"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>

    <div class="container py-5">

        <!-- Quality review summary -->

        <section class="mb-5"
                 aria-labelledby="overview-heading">

            <div class="mb-4">

                <h2 id="overview-heading" class="h3 mb-2">

                    Quality Review Summary

                </h2>

                <p class="text-muted mb-0">

                    Overview of detected issues across
                    <?= count($results) ?>
                    automated scholarship quality checks.

                </p>

            </div>

            <div class="row g-3 mb-4">

                <?php foreach ($summaryCards as $card): ?>

                    <div class="col-12 col-sm-6 col-xl-3">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi <?= e($card['icon']) ?> fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="stat-label mb-2">

                                <?= e($card['label']) ?>

                            </h3>

                            <p class="stat-number mb-2
                                      <?= e($card['color']) ?>">

                                <?= e($card['value']) ?>

                            </p>

                            <p class="small text-muted mb-0">

                                <?= e($card['description']) ?>

                            </p>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <?php if ($totalFlags > 0): ?>

                <div class="alert alert-warning mb-0">

                    <div class="d-flex align-items-start gap-3">

                        <i class="bi bi-exclamation-triangle fs-4"
                           aria-hidden="true"></i>

                        <div>

                            <h3 class="h6 mb-2">

                                Scholarship Records Require Review

                            </h3>

                            <p class="mb-0">

                                The quality checks identified

                                <strong>

                                    <?= number_format($uniqueIssueCount) ?>

                                </strong>

                                unique scholarship records requiring review.

                                A record may appear in multiple
                                quality categories.

                            </p>

                        </div>

                    </div>

                </div>

            <?php else: ?>

                <div class="alert alert-success mb-0">

                    <i class="bi bi-check-circle me-2"
                       aria-hidden="true"></i>

                    No issues were detected by the
                    <?= count($results) ?>
                    configured quality checks.

                </div>

            <?php endif; ?>

        </section>

        <!-- Grade-level coverage -->

        <section class="mb-5"
                 aria-labelledby="grade-coverage-heading">

            <div class="card">

                <div class="card-body p-4">

                    <div class="d-flex align-items-start gap-3 mb-4">

                        <div class="stat-icon flex-shrink-0">

                            <i class="bi bi-mortarboard fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <div>

                            <h2 id="grade-coverage-heading"
                                class="h4 mb-2">

                                Grade-Level Coverage

                            </h2>

                            <p class="text-muted mb-0">

                                Monitor the completeness of grade-level
                                information used by scholarship search
                                and personalized matching.

                            </p>

                        </div>

                    </div>

                    <div class="row g-3 mb-4">

                        <div class="col-12 col-sm-6 col-xl-3">

                            <div class="bg-light border rounded-3 p-3 h-100">

                                <h3 class="small text-muted mb-2">

                                    Active Scholarships

                                </h3>

                                <p class="h3 mb-0">

                                    <?= number_format($activeScholarships) ?>

                                </p>

                            </div>

                        </div>

                        <div class="col-12 col-sm-6 col-xl-3">

                            <div class="bg-light border rounded-3 p-3 h-100">

                                <h3 class="small text-muted mb-2">

                                    With Grade Levels

                                </h3>

                                <p class="h3 text-success mb-0">

                                    <?= number_format($withGradeLevels) ?>

                                </p>

                            </div>

                        </div>

                        <div class="col-12 col-sm-6 col-xl-3">

                            <div class="bg-light border rounded-3 p-3 h-100">

                                <h3 class="small text-muted mb-2">

                                    Missing Grade Levels

                                </h3>

                                <p class="h3 mb-0
                                    <?= $missingGradeLevels > 0
                                        ? 'text-danger'
                                        : 'text-success' ?>">

                                    <?= number_format($missingGradeLevels) ?>

                                </p>

                            </div>

                        </div>

                        <div class="col-12 col-sm-6 col-xl-3">

                            <div class="bg-light border rounded-3 p-3 h-100">

                                <h3 class="small text-muted mb-2">

                                    Grade Coverage

                                </h3>

                                <p class="h3 text-success mb-0">

                                    <?php if ($activeScholarships > 0): ?>

                                        <?= number_format($gradeCoverage, 2) ?>%

                                    <?php else: ?>

                                        N/A

                                    <?php endif; ?>

                                </p>

                            </div>

                        </div>

                    </div>

                    <?php if ($activeScholarships > 0): ?>

                        <div class="d-flex justify-content-between
                                    align-items-center flex-wrap gap-2 mb-2">

                            <span class="fw-semibold small">

                                Grade Association Completeness

                            </span>

                            <span class="small fw-semibold">

                                <?= number_format($gradeCoverage, 2) ?>%

                            </span>

                        </div>

                        <div class="progress mb-3"
                             style="height: 12px;"
                             role="progressbar"
                             aria-label="Grade association completeness"
                             aria-valuenow="<?= number_format(
                                 $gradeCoverage, 2, '.', ''
                             ) ?>"
                             aria-valuemin="0"
                             aria-valuemax="100">

                            <div class="progress-bar bg-success"
                                 style="width: <?= number_format(
                                     $gradeCoverage, 2, '.', ''
                                 ) ?>%;">

                            </div>

                        </div>

                        <p class="small text-muted mb-4">

                            <?= number_format($withGradeLevels) ?>

                            of

                            <?= number_format($activeScholarships) ?>

                            active scholarships have at least one
                            assigned grade level.

                        </p>

                    <?php else: ?>

                        <p class="small text-muted">

                            Grade coverage is unavailable because
                            there are no active scholarships.

                        </p>

                    <?php endif; ?>

                    <div class="alert alert-info mb-3">

                        <i class="bi bi-info-circle me-2"
                           aria-hidden="true"></i>

                        Grade coverage measures completeness,
                        not verified eligibility accuracy.
                        Age-based, college-only or ambiguous
                        eligibility may require manual review.

                    </div>

                    <a href="#missing-grade-levels"
                       class="btn btn-outline-primary">

                        <i class="bi bi-list-check me-2"
                           aria-hidden="true"></i>

                        Review Missing Grade Levels

                    </a>

                </div>

            </div>

        </section>

        <!-- Individual quality indicators -->

        <section class="mb-5"
                 aria-labelledby="checks-heading">

            <div class="mb-4">

                <h2 id="checks-heading" class="h3 mb-2">

                    Data Quality Indicators

                </h2>

                <p class="text-muted mb-0">

                    Select a quality indicator to review
                    its associated scholarship records.

                </p>

            </div>

            <div class="row g-4">

                <?php foreach ($results as $name => $result): ?>

                    <?php

                    $recordCount = count($result['records']);

                    $hasIssues = $recordCount > 0;

                    ?>

                    <div class="col-12 col-sm-6 col-xl-3">

                        <a href="#<?= e($result['anchor']) ?>"
                           class="card h-100 text-decoration-none
                                  <?= $hasIssues
                                      ? 'border-warning'
                                      : '' ?>">

                            <div class="card-body p-4
                                        d-flex flex-column">

                                <div class="stat-icon mb-3">

                                    <i class="bi <?= e($result['icon']) ?> fs-4"
                                       aria-hidden="true"></i>

                                </div>

                                <h3 class="h6 mb-3">

                                    <?= e($name) ?>

                                </h3>

                                <p class="display-6 fw-bold mb-3
                                          <?= $hasIssues
                                              ? 'text-danger'
                                              : 'text-success' ?>">

                                    <?= number_format($recordCount) ?>

                                </p>

                                <div class="mb-3">

                                    <?php if ($hasIssues): ?>

                                        <span class="badge bg-warning text-dark">

                                            Review Required

                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-success">

                                            No Issues Detected

                                        </span>

                                    <?php endif; ?>

                                </div>

                                <p class="small text-muted mb-3">

                                    <?= e($result['description']) ?>

                                </p>

                                <span class="small fw-semibold
                                             text-success mt-auto">

                                    View Report

                                    <i class="bi bi-arrow-right ms-1"
                                       aria-hidden="true"></i>

                                </span>

                            </div>

                        </a>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- Detailed quality reports -->

        <section aria-labelledby="reports-heading">

            <div class="mb-4">

                <h2 id="reports-heading" class="h3 mb-2">

                    Detailed Quality Reports

                </h2>

                <p class="text-muted mb-0">

                    Review flagged scholarship records individually
                    and verify information before making corrections.

                </p>

            </div>

            <?php foreach ($results as $name => $result): ?>

                <?php

                $recordCount = count($result['records']);

                $hasIssues = $recordCount > 0;

                $headingId = $result['anchor'] . '-heading';

                ?>

                <section id="<?= e($result['anchor']) ?>"
                         class="card mb-4"
                         aria-labelledby="<?= e($headingId) ?>">

                    <!-- Report header -->

                    <div class="card-header bg-white p-4">

                        <div class="d-flex flex-wrap
                                    align-items-start
                                    justify-content-between gap-3">

                            <div class="d-flex align-items-start gap-3">

                                <div class="stat-icon flex-shrink-0">

                                    <i class="bi <?= e($result['icon']) ?> fs-4"
                                       aria-hidden="true"></i>

                                </div>

                                <div>

                                    <h3 id="<?= e($headingId) ?>"
                                        class="h4 mb-2">

                                        <?= e($name) ?>

                                    </h3>

                                    <p class="small text-muted mb-0">

                                        <?= e($result['description']) ?>

                                    </p>

                                </div>

                            </div>

                            <span class="badge px-3 py-2
                                         <?= $hasIssues
                                             ? 'bg-warning text-dark'
                                             : 'bg-success' ?>">

                                <?= number_format($recordCount) ?>

                                <?= $recordCount === 1
                                    ? 'Record'
                                    : 'Records' ?>

                            </span>

                        </div>

                    </div>

                    <div class="card-body p-4">

                        <?php if (!$hasIssues): ?>

                            <div class="text-center py-4">

                                <i class="bi bi-check-circle
                                          text-success fs-1"
                                   aria-hidden="true"></i>

                                <h4 class="h5 mt-3 mb-2">

                                    No Matching Issues Found

                                </h4>

                                <p class="text-muted mb-0">

                                    No scholarship records were
                                    flagged by this quality check.

                                </p>

                            </div>

                        <?php else: ?>

                            <?php if ($name === 'Possible Duplicates'): ?>

                                <div class="alert alert-info mb-4">

                                    <i class="bi bi-info-circle me-2"
                                       aria-hidden="true"></i>

                                    Possible duplicates are identified
                                    using provider relationships,
                                    different normalized URLs and
                                    at least 85% normalized name similarity.

                                    Review these records manually
                                    before merging or removing them.

                                </div>

                            <?php elseif ($name === 'Missing Grade Levels'): ?>

                                <div class="alert alert-info mb-4">

                                    <i class="bi bi-info-circle me-2"
                                       aria-hidden="true"></i>

                                    Missing grade associations may prevent
                                    scholarships from appearing in
                                    grade-filtered searches or personalized
                                    matches.

                                    Do not assign grades unless supported
                                    by the original eligibility requirements.

                                </div>

                            <?php elseif (
                                $name === 'School-Level and Grade Inconsistencies'
                            ): ?>

                                <div class="alert alert-info mb-4">

                                    <i class="bi bi-info-circle me-2"
                                       aria-hidden="true"></i>

                                    These records contain possible conflicts
                                    between their recorded school level
                                    and assigned grades.

                                    Review the original eligibility
                                    information before making corrections.

                                </div>

                            <?php endif; ?>

                            <!-- Responsive report table -->

                            <div class="table-responsive"
                                 tabindex="0"
                                 role="region"
                                 aria-label="<?= e($name) ?> report table">

                                <table class="table table-hover
                                              table-striped
                                              align-middle mb-0">

                                    <caption class="caption-top
                                                    text-muted small">

                                        <?= number_format($recordCount) ?>

                                        scholarship record<?= $recordCount === 1
                                            ? ''
                                            : 's' ?>

                                        flagged for review.

                                    </caption>

                                    <thead class="table-light">

                                        <tr>

                                            <th scope="col">

                                                ID

                                            </th>

                                            <th scope="col">

                                                Scholarship Name

                                            </th>

                                            <th scope="col">

                                                Issue Details

                                            </th>

                                            <th scope="col">

                                                Action

                                            </th>

                                        </tr>

                                    </thead>

                                    <tbody>

                                        <?php foreach (
                                            $result['records'] as $record
                                        ): ?>

                                            <?php

                                            $recordId = (int) (
                                                $record['scholarship_id']
                                            );

                                            $recordName = trim((string) (
                                                $record['scholarship_name']
                                                ?? ''
                                            ));

                                            if ($recordName === '') {

                                                $recordName =
                                                    'Unnamed Scholarship';
                                            }

                                            $issueValue = (string) (
                                                $record['issue_value']
                                                ?? 'Not specified'
                                            );

                                            if (trim($issueValue) === '') {

                                                $issueValue =
                                                    'Not specified';
                                            }

                                            ?>

                                            <tr>

                                                <td class="text-nowrap">

                                                    <span class="badge
                                                                 bg-light
                                                                 text-dark
                                                                 border">

                                                        #<?= $recordId ?>

                                                    </span>

                                                </td>

                                                <th scope="row"
                                                    class="text-break fw-semibold"
                                                    style="min-width: 180px;">

                                                    <?= e($recordName) ?>

                                                </th>

                                                <td class="text-break small"
                                                    style="min-width: 180px;">

                                                    <?php if (
                                                        $name === 'Possible Duplicates'
                                                    ): ?>

                                                        <?php foreach (
                                                            explode(' | ', $issueValue)
                                                            as $detail
                                                        ): ?>

                                                            <div class="mb-2">

                                                                <?= e($detail) ?>

                                                            </div>

                                                        <?php endforeach; ?>

                                                    <?php else: ?>

                                                        <?= e($issueValue) ?>

                                                    <?php endif; ?>

                                                </td>

                                                <td>

                                                    <a href="/admin/scholarship_view.php?id=<?= $recordId ?>"
                                                       class="btn btn-sm
                                                              btn-outline-primary
                                                              text-nowrap"
                                                       aria-label="<?= e(
                                                           'Review scholarship '
                                                           . $recordName
                                                           . ', ID '
                                                           . $recordId
                                                       ) ?>">

                                                        <i class="bi bi-eye me-1"
                                                           aria-hidden="true"></i>

                                                        Review

                                                    </a>

                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                        <?php endif; ?>

                    </div>

                    <div class="card-footer bg-white
                                d-flex flex-wrap
                                justify-content-between
                                align-items-center gap-2 p-3">

                        <span class="small text-muted">

                            <?= number_format($recordCount) ?>

                            flagged record<?= $recordCount === 1
                                ? ''
                                : 's' ?>

                        </span>

                        <a href="#checks-heading"
                           class="btn btn-sm btn-outline-secondary">

                            <i class="bi bi-arrow-up me-1"
                               aria-hidden="true"></i>

                            Back to Indicators

                        </a>

                    </div>

                </section>

            <?php endforeach; ?>

        </section>

        <!-- Data quality methodology -->

        <section class="card mt-5"
                 aria-labelledby="methodology-heading">

            <div class="card-body p-4">

                <div class="d-flex align-items-center gap-3 mb-4">

                    <div class="stat-icon flex-shrink-0">

                        <i class="bi bi-journal-check fs-4"
                           aria-hidden="true"></i>

                    </div>

                    <div>

                        <h2 id="methodology-heading"
                            class="h4 mb-1">

                            Understanding the Quality Checks

                        </h2>

                        <p class="text-muted mb-0">

                            How scholarship records are evaluated
                            for administrative review.

                        </p>

                    </div>

                </div>

                <div class="row g-3">

                    <?php foreach (
                        $qualityChecks as $name => $check
                    ): ?>

                        <div class="col-12 col-md-6 col-xl-3">

                            <div class="bg-light border
                                        rounded-3 p-3 h-100">

                                <i class="bi <?= e($check['icon']) ?>
                                          text-success fs-3"
                                   aria-hidden="true"></i>

                                <h3 class="h6 mt-3 mb-2">

                                    <?= e($name) ?>

                                </h3>

                                <p class="small text-muted mb-0">

                                    <?= e($check['description']) ?>

                                </p>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="alert alert-info mt-4 mb-0">

                    <div class="d-flex align-items-start gap-3">

                        <i class="bi bi-info-circle fs-5"
                           aria-hidden="true"></i>

                        <div>

                            <strong>

                                Manual Review Required

                            </strong>

                            <p class="small mb-0 mt-1">

                                These checks identify potential
                                data quality concerns. They do
                                not automatically edit, archive,
                                merge or delete scholarship records.

                                Always verify scholarship information
                                with the original provider before
                                making corrections.

                                A record without detected issues is
                                not necessarily fully verified.

                            </p>

                        </div>

                    </div>

                </div>

            </div>

        </section>

        <!-- Administrative navigation -->

        <section class="card mt-4"
                 aria-labelledby="next-heading">

            <div class="card-body p-4">

                <div class="row align-items-center g-4">

                    <div class="col-lg-7">

                        <h2 id="next-heading" class="h4 mb-2">

                            Continue Dataset Review

                        </h2>

                        <p class="text-muted mb-0">

                            Review nationwide scholarship coverage
                            and return to the administrative dashboard
                            when preparing the final dataset export.

                        </p>

                    </div>

                    <div class="col-lg-5">

                        <div class="d-grid gap-2">

                            <a href="/admin/coverage_report.php"
                               class="btn btn-success">

                                <i class="bi bi-bar-chart me-2"
                                   aria-hidden="true"></i>

                                View Coverage Report

                            </a>

                            <a href="/admin/dashboard.php#export-section"
                               class="btn btn-outline-primary">

                                <i class="bi bi-download me-2"
                                   aria-hidden="true"></i>

                                Export Scholarship Data

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </section>

    </div>

</main>

<?php
require_once $projectRoot . '/includes/footer.php';
?>

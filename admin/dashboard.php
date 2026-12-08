<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Administrative Dashboard
 *
 * Displays scholarship statistics, data quality indicators,
 * coverage information and CSV export controls.
 *
 * All database queries on this page are read-only.
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/config.php';
require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';

// Preserve existing administrative authorization.

require_role('Administrator');

ensure_session();

$pdo = getDBConnection();

// Load filter options for the CSV export form.

$exportStates = $pdo->query(
    'SELECT state_id, state_name
     FROM states
     ORDER BY state_name'
)->fetchAll();

$exportGrades = $pdo->query(
    'SELECT grade_id, grade_number
     FROM grade_levels
     ORDER BY grade_number'
)->fetchAll();

$exportFields = $pdo->query(
    'SELECT field_id, field_name
     FROM fields_of_study
     ORDER BY field_name'
)->fetchAll();

// Retrieve scholarship totals and basic quality indicators.

$summaryStmt = $pdo->query(
    "SELECT
        COUNT(*) AS total_records,

        SUM(CASE WHEN status = 'active'
                 THEN 1 ELSE 0 END) AS active_count,

        SUM(CASE WHEN status = 'archived'
                 THEN 1 ELSE 0 END) AS archived_count,

        SUM(CASE WHEN status = 'active'
                  AND national_or_state_local = 'National'
                 THEN 1 ELSE 0 END) AS national_count,

        SUM(CASE WHEN status = 'active'
                  AND national_or_state_local = 'State/Local'
                 THEN 1 ELSE 0 END) AS state_count,

        SUM(CASE WHEN status = 'active'
                  AND application_deadline < CURRENT_DATE()
                 THEN 1 ELSE 0 END) AS expired_count,

        SUM(CASE WHEN status = 'active'
                  AND verification_date IS NULL
                 THEN 1 ELSE 0 END) AS unverified_count,

        SUM(CASE WHEN status = 'active'
                  AND (official_url IS NULL
                       OR TRIM(official_url) = '')
                 THEN 1 ELSE 0 END) AS missing_url_count

     FROM scholarships"
);

$summary = $summaryStmt->fetch();

require_once $projectRoot . '/includes/scholarship_statistics.php';

$statistics = loadScholarshipStatistics($pdo);

// Prepare scholarship overview cards.

$summaryCards = [
    [
        'label' => 'Total Records',
        'value' => (int) $summary['total_records'],
        'icon' => 'bi-database',
        'description' => 'All scholarship records in the database.',
        'color' => 'text-primary'
    ],
    [
        'label' => 'Active Scholarships',
        'value' => (int) $summary['active_count'],
        'icon' => 'bi-check-circle',
        'description' => 'Records currently marked as active.',
        'color' => 'text-success'
    ],
    [
        'label' => 'Archived Scholarships',
        'value' => (int) $summary['archived_count'],
        'icon' => 'bi-archive',
        'description' => 'Records retained in the archive.',
        'color' => 'text-secondary'
    ],
    [
        'label' => 'National Scholarships',
        'value' => (int) $summary['national_count'],
        'icon' => 'bi-globe-americas',
        'description' => 'Active national opportunities.',
        'color' => 'text-primary'
    ],
    [
        'label' => 'State/Local Scholarships',
        'value' => (int) $summary['state_count'],
        'icon' => 'bi-geo-alt',
        'description' => 'Active state and local opportunities.',
        'color' => 'text-success'
    ]
];

// Prepare data quality indicators.

$qualityCards = [
    [
        'label' => 'Expired Deadlines',
        'value' => (int) $summary['expired_count'],
        'icon' => 'bi-calendar-x',
        'description' => 'Active scholarships with application deadlines in the past.'
    ],
    [
        'label' => 'Missing Verification Dates',
        'value' => (int) $summary['unverified_count'],
        'icon' => 'bi-patch-question',
        'description' => 'Active records without a recorded verification date.'
    ],
    [
        'label' => 'Missing Official URLs',
        'value' => (int) $summary['missing_url_count'],
        'icon' => 'bi-link-45deg',
        'description' => 'Active records without an official scholarship URL.'
    ]
];

$hasQualityIssues =
    (int) $summary['expired_count'] > 0
    || (int) $summary['unverified_count'] > 0
    || (int) $summary['missing_url_count'] > 0;

$pageTitle = 'Admin Dashboard | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Administrative hero -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">

                        Administration &bull; Data Management

                    </div>

                    <h1 class="mb-3">
                        Admin Dashboard
                    </h1>

                    <p class="mb-4">

                        Monitor scholarship records, evaluate data
                        quality, review nationwide coverage and
                        manage scholarship dataset exports.

                    </p>

                    <div class="d-flex flex-wrap gap-3">

                        <a href="/admin/data_quality.php"
                           class="btn btn-light">

                            <i class="bi bi-shield-check me-2"
                               aria-hidden="true"></i>

                            Data Quality Dashboard

                        </a>

                        <a href="#export-section"
                           class="btn btn-outline-light">

                            <i class="bi bi-download me-2"
                               aria-hidden="true"></i>

                            Export Dataset

                        </a>

                    </div>

                </div>

                <div class="col-lg-3 text-center d-none d-lg-block">

                    <i class="bi bi-speedometer2"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>

    <div class="container py-5">

        <!-- Administrative database overview -->

        <section class="mb-5"
                 aria-labelledby="database-heading">

            <div class="d-flex flex-wrap
                        justify-content-between
                        align-items-center gap-3 mb-4">

                <div>

                    <h2 id="database-heading" class="h3 mb-2">

                        Database Overview

                    </h2>

                    <p class="text-muted mb-0">

                        Current scholarship inventory and
                        record status information.

                    </p>

                </div>

                <span class="badge bg-light text-dark border px-3 py-2">

                    <i class="bi bi-database me-1"
                       aria-hidden="true"></i>

                    Database Statistics

                </span>

            </div>

            <div class="row g-3">

                <?php foreach ($summaryCards as $stat): ?>

                    <div class="col-12 col-sm-6 col-lg-4 col-xl">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi <?= e($stat['icon']) ?> fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="stat-label mb-2">

                                <?= e($stat['label']) ?>

                            </h3>

                            <p class="stat-number mb-2
                                      <?= e($stat['color']) ?>">

                                <?= number_format($stat['value']) ?>

                            </p>

                            <p class="small text-muted mb-0">

                                <?= e($stat['description']) ?>

                            </p>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- Administrative quick actions -->

        <section class="mb-5"
                 aria-labelledby="actions-heading">

            <h2 id="actions-heading" class="h3 mb-4">

                Administrative Quick Actions

            </h2>

            <div class="row g-4">

                <div class="col-12 col-md-4">

                    <a href="/admin/data_quality.php"
                       class="card h-100 text-decoration-none">

                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-shield-check fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h5 mb-2">

                                Data Quality

                            </h3>

                            <p class="text-muted small mb-3">

                                Identify incomplete records,
                                verification concerns and
                                scholarship data quality issues.

                            </p>

                            <span class="fw-semibold text-success small">

                                Review Data Quality

                                <i class="bi bi-arrow-right ms-1"
                                   aria-hidden="true"></i>

                            </span>

                        </div>

                    </a>

                </div>

                <div class="col-12 col-md-4">

                    <a href="/admin/coverage_report.php"
                       class="card h-100 text-decoration-none">

                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-map fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h5 mb-2">

                                Coverage Report

                            </h3>

                            <p class="text-muted small mb-3">

                                Review scholarship distribution
                                and identify gaps in dataset
                                coverage.

                            </p>

                            <span class="fw-semibold text-success small">

                                View Coverage

                                <i class="bi bi-arrow-right ms-1"
                                   aria-hidden="true"></i>

                            </span>

                        </div>

                    </a>

                </div>

                <div class="col-12 col-md-4">

                    <a href="#export-section"
                       class="card h-100 text-decoration-none">

                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-file-earmark-spreadsheet fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h5 mb-2">

                                Export Dataset

                            </h3>

                            <p class="text-muted small mb-3">

                                Download scholarship records
                                using the existing CSV export
                                filters.

                            </p>

                            <span class="fw-semibold text-success small">

                                Export Scholarship Data

                                <i class="bi bi-arrow-right ms-1"
                                   aria-hidden="true"></i>

                            </span>

                        </div>

                    </a>

                </div>

            </div>

        </section>

        <!-- Data quality overview -->

        <section class="mb-5"
                 aria-labelledby="quality-heading">

            <div class="d-flex flex-wrap
                        justify-content-between
                        align-items-center gap-3 mb-4">

                <div>

                    <h2 id="quality-heading" class="h3 mb-2">

                        Data Quality Overview

                    </h2>

                    <p class="text-muted mb-0">

                        Monitor important quality indicators
                        across active scholarship records.

                    </p>

                </div>

                <a href="/admin/data_quality.php"
                   class="btn btn-outline-primary">

                    Full Quality Report

                    <i class="bi bi-arrow-right ms-2"
                       aria-hidden="true"></i>

                </a>

            </div>

            <?php if ($hasQualityIssues): ?>

                <div class="alert alert-warning mb-4">

                    <div class="d-flex align-items-start gap-3">

                        <i class="bi bi-exclamation-triangle fs-4"
                           aria-hidden="true"></i>

                        <div>

                            <h3 class="h6 mb-2">

                                Data Quality Review Recommended

                            </h3>

                            <p class="mb-0">

                                Some active scholarship records
                                require review. Use the Data Quality
                                Dashboard to investigate expired
                                deadlines, missing verification
                                dates and incomplete official links.

                            </p>

                        </div>

                    </div>

                </div>

            <?php else: ?>

                <div class="alert alert-success mb-4">

                    <i class="bi bi-check-circle me-2"
                       aria-hidden="true"></i>

                    No issues were detected in the three
                    monitored quality indicators.

                </div>

            <?php endif; ?>

            <div class="row g-4">

                <?php foreach ($qualityCards as $stat): ?>

                    <?php $hasIssue = $stat['value'] > 0; ?>

                    <div class="col-12 col-md-4">

                        <div class="card h-100
                                    <?= $hasIssue
                                        ? 'border-warning' : '' ?>">

                            <div class="card-body p-4">

                                <div class="d-flex
                                            justify-content-between
                                            align-items-start gap-2 mb-3">

                                    <div class="stat-icon">

                                        <i class="bi <?= e($stat['icon']) ?> fs-4"
                                           aria-hidden="true"></i>

                                    </div>

                                    <?php if ($hasIssue): ?>

                                        <span class="badge bg-warning text-dark">

                                            Review Required

                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-success">

                                            No Issues

                                        </span>

                                    <?php endif; ?>

                                </div>

                                <h3 class="h6 mb-3">

                                    <?= e($stat['label']) ?>

                                </h3>

                                <p class="display-6 fw-bold mb-2
                                          <?= $hasIssue
                                              ? 'text-danger'
                                              : 'text-success' ?>">

                                    <?= number_format($stat['value']) ?>

                                </p>

                                <p class="small text-muted mb-0">

                                    <?= e($stat['description']) ?>

                                </p>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <p class="small text-muted mt-3 mb-0">

                Quality indicators may overlap. A single scholarship
                can have more than one reported issue.

            </p>

        </section>

        <!-- Scholarship statistics -->

        <section class="mb-5"
                 aria-labelledby="statistics-heading">

            <div class="mb-4">

                <h2 id="statistics-heading" class="h3 mb-2">

                    Scholarship Statistics

                </h2>

                <p class="text-muted mb-0">

                    Review scholarship availability, award
                    information and educational coverage
                    using the existing statistical service.

                </p>

            </div>

            <?php
            require $projectRoot
                . '/includes/scholarship_summary_cards.php';
            ?>

        </section>

        <!-- Scholarship dataset export -->

        <section id="export-section"
                 class="mb-5"
                 aria-labelledby="export-heading">

            <div class="card">

                <div class="card-body p-4 p-lg-5">

                    <div class="d-flex
                                align-items-start gap-3 mb-4">

                        <div class="stat-icon flex-shrink-0"
                             style="width: 58px; height: 58px;">

                            <i class="bi bi-file-earmark-spreadsheet fs-3"
                               aria-hidden="true"></i>

                        </div>

                        <div>

                            <h2 id="export-heading" class="h3 mb-2">

                                Export Scholarship Data

                            </h2>

                            <p class="text-muted mb-0">

                                Download scholarship records
                                in CSV format for analysis,
                                reporting and collaboration
                                with the Data Science team.

                            </p>

                        </div>

                    </div>

                    <div class="alert alert-info mb-4">

                        <div class="d-flex align-items-start gap-3">

                            <i class="bi bi-info-circle fs-5"
                               aria-hidden="true"></i>

                            <div>

                                <strong>
                                    Dataset Export Options
                                </strong>

                                <p class="small mb-0 mt-1">

                                    Select one or more filters
                                    to download a targeted dataset,
                                    or leave all filters set to All
                                    to request the complete dataset
                                    from the existing export service.

                                </p>

                            </div>

                        </div>

                    </div>

                    <form action="/admin/scholarship_export.php"
                          method="get"
                          class="row g-4">

                        <!-- State filter -->

                        <div class="col-12 col-md-6 col-xl-3">

                            <label for="exportState"
                                   class="form-label fw-semibold">

                                <i class="bi bi-geo-alt me-1"
                                   aria-hidden="true"></i>

                                State

                            </label>

                            <select name="state_id"
                                    id="exportState"
                                    class="form-select">

                                <option value="">
                                    All States
                                </option>

                                <?php foreach ($exportStates as $state): ?>

                                    <option value="<?= (int) $state['state_id'] ?>">

                                        <?= e($state['state_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- Grade filter -->

                        <div class="col-12 col-md-6 col-xl-3">

                            <label for="exportGrade"
                                   class="form-label fw-semibold">

                                <i class="bi bi-book me-1"
                                   aria-hidden="true"></i>

                                Grade Level

                            </label>

                            <select name="grade_id"
                                    id="exportGrade"
                                    class="form-select">

                                <option value="">
                                    All Grades
                                </option>

                                <?php foreach ($exportGrades as $grade): ?>

                                    <option value="<?= (int) $grade['grade_id'] ?>">

                                        Grade <?= (int) $grade['grade_number'] ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- Academic field filter -->

                        <div class="col-12 col-md-6 col-xl-3">

                            <label for="exportField"
                                   class="form-label fw-semibold">

                                <i class="bi bi-mortarboard me-1"
                                   aria-hidden="true"></i>

                                Field of Study

                            </label>

                            <select name="field_id"
                                    id="exportField"
                                    class="form-select">

                                <option value="">
                                    All Fields
                                </option>

                                <?php foreach ($exportFields as $field): ?>

                                    <option value="<?= (int) $field['field_id'] ?>">

                                        <?= e($field['field_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- Scholarship type filter -->

                        <div class="col-12 col-md-6 col-xl-3">

                            <label for="exportType"
                                   class="form-label fw-semibold">

                                <i class="bi bi-globe me-1"
                                   aria-hidden="true"></i>

                                Scholarship Type

                            </label>

                            <select name="type"
                                    id="exportType"
                                    class="form-select">

                                <option value="">
                                    All Types
                                </option>

                                <option value="National">
                                    National
                                </option>

                                <option value="State/Local">
                                    State/Local
                                </option>

                            </select>

                        </div>

                        <div class="col-12">

                            <hr class="my-2">

                        </div>

                        <!-- Export actions -->

                        <div class="col-12">

                            <div class="d-flex flex-column
                                        flex-sm-row gap-3">

                                <button type="submit"
                                        class="btn btn-success">

                                    <i class="bi bi-download me-2"
                                       aria-hidden="true"></i>

                                    Download CSV

                                </button>

                                <button type="reset"
                                        class="btn btn-outline-secondary">

                                    <i class="bi bi-arrow-counterclockwise me-2"
                                       aria-hidden="true"></i>

                                    Reset Filters

                                </button>

                            </div>

                        </div>

                    </form>

                    <div class="bg-light border rounded-3 p-3 mt-4">

                        <div class="d-flex align-items-start gap-3">

                            <i class="bi bi-filetype-csv fs-3 text-success"
                               aria-hidden="true"></i>

                            <div>

                                <h3 class="h6 mb-1">

                                    CSV File Format

                                </h3>

                                <p class="small text-muted mb-0">

                                    Exported CSV files can be opened
                                    using Microsoft Excel, Google
                                    Sheets or other data analysis
                                    applications.

                                </p>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </section>

        <!-- Interactive scholarship charts -->

        <section class="mb-5"
                 aria-labelledby="analytics-heading">

            <div class="d-flex flex-wrap
                        justify-content-between
                        align-items-center gap-3 mb-4">

                <div>

                    <h2 id="analytics-heading" class="h3 mb-2">

                        Scholarship Analytics

                    </h2>

                    <p class="text-muted mb-0">

                        Explore scholarship distribution,
                        academic fields, award ranges,
                        deadlines and educational coverage.

                    </p>

                </div>

                <a href="/admin/coverage_report.php"
                   class="btn btn-outline-primary">

                    <i class="bi bi-bar-chart me-2"
                       aria-hidden="true"></i>

                    Coverage Report

                </a>

            </div>

            <?php
            require $projectRoot
                . '/includes/scholarship_charts.php';
            ?>

        </section>


        <!-- Administrative usage statistics: FR-DASH-03 -->

        <?php
        require $projectRoot . '/includes/admin_usage_section.php';
        ?>

        <!-- Administrative guidance -->

        <section class="card"
                 aria-labelledby="maintenance-heading">

            <div class="card-body p-4">

                <div class="d-flex align-items-center gap-3 mb-4">

                    <div class="stat-icon flex-shrink-0">

                        <i class="bi bi-clipboard-check fs-4"
                           aria-hidden="true"></i>

                    </div>

                    <div>

                        <h2 id="maintenance-heading"
                            class="h4 mb-1">

                            Dataset Maintenance

                        </h2>

                        <p class="text-muted mb-0">

                            Recommended administrative
                            review practices.

                        </p>

                    </div>

                </div>

                <div class="row g-3">

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="bg-light border
                                    rounded-3 p-3 h-100">

                            <i class="bi bi-patch-check
                                      text-success fs-3"
                               aria-hidden="true"></i>

                            <h3 class="h6 mt-3 mb-2">

                                Verify Records

                            </h3>

                            <p class="small text-muted mb-0">

                                Confirm scholarship information
                                using official provider sources.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="bg-light border
                                    rounded-3 p-3 h-100">

                            <i class="bi bi-calendar-check
                                      text-success fs-3"
                               aria-hidden="true"></i>

                            <h3 class="h6 mt-3 mb-2">

                                Review Deadlines

                            </h3>

                            <p class="small text-muted mb-0">

                                Investigate expired application
                                dates and verify new deadlines
                                before updating records.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="bg-light border
                                    rounded-3 p-3 h-100">

                            <i class="bi bi-diagram-3
                                      text-success fs-3"
                               aria-hidden="true"></i>

                            <h3 class="h6 mt-3 mb-2">

                                Maintain Consistency

                            </h3>

                            <p class="small text-muted mb-0">

                                Review academic fields,
                                categories and grade associations
                                for consistent classifications.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="bg-light border
                                    rounded-3 p-3 h-100">

                            <i class="bi bi-file-earmark-check
                                      text-success fs-3"
                               aria-hidden="true"></i>

                            <h3 class="h6 mt-3 mb-2">

                                Validate Exports

                            </h3>

                            <p class="small text-muted mb-0">

                                Review exported datasets
                                for completeness and accuracy
                                before sharing them.

                            </p>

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

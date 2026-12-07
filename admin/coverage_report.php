<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Scholarship Coverage Report
 *
 * Reports active scholarship coverage by state
 * and national theme.
 *
 * All database queries are read-only.
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/config.php';

// Preserve administrative authorization.

require_role('Administrator');

ensure_session();

$pdo = getDBConnection();

// Count active state/local scholarships for every state.

$stateStmt = $pdo->query(
    "SELECT
        st.state_id,
        st.state_code,
        st.state_name,
        COUNT(s.scholarship_id) AS scholarship_count
     FROM states st
     LEFT JOIN scholarships s
       ON s.state_id = st.state_id
      AND s.status = 'active'
      AND s.national_or_state_local = 'State/Local'
     GROUP BY st.state_id, st.state_code, st.state_name
     ORDER BY st.state_name"
);

$stateCoverage = $stateStmt->fetchAll();

// Count active national scholarships for every theme.

$themeStmt = $pdo->query(
    "SELECT
        nt.theme_id,
        nt.theme_name,
        COUNT(s.scholarship_id) AS scholarship_count
     FROM national_themes nt
     LEFT JOIN scholarships s
       ON s.theme_id = nt.theme_id
      AND s.status = 'active'
      AND s.national_or_state_local = 'National'
     GROUP BY nt.theme_id, nt.theme_name
     ORDER BY nt.theme_name"
);

$themeCoverage = $themeStmt->fetchAll();

// Count national scholarships without an assigned theme.

$unassignedNational = (int) $pdo->query(
    "SELECT COUNT(*) FROM scholarships
     WHERE status = 'active'
       AND national_or_state_local = 'National'
       AND theme_id IS NULL"
)->fetchColumn();

// Retrieve dataset summary.

$summaryStmt = $pdo->query(
    "SELECT
        COUNT(*) AS total_active,
        SUM(CASE WHEN national_or_state_local = 'National'
                 THEN 1 ELSE 0 END) AS national_count,
        SUM(CASE WHEN national_or_state_local = 'State/Local'
                 THEN 1 ELSE 0 END) AS state_count
     FROM scholarships
     WHERE status = 'active'"
);

$summary = $summaryStmt->fetch();

$totalActive = (int) $summary['total_active'];
$nationalCount = (int) $summary['national_count'];
$stateCount = (int) $summary['state_count'];

// Exclude the National reference entry from state coverage.
// National scholarships are reported separately.

$stateCoverage = array_values(array_filter(
    $stateCoverage,
    static function (array $state): bool {
        return strcasecmp(
            trim((string) $state['state_name']),
            'National'
        ) !== 0;
    }
));

// Calculate coverage gaps.

$statesWithoutCoverage = 0;

foreach ($stateCoverage as $state) {
    if ((int) $state['scholarship_count'] === 0) {
        $statesWithoutCoverage++;
    }
}

$themesWithoutCoverage = 0;

foreach ($themeCoverage as $theme) {
    if ((int) $theme['scholarship_count'] === 0) {
        $themesWithoutCoverage++;
    }
}

// Calculate coverage percentages.

$totalStates = count($stateCoverage);
$totalThemes = count($themeCoverage);

$coveredStates = $totalStates - $statesWithoutCoverage;
$coveredThemes = $totalThemes - $themesWithoutCoverage;

$statePercentage = $totalStates > 0
    ? round(($coveredStates / $totalStates) * 100, 1)
    : 0;

$themePercentage = $totalThemes > 0
    ? round(($coveredThemes / $totalThemes) * 100, 1)
    : 0;

// Prepare statistical overview cards.

$summaryCards = [
    [
        'label' => 'Active Scholarships',
        'value' => $totalActive,
        'icon' => 'bi-database',
        'description' => 'All records marked as active.',
        'warning' => false
    ],
    [
        'label' => 'State/Local Scholarships',
        'value' => $stateCount,
        'icon' => 'bi-geo-alt',
        'description' => 'State and local opportunities.',
        'warning' => false
    ],
    [
        'label' => 'National Scholarships',
        'value' => $nationalCount,
        'icon' => 'bi-globe-americas',
        'description' => 'National scholarship opportunities.',
        'warning' => false
    ],
    [
        'label' => 'States With No Coverage',
        'value' => $statesWithoutCoverage,
        'icon' => 'bi-map',
        'description' => 'State entries without active local records.',
        'warning' => $statesWithoutCoverage > 0
    ],
    [
        'label' => 'Themes With No Assigned Records',
        'value' => $themesWithoutCoverage,
        'icon' => 'bi-diagram-3',
        'description' => 'National themes without assigned records.',
        'warning' => $themesWithoutCoverage > 0
    ],
    [
        'label' => 'Unassigned National Scholarships',
        'value' => $unassignedNational,
        'icon' => 'bi-question-circle',
        'description' => 'National records without an assigned theme.',
        'warning' => $unassignedNational > 0
    ]
];

$pageTitle = 'Scholarship Coverage Report | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Coverage report hero -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">

                        Administration &bull; Dataset Coverage

                    </div>

                    <h1 class="mb-3">

                        Scholarship Coverage Report

                    </h1>

                    <p class="mb-4">

                        Explore scholarship distribution across
                        states and national themes, identify
                        coverage gaps and evaluate the current
                        scholarship dataset.

                    </p>

                    <div class="d-flex flex-wrap gap-3">

                        <a href="/admin/dashboard.php"
                           class="btn btn-light">

                            <i class="bi bi-arrow-left me-2"
                               aria-hidden="true"></i>

                            Admin Dashboard

                        </a>

                        <a href="/admin/data_quality.php"
                           class="btn btn-outline-light">

                            <i class="bi bi-shield-check me-2"
                               aria-hidden="true"></i>

                            Data Quality

                        </a>

                    </div>

                </div>

                <div class="col-lg-3 text-center d-none d-lg-block">

                    <i class="bi bi-globe-americas"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>

    <div class="container py-5">

        <!-- Dataset overview -->

        <section class="mb-5"
                 aria-labelledby="overview-heading">

            <div class="mb-4">

                <h2 id="overview-heading" class="h3 mb-2">

                    Dataset Coverage Overview

                </h2>

                <p class="text-muted mb-0">

                    Current scholarship distribution and
                    classification statistics.

                </p>

            </div>

            <div class="row g-4">

                <?php foreach ($summaryCards as $stat): ?>

                    <div class="col-12 col-sm-6 col-lg-4">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi <?= e($stat['icon']) ?> fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="stat-label mb-2">

                                <?= e($stat['label']) ?>

                            </h3>

                            <p class="stat-number mb-2
                                      <?= $stat['warning']
                                          ? 'text-danger'
                                          : 'text-primary' ?>">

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

        <!-- Coverage percentage indicators -->

        <section class="mb-5"
                 aria-labelledby="progress-heading">

            <h2 id="progress-heading" class="h3 mb-4">

                Coverage Progress

            </h2>

            <div class="row g-4">

                <!-- State coverage -->

                <div class="col-12 col-lg-6">

                    <div class="card h-100">

                        <div class="card-body p-4">

                            <div class="d-flex
                                        align-items-center gap-3 mb-4">

                                <div class="stat-icon flex-shrink-0">

                                    <i class="bi bi-map fs-4"
                                       aria-hidden="true"></i>

                                </div>

                                <div>

                                    <h3 class="h5 mb-1">

                                        State Coverage

                                    </h3>

                                    <p class="small text-muted mb-0">

                                        State/local scholarship distribution

                                    </p>

                                </div>

                            </div>

                            <div class="d-flex
                                        justify-content-between
                                        align-items-end mb-3">

                                <div>

                                    <p class="display-5 fw-bold
                                              text-primary mb-0">

                                        <?= number_format(
                                            $statePercentage,
                                            1
                                        ) ?>%

                                    </p>

                                    <p class="text-muted small mb-0">

                                        <?= $coveredStates ?>
                                        of <?= $totalStates ?>
                                        state entries covered

                                    </p>

                                </div>

                            </div>

                            <div class="progress mb-4"
                                 style="height: 14px;"
                                 role="progressbar"
                                 aria-label="State coverage percentage"
                                 aria-valuenow="<?= $statePercentage ?>"
                                 aria-valuemin="0"
                                 aria-valuemax="100">

                                <div class="progress-bar bg-success"
                                     style="width: <?= $statePercentage ?>%;">

                                </div>

                            </div>

                            <div class="row g-3 mb-4">

                                <div class="col-6">

                                    <div class="bg-light border
                                                rounded-3 p-3">

                                        <p class="small text-muted mb-1">

                                            Covered

                                        </p>

                                        <p class="h3 text-success mb-0">

                                            <?= $coveredStates ?>

                                        </p>

                                    </div>

                                </div>

                                <div class="col-6">

                                    <div class="bg-light border
                                                rounded-3 p-3">

                                        <p class="small text-muted mb-1">

                                            Coverage Gaps

                                        </p>

                                        <p class="h3 text-danger mb-0">

                                            <?= $statesWithoutCoverage ?>

                                        </p>

                                    </div>

                                </div>

                            </div>

                            <a href="#state-report"
                               class="btn btn-outline-primary">

                                View State Report

                                <i class="bi bi-arrow-down ms-2"
                                   aria-hidden="true"></i>

                            </a>

                        </div>

                    </div>

                </div>

                <!-- National theme coverage -->

                <div class="col-12 col-lg-6">

                    <div class="card h-100">

                        <div class="card-body p-4">

                            <div class="d-flex
                                        align-items-center gap-3 mb-4">

                                <div class="stat-icon flex-shrink-0">

                                    <i class="bi bi-diagram-3 fs-4"
                                       aria-hidden="true"></i>

                                </div>

                                <div>

                                    <h3 class="h5 mb-1">

                                        National Theme Coverage

                                    </h3>

                                    <p class="small text-muted mb-0">

                                        National scholarship classification

                                    </p>

                                </div>

                            </div>

                            <p class="display-5 fw-bold
                                      text-primary mb-0">

                                <?= number_format(
                                    $themePercentage,
                                    1
                                ) ?>%

                            </p>

                            <p class="small text-muted mb-3">

                                <?= $coveredThemes ?>
                                of <?= $totalThemes ?>
                                national themes covered

                            </p>

                            <div class="progress mb-4"
                                 style="height: 14px;"
                                 role="progressbar"
                                 aria-label="National theme coverage percentage"
                                 aria-valuenow="<?= $themePercentage ?>"
                                 aria-valuemin="0"
                                 aria-valuemax="100">

                                <div class="progress-bar bg-success"
                                     style="width: <?= $themePercentage ?>%;">

                                </div>

                            </div>

                            <div class="row g-3 mb-4">

                                <div class="col-6">

                                    <div class="bg-light border
                                                rounded-3 p-3">

                                        <p class="small text-muted mb-1">

                                            Covered Themes

                                        </p>

                                        <p class="h3 text-success mb-0">

                                            <?= $coveredThemes ?>

                                        </p>

                                    </div>

                                </div>

                                <div class="col-6">

                                    <div class="bg-light border
                                                rounded-3 p-3">

                                        <p class="small text-muted mb-1">

                                            Uncovered Themes

                                        </p>

                                        <p class="h3 text-danger mb-0">

                                            <?= $themesWithoutCoverage ?>

                                        </p>

                                    </div>

                                </div>

                            </div>

                            <a href="#theme-report"
                               class="btn btn-outline-primary">

                                View National Theme Report

                                <i class="bi bi-arrow-down ms-2"
                                   aria-hidden="true"></i>

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </section>

        <!-- Coverage interpretation -->

        <div class="alert alert-info mb-5">

            <div class="d-flex align-items-start gap-3">

                <i class="bi bi-info-circle fs-4"
                   aria-hidden="true"></i>

                <div>

                    <h2 class="h6 mb-2">

                        Understanding Coverage Results

                    </h2>

                    <p class="mb-2">

                        National scholarships without an assigned
                        theme are counted separately. A theme with
                        no assigned records may still have relevant
                        scholarships awaiting attribution.

                    </p>

                    <p class="mb-0">

                        Coverage reflects records currently marked
                        as active in the database. Active records
                        may include scholarships with expired
                        application deadlines.

                    </p>

                </div>

            </div>

        </div>

        <!-- State coverage report -->

        <section id="state-report"
                 class="card mb-5"
                 aria-labelledby="state-heading">

            <div class="card-header bg-white p-4">

                <div class="d-flex flex-wrap
                            justify-content-between
                            align-items-start gap-3">

                    <div class="d-flex align-items-start gap-3">

                        <div class="stat-icon flex-shrink-0">

                            <i class="bi bi-geo-alt fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <div>

                            <h2 id="state-heading"
                                class="h4 mb-2">

                                Coverage by State

                            </h2>

                            <p class="text-muted small mb-0">

                                Active state/local scholarships
                                grouped by their assigned state.

                                National scholarships are reported
                                separately.

                            </p>

                        </div>

                    </div>

                    <span class="badge bg-light text-dark
                                 border px-3 py-2">

                        <?= $totalStates ?> State Entries

                    </span>

                </div>

            </div>

            <div class="card-body p-4">

                <?php if (!$stateCoverage): ?>

                    <div class="alert alert-info mb-0">

                        No state reference records are available.

                    </div>

                <?php else: ?>

                    <div class="table-responsive"
                         tabindex="0"
                         role="region"
                         aria-label="State scholarship coverage table">

                        <table class="table table-striped
                                      table-hover align-middle mb-0">

                            <caption class="caption-top small text-muted">

                                Active state/local scholarship counts
                                and coverage status by state.

                            </caption>

                            <thead class="table-light">

                                <tr>

                                    <th scope="col">State</th>

                                    <th scope="col">Code</th>

                                    <th scope="col"
                                        class="text-end">

                                        Scholarships

                                    </th>

                                    <th scope="col">Coverage</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($stateCoverage as $state): ?>

                                    <?php
                                    $count = (int)
                                        $state['scholarship_count'];
                                    ?>

                                    <tr>

                                        <th scope="row"
                                            class="fw-semibold">

                                            <?= e($state['state_name']) ?>

                                        </th>

                                        <td>

                                            <span class="badge bg-light
                                                         text-dark border">

                                                <?= e($state['state_code']) ?>

                                            </span>

                                        </td>

                                        <td class="text-end fw-semibold">

                                            <?= number_format($count) ?>

                                        </td>

                                        <td class="text-nowrap">

                                            <?php if ($count === 0): ?>

                                                <span class="badge
                                                             bg-warning
                                                             text-dark">

                                                    <i class="bi bi-exclamation-circle me-1"
                                                       aria-hidden="true"></i>

                                                    Coverage Gap

                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-success">

                                                    <i class="bi bi-check-circle me-1"
                                                       aria-hidden="true"></i>

                                                    Covered

                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

            <div class="card-footer bg-white p-3">

                <div class="d-flex flex-wrap
                            justify-content-between
                            align-items-center gap-2">

                    <span class="small text-muted">

                        <?= $coveredStates ?> covered &bull;

                        <?= $statesWithoutCoverage ?> coverage gaps

                    </span>

                    <a href="#progress-heading"
                       class="btn btn-sm btn-outline-secondary">

                        <i class="bi bi-arrow-up me-1"
                           aria-hidden="true"></i>

                        Back to Overview

                    </a>

                </div>

            </div>

        </section>

        <!-- National theme coverage report -->

        <section id="theme-report"
                 class="card mb-5"
                 aria-labelledby="theme-heading">

            <div class="card-header bg-white p-4">

                <div class="d-flex flex-wrap
                            justify-content-between
                            align-items-start gap-3">

                    <div class="d-flex align-items-start gap-3">

                        <div class="stat-icon flex-shrink-0">

                            <i class="bi bi-globe-americas fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <div>

                            <h2 id="theme-heading"
                                class="h4 mb-2">

                                Coverage by National Theme

                            </h2>

                            <p class="small text-muted mb-0">

                                Active national scholarships grouped
                                by their assigned national theme.

                            </p>

                        </div>

                    </div>

                    <span class="badge bg-light text-dark
                                 border px-3 py-2">

                        <?= $totalThemes ?> Themes

                    </span>

                </div>

            </div>

            <div class="card-body p-4">

                <?php if ($unassignedNational > 0): ?>

                    <div class="alert alert-warning mb-4">

                        <i class="bi bi-exclamation-triangle me-2"
                           aria-hidden="true"></i>

                        <strong>

                            <?= number_format($unassignedNational) ?>

                        </strong>

                        active national scholarship records
                        currently have no assigned national theme.

                    </div>

                <?php endif; ?>

                <?php if (!$themeCoverage): ?>

                    <div class="alert alert-info mb-0">

                        No national theme reference records
                        are available.

                    </div>

                <?php else: ?>

                    <div class="table-responsive"
                         tabindex="0"
                         role="region"
                         aria-label="National theme scholarship coverage table">

                        <table class="table table-striped
                                      table-hover align-middle mb-0">

                            <caption class="caption-top small text-muted">

                                Active national scholarship counts
                                and coverage status by assigned theme.

                            </caption>

                            <thead class="table-light">

                                <tr>

                                    <th scope="col">

                                        National Theme

                                    </th>

                                    <th scope="col"
                                        class="text-end">

                                        Scholarships

                                    </th>

                                    <th scope="col">

                                        Coverage

                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($themeCoverage as $theme): ?>

                                    <?php
                                    $count = (int)
                                        $theme['scholarship_count'];
                                    ?>

                                    <tr>

                                        <th scope="row"
                                            class="fw-semibold text-break">

                                            <?= e($theme['theme_name']) ?>

                                        </th>

                                        <td class="text-end fw-semibold">

                                            <?= number_format($count) ?>

                                        </td>

                                        <td class="text-nowrap">

                                            <?php if ($count === 0): ?>

                                                <span class="badge
                                                             bg-warning
                                                             text-dark">

                                                    <i class="bi bi-exclamation-circle me-1"
                                                       aria-hidden="true"></i>

                                                    Coverage Gap

                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-success">

                                                    <i class="bi bi-check-circle me-1"
                                                       aria-hidden="true"></i>

                                                    Covered

                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

            <div class="card-footer bg-white p-3">

                <div class="d-flex flex-wrap
                            justify-content-between
                            align-items-center gap-2">

                    <span class="small text-muted">

                        <?= $coveredThemes ?> covered &bull;

                        <?= $themesWithoutCoverage ?> coverage gaps

                    </span>

                    <a href="#progress-heading"
                       class="btn btn-sm btn-outline-secondary">

                        <i class="bi bi-arrow-up me-1"
                           aria-hidden="true"></i>

                        Back to Overview

                    </a>

                </div>

            </div>

        </section>

        <!-- Coverage methodology -->

        <section class="card mb-4"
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

                            Coverage Methodology

                        </h2>

                        <p class="text-muted mb-0">

                            How coverage statistics are calculated.

                        </p>

                    </div>

                </div>

                <div class="row g-3">

                    <div class="col-12 col-md-4">

                        <div class="bg-light border
                                    rounded-3 p-3 h-100">

                            <i class="bi bi-map
                                      text-success fs-3"
                               aria-hidden="true"></i>

                            <h3 class="h6 mt-3 mb-2">

                                State Coverage

                            </h3>

                            <p class="small text-muted mb-0">

                                A state is considered covered
                                when at least one active state/local
                                scholarship is assigned to it.

                                The National reference entry is
                                excluded from state coverage.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-4">

                        <div class="bg-light border
                                    rounded-3 p-3 h-100">

                            <i class="bi bi-diagram-3
                                      text-success fs-3"
                               aria-hidden="true"></i>

                            <h3 class="h6 mt-3 mb-2">

                                Theme Coverage

                            </h3>

                            <p class="small text-muted mb-0">

                                A national theme is considered
                                covered when at least one active
                                national scholarship is assigned
                                to that theme.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-4">

                        <div class="bg-light border
                                    rounded-3 p-3 h-100">

                            <i class="bi bi-percent
                                      text-success fs-3"
                               aria-hidden="true"></i>

                            <h3 class="h6 mt-3 mb-2">

                                Coverage Percentage

                            </h3>

                            <p class="small text-muted mb-0">

                                Coverage percentages are calculated
                                by dividing covered reference entries
                                by the total number of applicable
                                reference entries.

                            </p>

                        </div>

                    </div>

                </div>

                <div class="alert alert-info mt-4 mb-0">

                    <i class="bi bi-info-circle me-2"
                       aria-hidden="true"></i>

                    A coverage gap indicates a missing record
                    or classification in the current dataset.
                    It does not establish that scholarships
                    are unavailable in that state or theme.

                </div>

            </div>

        </section>

        <!-- Administrative navigation -->

        <section class="card"
                 aria-labelledby="next-heading">

            <div class="card-body p-4">

                <div class="row align-items-center g-4">

                    <div class="col-lg-7">

                        <h2 id="next-heading" class="h4 mb-2">

                            Continue Dataset Management

                        </h2>

                        <p class="text-muted mb-0">

                            Review scholarship quality issues
                            and prepare the merged scholarship
                            dataset for export.

                        </p>

                    </div>

                    <div class="col-lg-5">

                        <div class="d-grid gap-2">

                            <a href="/admin/data_quality.php"
                               class="btn btn-success">

                                <i class="bi bi-shield-check me-2"
                                   aria-hidden="true"></i>

                                Review Data Quality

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

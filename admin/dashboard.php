<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';

/*
 * Pathways to Scholarships
 * Iteration 6 — Admin Dashboard
 *
 * Displays scholarship statistics and data quality indicators.
 * All database queries are read-only.
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/config.php';
require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';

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

// Count active state/local scholarships by state.
$stateStmt = $pdo->query(
    "SELECT
        st.state_name,
        COUNT(s.scholarship_id) AS scholarship_count
     FROM states st
     JOIN scholarships s
       ON s.state_id = st.state_id
     WHERE s.status = 'active'
       AND s.national_or_state_local = 'State/Local'
     GROUP BY st.state_id, st.state_name
     ORDER BY scholarship_count DESC, st.state_name
     LIMIT 10"
);

$stateCoverage = $stateStmt->fetchAll();

// Count active national scholarships by theme.
$themeStmt = $pdo->query(
    "SELECT
        COALESCE(nt.theme_name, 'No theme assigned') AS theme_name,
        COUNT(s.scholarship_id) AS scholarship_count
     FROM scholarships s
     LEFT JOIN national_themes nt
       ON s.theme_id = nt.theme_id
     WHERE s.status = 'active'
       AND s.national_or_state_local = 'National'
     GROUP BY nt.theme_id, nt.theme_name
     ORDER BY scholarship_count DESC, theme_name"
);

$themeCoverage = $themeStmt->fetchAll();

$userRoleUsage = $pdo->query(
    'SELECT r.role_name, COUNT(u.user_id) AS user_count
     FROM roles r
     LEFT JOIN users u ON u.role_id = r.role_id
     GROUP BY r.role_id, r.role_name
     ORDER BY r.role_name'
)->fetchAll();

$mostSavedScholarships = $pdo->query(
    "SELECT
        s.scholarship_id,
        s.scholarship_name,
        COUNT(*) AS save_count
     FROM saved_scholarships saved
     JOIN scholarships s ON s.scholarship_id = saved.scholarship_id
     WHERE s.status = 'active'
     GROUP BY s.scholarship_id, s.scholarship_name
     ORDER BY save_count DESC, s.scholarship_name
     LIMIT 5"
)->fetchAll();

$mostSearchedStates = $pdo->query(
    'SELECT st.state_name, COUNT(*) AS search_count
     FROM search_log sl
     JOIN states st
       ON st.state_id = CAST(sl.state_filter AS UNSIGNED)
     WHERE sl.state_filter IS NOT NULL
       AND sl.state_filter <> \'\'
     GROUP BY st.state_id, st.state_name
     ORDER BY search_count DESC, st.state_name
     LIMIT 5'
)->fetchAll();

$mostSearchedFields = $pdo->query(
    'SELECT f.field_name, COUNT(*) AS search_count
     FROM search_log sl
     JOIN fields_of_study f
       ON f.field_id = CAST(sl.field_filter AS UNSIGNED)
     WHERE sl.field_filter IS NOT NULL
       AND sl.field_filter <> \'\'
     GROUP BY f.field_id, f.field_name
     ORDER BY search_count DESC, f.field_name
     LIMIT 5'
)->fetchAll();

// Convert database results into arrays for Chart.js.
$stateLabels = [];
$stateCounts = [];

foreach ($stateCoverage as $state) {
    $stateLabels[] = $state['state_name'];
    $stateCounts[] = (int) $state['scholarship_count'];
}

$themeLabels = [];
$themeCounts = [];

foreach ($themeCoverage as $theme) {
    $themeLabels[] = $theme['theme_name'];
    $themeCounts[] = (int) $theme['scholarship_count'];
}

$pageTitle = 'Admin Dashboard | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content" class="container py-5" tabindex="-1">
    <h1 class="mb-3">Admin Dashboard</h1>

    <p class="lead">
        Monitor scholarship records, data quality, and coverage.
    </p>

    <div class="row g-3 mb-5">
        <?php
        $summaryCards = [
            'Total Records' => $summary['total_records'],
            'Active Scholarships' => $summary['active_count'],
            'Archived Scholarships' => $summary['archived_count'],
            'National Scholarships' => $summary['national_count'],
            'State/Local Scholarships' => $summary['state_count']
        ];
        ?>

        <?php foreach ($summaryCards as $label => $value): ?>
            <div class="col-md-4 col-lg">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h2 class="h6"><?= e($label) ?></h2>
                        <p class="display-6 mb-0">
                            <?= (int) $value ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <h2 class="h4 mb-3">Data Quality Overview</h2>

    <div class="row g-3 mb-4">
        <?php
        $qualityCards = [
            'Expired Deadlines' => $summary['expired_count'],
            'Missing Verification Dates' => $summary['unverified_count'],
            'Missing Official URLs' => $summary['missing_url_count']
        ];
        ?>

        <?php foreach ($qualityCards as $label => $value): ?>
            <div class="col-md-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h3 class="h6"><?= e($label) ?></h3>
                        <p class="display-6 mb-0">
                            <?= (int) $value ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-5">
        <a href="/admin/data_quality.php"
           class="btn btn-outline-primary">
            View Data Quality Dashboard
        </a>

        <a href="/admin/coverage_report.php"
           class="btn btn-outline-primary">
            View Coverage Report
        </a>

    </div>

    <section class="mb-5" aria-labelledby="usage-statistics-heading">
        <h2 class="h4 mb-2" id="usage-statistics-heading">
            Admin Usage Statistics
        </h2>
        <p class="text-muted">
            Search statistics use only selected state, grade, and field filters;
            they do not store search terms or visitor identities.
        </p>

        <div class="row g-4">
            <div class="col-12 col-xl-6">
                <h3 class="h5">Registered Users by Role</h3>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <caption class="visually-hidden">
                            Registered account totals for each role
                        </caption>
                        <thead>
                            <tr><th scope="col">Role</th><th scope="col">Users</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($userRoleUsage as $row): ?>
                                <tr>
                                    <th scope="row"><?= e($row['role_name']) ?></th>
                                    <td><?= (int) $row['user_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col-12 col-xl-6">
                <h3 class="h5">Most-saved Scholarships</h3>
                <?php if ($mostSavedScholarships === []): ?>
                    <p>No scholarships have been saved yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <caption class="visually-hidden">
                                The five most-saved active scholarships
                            </caption>
                            <thead>
                                <tr>
                                    <th scope="col">Scholarship</th>
                                    <th scope="col">Saves</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mostSavedScholarships as $row): ?>
                                    <tr>
                                        <th scope="row">
                                            <a href="/admin/scholarship_view.php?id=<?= (int) $row['scholarship_id'] ?>">
                                                <?= e($row['scholarship_name']) ?>
                                            </a>
                                        </th>
                                        <td><?= (int) $row['save_count'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-12 col-xl-6">
                <h3 class="h5">Most-searched States</h3>
                <?php if ($mostSearchedStates === []): ?>
                    <p>No state-filtered searches have been recorded yet.</p>
                <?php else: ?>
                    <ol>
                        <?php foreach ($mostSearchedStates as $row): ?>
                            <li>
                                <?= e($row['state_name']) ?>
                                (<?= (int) $row['search_count'] ?> searches)
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>

            <div class="col-12 col-xl-6">
                <h3 class="h5">Most-searched Fields</h3>
                <?php if ($mostSearchedFields === []): ?>
                    <p>No field-filtered searches have been recorded yet.</p>
                <?php else: ?>
                    <ol>
                        <?php foreach ($mostSearchedFields as $row): ?>
                            <li>
                                <?= e($row['field_name']) ?>
                                (<?= (int) $row['search_count'] ?> searches)
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Filtered CSV export using the existing export endpoint. -->
    <section class="mb-5">
        <h2 class="h4 mb-3">Export Scholarship Data</h2>

        <p class="text-muted">
            Select filters or leave everything set to All
            to export the complete scholarship dataset.
        </p>

        <form action="/admin/scholarship_export.php"
              method="get"
              class="row g-3">

            <div class="col-md-3">
                <label for="exportState" class="form-label">
                    State
                </label>

                <select name="state_id"
                        id="exportState"
                        class="form-select">

                    <option value="">All States</option>

                    <?php foreach ($exportStates as $state): ?>
                        <option value="<?= (int) $state['state_id'] ?>">
                            <?= e($state['state_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="exportGrade" class="form-label">
                    Grade Level
                </label>

                <select name="grade_id"
                        id="exportGrade"
                        class="form-select">

                    <option value="">All Grades</option>

                    <?php foreach ($exportGrades as $grade): ?>
                        <option value="<?= (int) $grade['grade_id'] ?>">
                            Grade <?= (int) $grade['grade_number'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="exportField" class="form-label">
                    Field of Study
                </label>

                <select name="field_id"
                        id="exportField"
                        class="form-select">

                    <option value="">All Fields</option>

                    <?php foreach ($exportFields as $field): ?>
                        <option value="<?= (int) $field['field_id'] ?>">
                            <?= e($field['field_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="exportType" class="form-label">
                    Scholarship Type
                </label>

                <select name="type"
                        id="exportType"
                        class="form-select">

                    <option value="">All Types</option>
                    <option value="National">National</option>
                    <option value="State/Local">State/Local</option>
                </select>
            </div>

            <div class="col-12">
                <button type="submit"
                        class="btn btn-primary">
                    Download CSV
                </button>
            </div>
        </form>
    </section>

    <section class="mb-5">
        <h2 class="h4" id="adminStateChartTitle">Scholarships by State</h2>

        <div style="height: 350px;">
            <p class="visually-hidden" id="adminStateChartData">
                <?php foreach ($stateCoverage as $state): ?>
                    <?= e($state['state_name']) ?>:
                    <?= (int) $state['scholarship_count'] ?> scholarships.
                <?php endforeach; ?>
            </p>
            <canvas id="adminStateChart" role="img"
                    aria-labelledby="adminStateChartTitle"
                    aria-describedby="adminStateChartData"></canvas>
        </div>
    </section>

    <section class="mb-5">
        <h2 class="h4" id="adminThemeChartTitle">
            National Scholarships by Theme
        </h2>
        <p class="text-muted">
            Scholarships without an assigned theme are grouped under
            No theme assigned.
        </p>

        <div style="height: 350px;">
            <p class="visually-hidden" id="adminThemeChartData">
                <?php foreach ($themeCoverage as $theme): ?>
                    <?= e($theme['theme_name']) ?>:
                    <?= (int) $theme['scholarship_count'] ?> scholarships.
                <?php endforeach; ?>
            </p>
            <canvas id="adminThemeChart" role="img"
                    aria-labelledby="adminThemeChartTitle"
                    aria-describedby="adminThemeChartData"></canvas>
        </div>
    </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Pass the database statistics from PHP to JavaScript as JSON.
const adminStateLabels = <?= json_encode($stateLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const adminStateCounts = <?= json_encode($stateCounts) ?>;

const adminThemeLabels = <?= json_encode($themeLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const adminThemeCounts = <?= json_encode($themeCounts) ?>;

// Create the state coverage chart.
new Chart(document.getElementById('adminStateChart'), {
    type: 'bar',
    data: {
        labels: adminStateLabels,
        datasets: [{
            label: 'Scholarships',
            data: adminStateCounts,
            backgroundColor: 'rgba(13, 110, 253, 0.7)'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: { precision: 0 }
            }
        }
    }
});

// Create the national theme chart.
new Chart(document.getElementById('adminThemeChart'), {
    type: 'bar',
    data: {
        labels: adminThemeLabels,
        datasets: [{
            label: 'Scholarships',
            data: adminThemeCounts,
            backgroundColor: 'rgba(25, 135, 84, 0.7)'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: { precision: 0 }
            }
        }
    }
});
</script>

<?php
require_once $projectRoot . '/includes/footer.php';
?>

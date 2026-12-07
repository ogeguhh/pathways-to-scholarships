<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Professional Scholarship Search
 *
 * Responsive scholarship search with advanced filters,
 * sorting, pagination, bookmarks, and AJAX integration.
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';

ensure_session();

$pageTitle = 'Scholarship Search | Pathways to Scholarships';

$scholarships = [];
$states = [];
$grades = [];
$fields = [];
$categories = [];
$errorMessage = '';

$pdo = null;
$totalResults = 0;
$totalPages = 1;
$page = 1;

// Read and validate primary search filters.

$stateId = filter_input(
    INPUT_GET,
    'state_id',
    FILTER_VALIDATE_INT
);

$gradeId = filter_input(
    INPUT_GET,
    'grade_id',
    FILTER_VALIDATE_INT
);

$fieldId = filter_input(
    INPUT_GET,
    'field_id',
    FILTER_VALIDATE_INT
);

$stateId = $stateId ?: null;
$gradeId = $gradeId ?: null;
$fieldId = $fieldId ?: null;

// Keyword search.

$rawKeyword = $_GET['keyword'] ?? '';

$keyword = is_string($rawKeyword)
    ? trim($rawKeyword)
    : '';

$keyword = mb_substr($keyword, 0, 150);

// Additional scholarship filters.

$categoryId = filter_input(
    INPUT_GET,
    'category_id',
    FILTER_VALIDATE_INT
);

$categoryId = $categoryId ?: null;

$awardMin = filter_input(
    INPUT_GET,
    'award_min',
    FILTER_VALIDATE_FLOAT
);

$awardMax = filter_input(
    INPUT_GET,
    'award_max',
    FILTER_VALIDATE_FLOAT
);

$awardMin = $awardMin !== false
    && $awardMin !== null
    && $awardMin >= 0
        ? $awardMin
        : null;

$awardMax = $awardMax !== false
    && $awardMax !== null
    && $awardMax >= 0
        ? $awardMax
        : null;

// Validate application deadline dates.

function validSearchDate(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $value
    );

    return $date && $date->format('Y-m-d') === $value
        ? $value
        : null;
}

$deadlineFrom = validSearchDate(
    $_GET['deadline_from'] ?? null
);

$deadlineTo = validSearchDate(
    $_GET['deadline_to'] ?? null
);

// Validate Yes/No/Unknown filters.

$yesNoFilters = [];

foreach (
    [
        'renewable',
        'essay_required',
        'financial_need_required'
    ] as $name
) {
    $value = $_GET[$name] ?? '';

    $yesNoFilters[$name] = is_string($value)
        && in_array(
            $value,
            ['Yes', 'No', 'Unknown'],
            true
        )
            ? $value
            : null;
}

$showExpired = ($_GET['show_expired'] ?? '') === '1';

// Whitelisted sorting options.

$sortOptions = [
    'deadline_asc' =>
        's.application_deadline IS NULL,
         s.application_deadline ASC,
         s.scholarship_id ASC',

    'deadline_desc' =>
        's.application_deadline IS NULL,
         s.application_deadline DESC,
         s.scholarship_id ASC',

    'name_asc' =>
        's.scholarship_name ASC,
         s.scholarship_id ASC',

    'name_desc' =>
        's.scholarship_name DESC,
         s.scholarship_id ASC',

    'award_desc' =>
        's.award_amount_max IS NULL,
         s.award_amount_max DESC,
         s.scholarship_id ASC',

    'award_asc' =>
        's.award_amount_max IS NULL,
         s.award_amount_max ASC,
         s.scholarship_id ASC'
];

$sort = $_GET['sort'] ?? 'deadline_asc';

if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = 'deadline_asc';
}

$sortLabels = [
    'deadline_asc' => 'Deadline: Soonest First',
    'deadline_desc' => 'Deadline: Latest First',
    'name_asc' => 'Scholarship Name: A-Z',
    'name_desc' => 'Scholarship Name: Z-A',
    'award_desc' => 'Award: Highest First',
    'award_asc' => 'Award: Lowest First'
];

try {

    $pdo = getDBConnection();

    // Log submitted searches for administrator statistics.

    if (($_GET['search'] ?? '') === '1') {

        $searchKey = hash(
            'sha256',
            json_encode([
                $stateId,
                $gradeId,
                $fieldId,
                $keyword
            ])
        );

        if (
            ($_SESSION['last_logged_search'] ?? '')
            !== $searchKey
        ) {

            $logStmt = $pdo->prepare(
                'INSERT INTO search_log
                    (state_filter, grade_filter, field_filter)
                 VALUES (?, ?, ?)'
            );

            $logStmt->execute([
                $stateId !== null
                    ? (string) $stateId
                    : null,

                $gradeId !== null
                    ? (string) $gradeId
                    : null,

                $fieldId !== null
                    ? (string) $fieldId
                    : null
            ]);

            $_SESSION['last_logged_search'] = $searchKey;
        }
    }

    // Load search filter options.

    $states = $pdo->query(
        'SELECT state_id, state_name
         FROM states
         ORDER BY state_name'
    )->fetchAll();

    $grades = $pdo->query(
        'SELECT grade_id, grade_number
         FROM grade_levels
         ORDER BY grade_number'
    )->fetchAll();

    $fields = $pdo->query(
        'SELECT field_id, field_name
         FROM fields_of_study
         ORDER BY field_name'
    )->fetchAll();

    $categories = $pdo->query(
        'SELECT category_id, category_name
         FROM categories
         ORDER BY category_name'
    )->fetchAll();

    // Base scholarship search query.

    $sql = '
        SELECT
            s.scholarship_id,
            s.scholarship_name,
            s.official_url,
            s.national_or_state_local,
            s.award_amount_max,
            s.application_deadline,
            s.notes,
            p.provider_name,
            st.state_name

        FROM scholarships s

        JOIN providers p
          ON p.provider_id = s.provider_id

        LEFT JOIN states st
          ON st.state_id = s.state_id

        WHERE s.status = :status
    ';

    // Hide expired scholarships unless requested.

    if (!$showExpired) {
        $sql .= '
            AND (
                s.application_deadline IS NULL
                OR s.application_deadline >= CURRENT_DATE()
            )
        ';
    }

    $parameters = [
        ':status' => 'active'
    ];

    // Include national scholarships in state searches.

    if ($stateId !== null) {

        $sql .= '
            AND (
                s.state_id = :state_id
                OR s.national_or_state_local = "National"
            )
        ';

        $parameters[':state_id'] = $stateId;
    }

    // Grade level filter.

    if ($gradeId !== null) {

        $sql .= '
            AND EXISTS (
                SELECT 1
                FROM scholarship_grades sg
                WHERE sg.scholarship_id = s.scholarship_id
                  AND sg.grade_id = :grade_id
            )
        ';

        $parameters[':grade_id'] = $gradeId;
    }

    // Field of study filter.

    if ($fieldId !== null) {

        $sql .= '
            AND EXISTS (
                SELECT 1
                FROM scholarship_fields sf
                WHERE sf.scholarship_id = s.scholarship_id
                  AND sf.field_id = :field_id
            )
        ';

        $parameters[':field_id'] = $fieldId;
    }

    // Award range filters.

    if ($awardMin !== null) {

        $sql .= '
            AND s.award_amount_max >= :award_min
        ';

        $parameters[':award_min'] = $awardMin;
    }

    if ($awardMax !== null) {

        $sql .= '
            AND s.award_amount_min <= :award_max
        ';

        $parameters[':award_max'] = $awardMax;
    }

    // Application deadline filters.

    if ($deadlineFrom !== null) {

        $sql .= '
            AND s.application_deadline >= :deadline_from
        ';

        $parameters[':deadline_from'] = $deadlineFrom;
    }

    if ($deadlineTo !== null) {

        $sql .= '
            AND s.application_deadline <= :deadline_to
        ';

        $parameters[':deadline_to'] = $deadlineTo;
    }

    // Scholarship category filter.

    if ($categoryId !== null) {

        $sql .= '
            AND EXISTS (
                SELECT 1
                FROM scholarship_categories sc
                WHERE sc.scholarship_id = s.scholarship_id
                  AND sc.category_id = :category_id
            )
        ';

        $parameters[':category_id'] = $categoryId;
    }

    // Apply validated Yes/No/Unknown filters.

    foreach ($yesNoFilters as $column => $value) {

        if ($value !== null) {

            $parameter = ':' . $column;

            $sql .= " AND s.$column = $parameter";

            $parameters[$parameter] = $value;
        }
    }

    // Search scholarship names, providers, and notes.

    if ($keyword !== '') {

        $sql .= '
            AND (
                s.scholarship_name LIKE :keyword_name
                OR p.provider_name LIKE :keyword_provider
                OR s.notes LIKE :keyword_notes
            )
        ';

        $searchTerm = '%' . $keyword . '%';

        $parameters[':keyword_name'] = $searchTerm;
        $parameters[':keyword_provider'] = $searchTerm;
        $parameters[':keyword_notes'] = $searchTerm;
    }

    // Count matching scholarships.

    $countSql = '
        SELECT COUNT(*)
        FROM (' . $sql . ') AS matches
    ';

    $countStmt = $pdo->prepare($countSql);

    $countStmt->execute($parameters);

    $totalResults = (int) $countStmt->fetchColumn();

    // Pagination.

    $perPage = 10;

    $totalPages = max(
        1,
        (int) ceil($totalResults / $perPage)
    );

    $page = filter_input(
        INPUT_GET,
        'page',
        FILTER_VALIDATE_INT
    );

    $page = $page && $page > 0
        ? min($page, $totalPages)
        : 1;

    $offset = ($page - 1) * $perPage;

    $sql .= ' ORDER BY '
        . $sortOptions[$sort]
        . ' LIMIT :limit OFFSET :offset';

    $stmt = $pdo->prepare($sql);

    foreach ($parameters as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    $stmt->bindValue(
        ':limit',
        $perPage,
        PDO::PARAM_INT
    );

    $stmt->bindValue(
        ':offset',
        $offset,
        PDO::PARAM_INT
    );

    $stmt->execute();

    $scholarships = $stmt->fetchAll();

} catch (Throwable $error) {

    error_log(
        'Scholarship search failed: '
        . $error->getMessage()
    );

    $errorMessage =
        'Scholarships cannot be loaded right now.';
}

// Load existing bookmark functionality.

require_once $projectRoot . '/includes/saved_service.php';

$bookmarkData = null;

if ($pdo instanceof PDO && $errorMessage === '') {

    try {

        $bookmarkData = bookmarkContext($pdo);

    } catch (Throwable $error) {

        error_log(
            'Bookmark context failed: '
            . $error->getMessage()
        );
    }
}

// Shared page components.

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- =============================================
         PAGE HERO
         ============================================= -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">
                        Discover Your Opportunities
                    </div>

                    <h1 class="mb-3">
                        Find Scholarships
                    </h1>

                    <p class="mb-0">
                        Explore scholarship opportunities
                        that match your education,
                        interests, and academic goals.
                    </p>

                </div>

                <div class="col-lg-3 text-center
                            d-none d-lg-block"
                     aria-hidden="true">

                    <i class="bi bi-search"
                       style="
                           font-size: 6rem;
                           color: #99f6e4;
                       "></i>

                </div>

            </div>

        </div>

    </section>

    <div class="container py-5">

        <!-- =========================================
             SEARCH FILTERS
             ========================================= -->

        <section class="search-panel mb-5"
                 aria-labelledby="filter-heading">

            <div class="d-flex align-items-center
                        gap-3 mb-3">

                <div class="stat-icon mb-0">

                    <i class="bi bi-sliders fs-5"
                       aria-hidden="true"></i>

                </div>

                <div>

                    <h2 id="filter-heading"
                        class="h4 mb-1">

                        Refine Your Search

                    </h2>

                    <p class="text-muted mb-0">

                        Find opportunities that match
                        your preferences.

                    </p>

                </div>

            </div>

            <form action="/pages/scholarships.php"
                  method="get"
                  class="row g-3 mb-0">

                <input type="hidden"
                       name="search"
                       value="1">

                <!-- Keyword search -->

                <div class="col-12">

                    <label for="keyword"
                           class="form-label">

                        Keyword Search

                    </label>

                    <div class="input-group">

                        <span class="input-group-text bg-white">

                            <i class="bi bi-search"
                               aria-hidden="true"></i>

                        </span>

                        <input type="search"
                               id="keyword"
                               name="keyword"
                               class="form-control"
                               maxlength="150"
                               placeholder="Search scholarships or providers"
                               value="<?= e($keyword) ?>">

                    </div>

                </div>

                <!-- Primary search filters -->

                <div class="col-12 mt-4">

                    <h3 class="h6 fw-bold mb-0">

                        <i class="bi bi-mortarboard me-2"
                           aria-hidden="true"></i>

                        Education and Location

                    </h3>

                </div>

                <!-- State -->

                <div class="col-md-4">

                    <label for="state_id"
                           class="form-label">

                        <i class="bi bi-geo-alt me-1"
                           aria-hidden="true"></i>

                        State

                    </label>

                    <select name="state_id"
                            id="state_id"
                            class="form-select">

                        <option value="">
                            All States
                        </option>

                        <?php foreach ($states as $state): ?>

                            <option
                                value="<?= (int) $state['state_id'] ?>"
                                <?= $stateId === (int) $state['state_id']
                                    ? 'selected'
                                    : '' ?>>

                                <?= e($state['state_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Grade level -->

                <div class="col-md-4">

                    <label for="grade_id"
                           class="form-label">

                        <i class="bi bi-mortarboard me-1"
                           aria-hidden="true"></i>

                        Grade Level

                    </label>

                    <select name="grade_id"
                            id="grade_id"
                            class="form-select">

                        <option value="">
                            All Grades
                        </option>

                        <?php foreach ($grades as $grade): ?>

                            <option
                                value="<?= (int) $grade['grade_id'] ?>"
                                <?= $gradeId === (int) $grade['grade_id']
                                    ? 'selected'
                                    : '' ?>>

                                Grade <?= (int) $grade['grade_number'] ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Field of study -->

                <div class="col-md-4">

                    <label for="field_id"
                           class="form-label">

                        <i class="bi bi-book me-1"
                           aria-hidden="true"></i>

                        Field of Study

                    </label>

                    <select name="field_id"
                            id="field_id"
                            class="form-select">

                        <option value="">
                            All Fields
                        </option>

                        <?php foreach ($fields as $field): ?>

                            <option
                                value="<?= (int) $field['field_id'] ?>"
                                <?= $fieldId === (int) $field['field_id']
                                    ? 'selected'
                                    : '' ?>>

                                <?= e($field['field_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Scholarship category -->

                <div class="col-md-6">

                    <label for="category_id"
                           class="form-label">

                        Scholarship Category

                    </label>

                    <select name="category_id"
                            id="category_id"
                            class="form-select">

                        <option value="">
                            All Categories
                        </option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= (int) $category['category_id'] ?>"
                                <?= $categoryId === (int) $category['category_id']
                                    ? 'selected'
                                    : '' ?>>

                                <?= e($category['category_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Sort results -->

                <div class="col-md-6">

                    <label for="sort"
                           class="form-label">

                        <i class="bi bi-sort-down me-1"
                           aria-hidden="true"></i>

                        Sort By

                    </label>

                    <select name="sort"
                            id="sort"
                            class="form-select">

                        <?php foreach ($sortLabels as $value => $label): ?>

                            <option
                                value="<?= e($value) ?>"
                                <?= $sort === $value
                                    ? 'selected'
                                    : '' ?>>

                                <?= e($label) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Award and deadline filters -->

                <div class="col-12">

                    <hr class="my-2">

                    <h3 class="h6 fw-bold mb-0">

                        <i class="bi bi-cash-stack me-2"
                           aria-hidden="true"></i>

                        Award Amount and Deadlines

                    </h3>

                </div>

                <div class="col-md-6 col-xl-3">

                    <label for="award_min"
                           class="form-label">

                        Minimum Award ($)

                    </label>

                    <input type="number"
                           name="award_min"
                           id="award_min"
                           class="form-control"
                           min="0"
                           step="0.01"
                           placeholder="No minimum"
                           value="<?= e(
                               is_string($_GET['award_min'] ?? null)
                                   ? $_GET['award_min']
                                   : ''
                           ) ?>">

                </div>

                <div class="col-md-6 col-xl-3">

                    <label for="award_max"
                           class="form-label">

                        Maximum Award ($)

                    </label>

                    <input type="number"
                           name="award_max"
                           id="award_max"
                           class="form-control"
                           min="0"
                           step="0.01"
                           placeholder="No maximum"
                           value="<?= e(
                               is_string($_GET['award_max'] ?? null)
                                   ? $_GET['award_max']
                                   : ''
                           ) ?>">

                </div>

                <div class="col-md-6 col-xl-3">

                    <label for="deadline_from"
                           class="form-label">

                        Deadline From

                    </label>

                    <input type="date"
                           name="deadline_from"
                           id="deadline_from"
                           class="form-control"
                           value="<?= e(
                               is_string($_GET['deadline_from'] ?? null)
                                   ? $_GET['deadline_from']
                                   : ''
                           ) ?>">

                </div>

                <div class="col-md-6 col-xl-3">

                    <label for="deadline_to"
                           class="form-label">

                        Deadline To

                    </label>

                    <input type="date"
                           name="deadline_to"
                           id="deadline_to"
                           class="form-control"
                           value="<?= e(
                               is_string($_GET['deadline_to'] ?? null)
                                   ? $_GET['deadline_to']
                                   : ''
                           ) ?>">

                </div>

                <!-- Additional eligibility filters -->

                <div class="col-12">

                    <hr class="my-2">

                    <h3 class="h6 fw-bold mb-0">

                        <i class="bi bi-clipboard-check me-2"
                           aria-hidden="true"></i>

                        Additional Eligibility Criteria

                    </h3>

                </div>

                <?php

                $filterLabels = [
                    'renewable' => 'Renewable',
                    'essay_required' => 'Essay Required',
                    'financial_need_required' =>
                        'Financial Need Required'
                ];

                ?>

                <?php foreach ($filterLabels as $filterName => $filterLabel): ?>

                    <div class="col-md-4">

                        <label for="<?= e($filterName) ?>"
                               class="form-label">

                            <?= e($filterLabel) ?>

                        </label>

                        <select name="<?= e($filterName) ?>"
                                id="<?= e($filterName) ?>"
                                class="form-select">

                            <option value="">
                                Any
                            </option>

                            <?php foreach (['Yes', 'No', 'Unknown'] as $option): ?>

                                <option
                                    value="<?= e($option) ?>"
                                    <?= $yesNoFilters[$filterName] === $option
                                        ? 'selected'
                                        : '' ?>>

                                    <?= e($option) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                <?php endforeach; ?>

                <!-- Expired scholarships -->

                <div class="col-12 mt-4">

                    <div class="form-check">

                        <input type="checkbox"
                               name="show_expired"
                               id="show_expired"
                               value="1"
                               class="form-check-input"
                               <?= $showExpired
                                   ? 'checked'
                                   : '' ?>>

                        <label for="show_expired"
                               class="form-check-label">

                            Include Expired Scholarships

                        </label>

                    </div>

                </div>

                <!-- Search actions -->

                <div class="col-12">

                    <hr class="my-3">

                    <div class="d-flex flex-wrap gap-3">

                        <button type="submit"
                                class="btn btn-primary btn-lg">

                            <i class="bi bi-search me-2"
                               aria-hidden="true"></i>

                            Search Scholarships

                        </button>

                        <a href="/pages/scholarships.php"
                           class="btn btn-outline-secondary btn-lg">

                            <i class="bi bi-arrow-counterclockwise me-2"
                               aria-hidden="true"></i>

                            Clear Filters

                        </a>

                    </div>

                </div>

            </form>

        </section>


        <!-- =========================================
             SCHOLARSHIP RESULTS
             ========================================= -->

        <div id="scholarshipResults"
             aria-live="polite">

            <?php if ($errorMessage !== ''): ?>

                <div class="alert alert-danger"
                     role="alert">

                    <i class="bi bi-exclamation-circle me-2"
                       aria-hidden="true"></i>

                    <?= e($errorMessage) ?>

                </div>

            <?php else: ?>

                <!-- Results heading -->

                <div class="d-flex flex-wrap
                            align-items-center
                            justify-content-between
                            gap-3 mb-4">

                    <div>

                        <h2 class="h3 mb-1">

                            Scholarship Results

                        </h2>

                        <p class="text-muted mb-0">

                            <strong>
                                <?= number_format($totalResults) ?>
                            </strong>

                            scholarships found

                        </p>

                    </div>

                    <span class="badge bg-light
                                 text-dark border p-2">

                        Page <?= (int) $page ?>
                        of <?= (int) $totalPages ?>

                    </span>

                </div>

                <?php if ($scholarships === []): ?>

                    <!-- Empty results -->

                    <div class="card text-center">

                        <div class="card-body py-5">

                            <div class="stat-icon mx-auto">

                                <i class="bi bi-search fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h5 mb-3">

                                No Scholarships Found

                            </h3>

                            <p class="text-muted">

                                No scholarships match your
                                selected filters. Try adjusting
                                your search criteria.

                            </p>

                            <a href="/pages/scholarships.php"
                               class="btn btn-primary">

                                Clear Search Filters

                            </a>

                        </div>

                    </div>

                <?php else: ?>

                    <!-- =============================
                         MOBILE SCHOLARSHIP CARDS
                         ============================= -->

                    <div class="row g-4 d-lg-none">

                        <?php foreach ($scholarships as $scholarship): ?>

                            <div class="col-md-6">

                                <article class="card scholarship-card
                                                h-100 shadow-sm">

                                    <div class="card-body">

                                        <!-- Scholarship type -->

                                        <span class="badge rounded-pill
                                                     bg-light text-dark
                                                     border mb-3">

                                            <i class="bi bi-mortarboard me-1"
                                               aria-hidden="true"></i>

                                            <?= e(
                                                $scholarship[
                                                    'national_or_state_local'
                                                ]
                                            ) ?>

                                        </span>

                                        <!-- Scholarship title -->

                                        <h3 class="h5 card-title
                                                   fw-bold mb-2">

                                            <?= e(
                                                $scholarship[
                                                    'scholarship_name'
                                                ]
                                            ) ?>

                                        </h3>

                                        <!-- Provider -->

                                        <p class="text-muted small mb-3">

                                            <i class="bi bi-building me-1"
                                               aria-hidden="true"></i>

                                            <?= e(
                                                $scholarship[
                                                    'provider_name'
                                                ]
                                            ) ?>

                                        </p>

                                        <!-- Award amount -->

                                        <div class="bg-light
                                                    rounded-3
                                                    p-3 mb-3">

                                            <div class="small
                                                        text-muted mb-1">

                                                Maximum Award

                                            </div>

                                            <div class="scholarship-amount">

                                                <?php if (
                                                    $scholarship[
                                                        'award_amount_max'
                                                    ] !== null
                                                ): ?>

                                                    $<?= number_format(
                                                        (float) $scholarship[
                                                            'award_amount_max'
                                                        ],
                                                        2
                                                    ) ?>

                                                <?php else: ?>

                                                    Not specified

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                        <!-- Scholarship information -->

                                        <div class="scholarship-meta mb-3">

                                            <p class="mb-2">

                                                <i class="bi bi-geo-alt me-2"
                                                   aria-hidden="true"></i>

                                                <strong>State:</strong>

                                                <?= e(
                                                    $scholarship['state_name']
                                                    ?? 'Not specified'
                                                ) ?>

                                            </p>

                                            <p class="mb-2">

                                                <i class="bi bi-calendar-event me-2"
                                                   aria-hidden="true"></i>

                                                <strong>Deadline:</strong>

                                                <?= e(
                                                    $scholarship[
                                                        'application_deadline'
                                                    ]
                                                    ?? 'Not specified'
                                                ) ?>

                                            </p>

                                        </div>

                                        <?php if (
                                            !empty($scholarship['notes'])
                                        ): ?>

                                            <p class="text-muted small mb-0">

                                                <?= e(
                                                    $scholarship['notes']
                                                ) ?>

                                            </p>

                                        <?php endif; ?>

                                    </div>

                                    <!-- Scholarship actions -->

                                    <div class="card-footer bg-white
                                                d-flex flex-wrap gap-2">

                                        <a href="/pages/scholarship_detail.php?id=<?= (int) $scholarship['scholarship_id'] ?>"
                                           class="btn btn-primary">

                                            View Details

                                            <i class="bi bi-arrow-right ms-1"
                                               aria-hidden="true"></i>

                                        </a>

                                        <?php if (
                                            isSafeExternalUrl(
                                                $scholarship['official_url']
                                            )
                                        ): ?>

                                            <a href="<?= e(
                                                $scholarship['official_url']
                                            ) ?>"
                                               class="btn btn-outline-primary"
                                               target="_blank"
                                               rel="noopener noreferrer">

                                                Official Website

                                                <i class="bi bi-box-arrow-up-right ms-1"
                                                   aria-hidden="true"></i>

                                            </a>

                                        <?php else: ?>

                                            <span class="text-muted small">

                                                Official link unavailable

                                            </span>

                                        <?php endif; ?>

                                        <?php if ($bookmarkData !== null): ?>

                                            <?php renderBookmark(
                                                $bookmarkData,
                                                (int) $scholarship[
                                                    'scholarship_id'
                                                ]
                                            ); ?>

                                        <?php endif; ?>

                                    </div>

                                </article>

                            </div>

                        <?php endforeach; ?>

                    </div>


                    <!-- =============================
                         DESKTOP SCHOLARSHIP TABLE
                         ============================= -->

                    <div class="card shadow-sm
                                d-none d-lg-block">

                        <div class="table-responsive">

                            <table class="table table-hover
                                          align-middle mb-0">

                                <caption class="visually-hidden">

                                    Scholarship search results

                                </caption>

                                <thead class="table-light">

                                    <tr>

                                        <th scope="col">
                                            Scholarship
                                        </th>

                                        <th scope="col">
                                            Provider
                                        </th>

                                        <th scope="col">
                                            State
                                        </th>

                                        <th scope="col">
                                            Type
                                        </th>

                                        <th scope="col">
                                            Maximum Award
                                        </th>

                                        <th scope="col">
                                            Deadline
                                        </th>

                                        <th scope="col">
                                            Actions
                                        </th>

                                    </tr>

                                </thead>

                                <tbody>

                                    <?php foreach ($scholarships as $scholarship): ?>

                                        <tr>

                                            <!-- Scholarship name -->

                                            <td>

                                                <a href="/pages/scholarship_detail.php?id=<?= (int) $scholarship['scholarship_id'] ?>"
                                                   class="fw-bold
                                                          text-decoration-none">

                                                    <?= e(
                                                        $scholarship[
                                                            'scholarship_name'
                                                        ]
                                                    ) ?>

                                                </a>

                                            </td>

                                            <!-- Provider -->

                                            <td>

                                                <?= e(
                                                    $scholarship[
                                                        'provider_name'
                                                    ]
                                                ) ?>

                                            </td>

                                            <!-- State -->

                                            <td>

                                                <?= e(
                                                    $scholarship['state_name']
                                                    ?? 'Not specified'
                                                ) ?>

                                            </td>

                                            <!-- Scholarship type -->

                                            <td>

                                                <span class="badge
                                                             rounded-pill
                                                             bg-light
                                                             text-dark
                                                             border">

                                                    <?= e(
                                                        $scholarship[
                                                            'national_or_state_local'
                                                        ]
                                                    ) ?>

                                                </span>

                                            </td>

                                            <!-- Award -->

                                            <td>

                                                <?php if (
                                                    $scholarship[
                                                        'award_amount_max'
                                                    ] !== null
                                                ): ?>

                                                    <span class="fw-bold
                                                                 text-nowrap"
                                                          style="color: #0f766e;">

                                                        $<?= number_format(
                                                            (float) $scholarship[
                                                                'award_amount_max'
                                                            ],
                                                            2
                                                        ) ?>

                                                    </span>

                                                <?php else: ?>

                                                    <span class="text-muted small">

                                                        Not specified

                                                    </span>

                                                <?php endif; ?>

                                            </td>

                                            <!-- Deadline -->

                                            <td>

                                                <span class="text-nowrap">

                                                    <?= e(
                                                        $scholarship[
                                                            'application_deadline'
                                                        ]
                                                        ?? 'Not specified'
                                                    ) ?>

                                                </span>

                                            </td>

                                            <!-- Actions -->

                                            <td>

                                                <div class="d-flex
                                                            flex-column
                                                            gap-2">

                                                    <a href="/pages/scholarship_detail.php?id=<?= (int) $scholarship['scholarship_id'] ?>"
                                                       class="btn btn-sm
                                                              btn-primary">

                                                        View Details

                                                    </a>

                                                    <?php if (
                                                        isSafeExternalUrl(
                                                            $scholarship[
                                                                'official_url'
                                                            ]
                                                        )
                                                    ): ?>

                                                        <a href="<?= e(
                                                            $scholarship[
                                                                'official_url'
                                                            ]
                                                        ) ?>"
                                                           class="btn btn-sm
                                                                  btn-outline-primary"
                                                           target="_blank"
                                                           rel="noopener noreferrer">

                                                            Official Website

                                                            <i class="bi bi-box-arrow-up-right ms-1"
                                                               aria-hidden="true"></i>

                                                        </a>

                                                    <?php else: ?>

                                                        <span class="text-muted small">

                                                            Official link unavailable

                                                        </span>

                                                    <?php endif; ?>

                                                    <?php if ($bookmarkData !== null): ?>

                                                        <?php renderBookmark(
                                                            $bookmarkData,
                                                            (int) $scholarship[
                                                                'scholarship_id'
                                                            ]
                                                        ); ?>

                                                    <?php endif; ?>

                                                </div>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>

                <?php endif; ?>

            <?php endif; ?>


            <!-- =====================================
                 PAGINATION
                 ===================================== -->

            <?php if (
                $errorMessage === ''
                && $totalPages > 1
            ): ?>

                <nav aria-label="Scholarship result pages"
                     class="mt-5">

                    <ul class="pagination
                               justify-content-center
                               flex-wrap">

                        <?php for (
                            $number = 1;
                            $number <= $totalPages;
                            $number++
                        ): ?>

                            <?php

                            $query = $_GET;

                            unset($query['search']);

                            $query['page'] = $number;

                            $url = '/pages/scholarships.php?'
                                . http_build_query($query);

                            ?>

                            <li class="page-item <?= $number === $page
                                ? 'active'
                                : '' ?>">

                                <a class="page-link"
                                   href="<?= e($url) ?>"
                                   <?= $number === $page
                                       ? 'aria-current="page"'
                                       : '' ?>>

                                    <?= $number ?>

                                </a>

                            </li>

                        <?php endfor; ?>

                    </ul>

                </nav>

                <p class="text-center text-muted small">

                    Showing page <?= (int) $page ?>
                    of <?= (int) $totalPages ?>

                </p>

            <?php endif; ?>

        </div>

    </div>

</main>

<!-- Existing AJAX search and bookmark scripts -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="/assets/js/scholarship_search.js"></script>

<script src="/assets/js/scholarship_bookmarks.js"></script>

<?php

require_once $projectRoot . '/includes/footer.php';

?>

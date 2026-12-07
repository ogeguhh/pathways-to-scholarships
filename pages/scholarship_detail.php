<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Professional Scholarship Details
 *
 * Displays active scholarship information,
 * award amounts, deadlines, eligibility,
 * and scholarship bookmark functionality.
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';

// Validate scholarship ID.

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid scholarship ID.');
}

// Establish database connection.

$pdo = getDBConnection();

// Only active scholarships are publicly visible.

$stmt = $pdo->prepare(
    'SELECT
        s.*,
        p.provider_name,
        st.state_name,
        nt.theme_name

     FROM scholarships s

     JOIN providers p
       ON p.provider_id = s.provider_id

     LEFT JOIN states st
       ON st.state_id = s.state_id

     LEFT JOIN national_themes nt
       ON nt.theme_id = s.theme_id

     WHERE s.scholarship_id = ?
       AND s.status = ?'
);

$stmt->execute([
    $id,
    'active'
]);

$scholarship = $stmt->fetch();

if (!$scholarship) {
    http_response_code(404);
    exit('Scholarship not found.');
}

// Load related eligibility information.

$relationships = [

    'grades' => '
        SELECT g.grade_number
        FROM scholarship_grades sg
        JOIN grade_levels g
          ON g.grade_id = sg.grade_id
        WHERE sg.scholarship_id = ?
        ORDER BY g.grade_number
    ',

    'categories' => '
        SELECT c.category_name
        FROM scholarship_categories sc
        JOIN categories c
          ON c.category_id = sc.category_id
        WHERE sc.scholarship_id = ?
        ORDER BY c.category_name
    ',

    'fields' => '
        SELECT f.field_name
        FROM scholarship_fields sf
        JOIN fields_of_study f
          ON f.field_id = sf.field_id
        WHERE sf.scholarship_id = ?
        ORDER BY f.field_name
    '
];

$related = [];

foreach ($relationships as $key => $sql) {

    $stmt = $pdo->prepare($sql);

    $stmt->execute([$id]);

    $related[$key] = $stmt->fetchAll(
        PDO::FETCH_COLUMN
    );
}

// Safely display database values.

function detailValue(mixed $value): string
{
    return $value === null || $value === ''
        ? 'Not specified'
        : e((string) $value);
}

// Format scholarship award amounts.

function detailAward(mixed $value): string
{
    if (
        $value === null
        || $value === ''
        || !is_numeric($value)
    ) {
        return 'Not specified';
    }

    return '$' . number_format(
        (float) $value,
        2
    );
}

// Format scholarship dates.

function detailDate(mixed $value): string
{
    if (
        $value === null
        || $value === ''
    ) {
        return 'Not specified';
    }

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        (string) $value
    );

    if (
        !$date
        || $date->format('Y-m-d') !== (string) $value
    ) {
        return detailValue($value);
    }

    return e($date->format('F j, Y'));
}

// Scholarship application information.

$url = $scholarship['official_url'] ?? '';

$hasOfficialUrl = isSafeExternalUrl($url);

$deadline = $scholarship['application_deadline'];

$isExpired = !empty($deadline)
    && $deadline < date('Y-m-d');

// Scholarship information table.

$details = [

    'Scholarship Type' =>
        $scholarship['national_or_state_local'],

    'State' =>
        $scholarship['state_name'],

    'National Theme' =>
        $scholarship['theme_name'],

    'School Level' =>
        $scholarship['school_level'],

    'Minimum Award' =>
        detailAward($scholarship['award_amount_min']),

    'Maximum Award' =>
        detailAward($scholarship['award_amount_max']),

    'Renewable' =>
        $scholarship['renewable'],

    'Application Deadline' =>
        $scholarship['application_deadline'],

    'Rolling Deadline' =>
        $scholarship['rolling_deadline'] === null
            ? 'Not specified'
            : (
                (int) $scholarship['rolling_deadline'] === 1
                    ? 'Yes'
                    : 'No'
            ),

    'Verification Date' =>
        $scholarship['verification_date'],

    'Minimum GPA' =>
        $scholarship['minimum_gpa'],

    'Residency Requirement' =>
        $scholarship['residency_requirement'],

    'Application Method' =>
        $scholarship['application_method']
];

// Existing bookmark functionality.

require_once $projectRoot . '/includes/saved_service.php';

$bookmarkData = bookmarkContext($pdo);

// Browser page title.

$pageTitle = $scholarship['scholarship_name']
    . ' | Pathways to Scholarships';

// Shared page components.

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- =============================================
         SCHOLARSHIP HERO
         ============================================= -->

    <section class="hero-section">

        <div class="container">

            <!-- Return to scholarship search -->

            <div class="mb-4">

                <a href="/pages/scholarships.php"
                   class="text-white text-decoration-none">

                    <i class="bi bi-arrow-left me-2"
                       aria-hidden="true"></i>

                    Back to Search

                </a>

            </div>

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <!-- Scholarship type -->

                    <div class="hero-eyebrow mb-3">

                        <i class="bi bi-mortarboard me-2"
                           aria-hidden="true"></i>

                        <?= detailValue(
                            $scholarship['national_or_state_local']
                        ) ?>

                        Scholarship

                    </div>

                    <!-- Scholarship title -->

                    <h1 class="mb-3 text-break">

                        <?= e(
                            $scholarship['scholarship_name']
                        ) ?>

                    </h1>

                    <!-- Scholarship provider -->

                    <p class="mb-4">

                        <i class="bi bi-building me-2"
                           aria-hidden="true"></i>

                        <?= e(
                            $scholarship['provider_name']
                        ) ?>

                    </p>

                    <!-- Official application website -->

                    <?php if ($hasOfficialUrl): ?>

                        <a href="<?= e($url) ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-success btn-lg">

                            Official Scholarship Website

                            <i class="bi bi-box-arrow-up-right ms-2"
                               aria-hidden="true"></i>

                        </a>

                    <?php else: ?>

                        <p class="text-white mb-0">

                            Official website unavailable.

                        </p>

                    <?php endif; ?>

                </div>

                <!-- Decorative illustration -->

                <div class="col-lg-3 text-center
                            d-none d-lg-block"
                     aria-hidden="true">

                    <i class="bi bi-mortarboard"
                       style="
                           font-size: 7rem;
                           color: #99f6e4;
                       "></i>

                </div>

            </div>

        </div>

    </section>


    <div class="container py-5">

        <!-- =========================================
             EXPIRED SCHOLARSHIP NOTICE
             ========================================= -->

        <?php if ($isExpired): ?>

            <div class="alert alert-warning mb-4"
                 role="alert">

                <i class="bi bi-exclamation-triangle me-2"
                   aria-hidden="true"></i>

                <strong>Application deadline has passed.</strong>

                Visit the official scholarship website
                to check for updated application dates.

            </div>

        <?php endif; ?>


        <!-- =========================================
             SCHOLARSHIP SUMMARY CARDS
             ========================================= -->

        <section class="mb-5"
                 aria-label="Scholarship summary">

            <div class="row g-4">

                <!-- Maximum award -->

                <div class="col-md-4">

                    <div class="stat-card h-100">

                        <div class="stat-icon">

                            <i class="bi bi-cash-stack fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <div class="stat-label mb-2">

                            Maximum Award

                        </div>

                        <div class="h3 fw-bold mb-2"
                             style="color: #0f766e;">

                            <?= detailAward(
                                $scholarship['award_amount_max']
                            ) ?>

                        </div>

                        <p class="text-muted small mb-0">

                            Reported maximum scholarship value

                        </p>

                    </div>

                </div>

                <!-- Application deadline -->

                <div class="col-md-4">

                    <div class="stat-card h-100">

                        <div class="stat-icon">

                            <i class="bi bi-calendar-event fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <div class="stat-label mb-2">

                            Application Deadline

                        </div>

                        <div class="h4 fw-bold mb-2">

                            <?= detailDate($deadline) ?>

                        </div>

                        <?php if ($isExpired): ?>

                            <span class="badge bg-warning text-dark">

                                Deadline Passed

                            </span>

                        <?php else: ?>

                            <p class="text-muted small mb-0">

                                Confirm dates with the provider

                            </p>

                        <?php endif; ?>

                    </div>

                </div>

                <!-- Renewable status -->

                <div class="col-md-4">

                    <div class="stat-card h-100">

                        <div class="stat-icon">

                            <i class="bi bi-arrow-repeat fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <div class="stat-label mb-2">

                            Renewable Scholarship

                        </div>

                        <div class="h3 fw-bold mb-2">

                            <?= detailValue(
                                $scholarship['renewable']
                            ) ?>

                        </div>

                        <p class="text-muted small mb-0">

                            Renewal availability

                        </p>

                    </div>

                </div>

            </div>

        </section>


        <!-- =========================================
             MAIN SCHOLARSHIP CONTENT
             ========================================= -->

        <div class="row g-4">

            <!-- Main information column -->

            <div class="col-lg-8">

                <!-- Scholarship information -->

                <section class="card mb-4"
                         aria-labelledby="information-heading">

                    <div class="card-body">

                        <div class="d-flex align-items-center
                                    gap-3 mb-4">

                            <div class="stat-icon mb-0">

                                <i class="bi bi-info-circle fs-5"
                                   aria-hidden="true"></i>

                            </div>

                            <h2 id="information-heading"
                                class="h4 mb-0">

                                Scholarship Information

                            </h2>

                        </div>

                        <div class="table-responsive">

                            <table class="table
                                          table-hover
                                          align-middle
                                          mb-0">

                                <caption class="visually-hidden">

                                    Detailed scholarship information

                                </caption>

                                <tbody>

                                    <?php foreach ($details as $label => $value): ?>

                                        <tr>

                                            <th scope="row"
                                                class="fw-semibold"
                                                style="width: 42%;">

                                                <?= e($label) ?>

                                            </th>

                                            <td class="text-break">

                                                <?php if (
                                                    in_array(
                                                        $label,
                                                        [
                                                            'Application Deadline',
                                                            'Verification Date'
                                                        ],
                                                        true
                                                    )
                                                ): ?>

                                                    <?= detailDate($value) ?>

                                                <?php else: ?>

                                                    <?= detailValue($value) ?>

                                                <?php endif; ?>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    </div>

                </section>


                <!-- =================================
                     ELIGIBILITY REQUIREMENTS
                     ================================= -->

                <section class="card mb-4"
                         aria-labelledby="eligibility-heading">

                    <div class="card-body">

                        <div class="d-flex align-items-center
                                    gap-3 mb-4">

                            <div class="stat-icon mb-0">

                                <i class="bi bi-clipboard-check fs-5"
                                   aria-hidden="true"></i>

                            </div>

                            <h2 id="eligibility-heading"
                                class="h4 mb-0">

                                Eligibility Requirements

                            </h2>

                        </div>

                        <!-- Eligible grades -->

                        <div class="mb-4">

                            <h3 class="h6 fw-bold mb-3">

                                <i class="bi bi-mortarboard me-2"
                                   aria-hidden="true"></i>

                                Eligible Grades

                            </h3>

                            <?php if (!empty($related['grades'])): ?>

                                <div class="d-flex flex-wrap gap-2">

                                    <?php foreach ($related['grades'] as $grade): ?>

                                        <span class="badge
                                                     bg-light
                                                     text-dark
                                                     border
                                                     rounded-pill
                                                     px-3 py-2">

                                            Grade <?= e((string) $grade) ?>

                                        </span>

                                    <?php endforeach; ?>

                                </div>

                            <?php else: ?>

                                <p class="text-muted mb-0">

                                    Not specified

                                </p>

                            <?php endif; ?>

                        </div>

                        <hr>

                        <!-- Scholarship categories -->

                        <div class="my-4">

                            <h3 class="h6 fw-bold mb-3">

                                <i class="bi bi-tags me-2"
                                   aria-hidden="true"></i>

                                Scholarship Categories

                            </h3>

                            <?php if (!empty($related['categories'])): ?>

                                <div class="d-flex flex-wrap gap-2">

                                    <?php foreach ($related['categories'] as $category): ?>

                                        <span class="badge
                                                     bg-light
                                                     text-dark
                                                     border
                                                     rounded-pill
                                                     px-3 py-2">

                                            <?= e($category) ?>

                                        </span>

                                    <?php endforeach; ?>

                                </div>

                            <?php else: ?>

                                <p class="text-muted mb-0">

                                    Not specified

                                </p>

                            <?php endif; ?>

                        </div>

                        <hr>

                        <!-- Fields of study -->

                        <div class="mt-4">

                            <h3 class="h6 fw-bold mb-3">

                                <i class="bi bi-book me-2"
                                   aria-hidden="true"></i>

                                Fields of Study

                            </h3>

                            <?php if (!empty($related['fields'])): ?>

                                <div class="d-flex flex-wrap gap-2">

                                    <?php foreach ($related['fields'] as $field): ?>

                                        <span class="badge
                                                     bg-light
                                                     text-dark
                                                     border
                                                     rounded-pill
                                                     px-3 py-2">

                                            <?= e($field) ?>

                                        </span>

                                    <?php endforeach; ?>

                                </div>

                            <?php else: ?>

                                <p class="text-muted mb-0">

                                    Not specified

                                </p>

                            <?php endif; ?>

                        </div>

                    </div>

                </section>


                <!-- Other eligibility requirements -->

                <?php if (
                    !empty($scholarship['other_eligibility'])
                ): ?>

                    <section class="card mb-4"
                             aria-labelledby="other-eligibility-heading">

                        <div class="card-body">

                            <h2 id="other-eligibility-heading"
                                class="h5 mb-3">

                                <i class="bi bi-list-check me-2"
                                   aria-hidden="true"></i>

                                Other Eligibility Requirements

                            </h2>

                            <p class="mb-0 text-break">

                                <?= nl2br(
                                    e(
                                        $scholarship['other_eligibility']
                                    )
                                ) ?>

                            </p>

                        </div>

                    </section>

                <?php endif; ?>


                <!-- Additional scholarship notes -->

                <?php if (!empty($scholarship['notes'])): ?>

                    <section class="card mb-4"
                             aria-labelledby="notes-heading">

                        <div class="card-body">

                            <h2 id="notes-heading"
                                class="h5 mb-3">

                                <i class="bi bi-journal-text me-2"
                                   aria-hidden="true"></i>

                                Additional Notes

                            </h2>

                            <p class="mb-0 text-break">

                                <?= nl2br(
                                    e($scholarship['notes'])
                                ) ?>

                            </p>

                        </div>

                    </section>

                <?php endif; ?>

            </div>


            <!-- =====================================
                 SCHOLARSHIP ACTIONS SIDEBAR
                 ===================================== -->

            <aside class="col-lg-4"
                   aria-label="Scholarship actions">

                <!-- Application card -->

                <section class="card mb-4">

                    <div class="card-body">

                        <div class="stat-icon">

                            <i class="bi bi-box-arrow-up-right fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">

                            Interested in This Scholarship?

                        </h2>

                        <p class="text-muted">

                            Visit the official scholarship
                            website to review application
                            instructions, eligibility requirements,
                            and submission deadlines.

                        </p>

                        <?php if ($hasOfficialUrl): ?>

                            <div class="d-grid">

                                <a href="<?= e($url) ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="btn btn-success">

                                    Visit Official Website

                                    <i class="bi bi-box-arrow-up-right ms-1"
                                       aria-hidden="true"></i>

                                </a>

                            </div>

                        <?php else: ?>

                            <div class="alert alert-secondary mb-0">

                                Official application link unavailable.

                            </div>

                        <?php endif; ?>

                    </div>

                </section>


                <!-- Bookmark card -->

                <section class="card mb-4">

                    <div class="card-body">

                        <div class="stat-icon">

                            <i class="bi bi-bookmark fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">

                            Save This Opportunity

                        </h2>

                        <p class="text-muted">

                            Keep track of scholarship opportunities
                            and return to them when you are ready
                            to apply.

                        </p>

                        <div class="d-grid gap-2">

                            <?php renderBookmark(
                                $bookmarkData,
                                (int) $id
                            ); ?>

                        </div>

                    </div>

                </section>


                <!-- Important information -->

                <section class="card mb-4">

                    <div class="card-body">

                        <h2 class="h6 fw-bold mb-3">

                            <i class="bi bi-shield-check me-2"
                               aria-hidden="true"></i>

                            Important Information

                        </h2>

                        <p class="small text-muted mb-3">

                            Scholarship information may change.
                            Always confirm award amounts,
                            application deadlines, and eligibility
                            requirements with the official provider.

                        </p>

                        <p class="small text-muted mb-0">

                            Last verified:

                            <strong>

                                <?= detailDate(
                                    $scholarship['verification_date']
                                ) ?>

                            </strong>

                        </p>

                    </div>

                </section>


                <!-- Return to scholarship search -->

                <div class="d-grid">

                    <a href="/pages/scholarships.php"
                       class="btn btn-outline-primary">

                        <i class="bi bi-arrow-left me-2"
                           aria-hidden="true"></i>

                        Browse More Scholarships

                    </a>

                </div>

            </aside>

        </div>

    </div>

</main>

<!-- Existing bookmark JavaScript -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="/assets/js/scholarship_bookmarks.js"></script>

<?php

require_once $projectRoot . '/includes/footer.php';

?>

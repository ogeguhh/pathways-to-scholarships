<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Administrative Scholarship Details
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/config.php';

require_role('Administrator');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid scholarship ID.');
}

$pdo = getDBConnection();

// Retrieve scholarship information.

$stmt = $pdo->prepare(
    'SELECT
        s.*,
        p.provider_name,
        pt.type_name AS provider_type,
        st.state_name,
        nt.theme_name
     FROM scholarships s
     JOIN providers p
       ON p.provider_id = s.provider_id
     JOIN provider_types pt
       ON pt.provider_type_id = p.provider_type_id
     LEFT JOIN states st
       ON st.state_id = s.state_id
     LEFT JOIN national_themes nt
       ON nt.theme_id = s.theme_id
     WHERE s.scholarship_id = ?'
);

$stmt->execute([$id]);

$scholarship = $stmt->fetch();

if (!$scholarship) {
    http_response_code(404);
    exit('Scholarship not found.');
}

// Retrieve related eligibility information.

function scholarshipRelatedValues(
    PDO $pdo,
    int $id,
    string $sql
): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

$grades = scholarshipRelatedValues(
    $pdo,
    $id,
    'SELECT g.grade_number
     FROM scholarship_grades sg
     JOIN grade_levels g ON g.grade_id = sg.grade_id
     WHERE sg.scholarship_id = ?
     ORDER BY g.grade_number'
);

$categories = scholarshipRelatedValues(
    $pdo,
    $id,
    'SELECT c.category_name
     FROM scholarship_categories sc
     JOIN categories c ON c.category_id = sc.category_id
     WHERE sc.scholarship_id = ?
     ORDER BY c.category_name'
);

$fields = scholarshipRelatedValues(
    $pdo,
    $id,
    'SELECT f.field_name
     FROM scholarship_fields sf
     JOIN fields_of_study f ON f.field_id = sf.field_id
     WHERE sf.scholarship_id = ?
     ORDER BY f.field_name'
);

// Display missing information without inventing values.

function displayScholarshipValue(mixed $value): string
{
    if ($value === null || trim((string) $value) === '') {
        return '<span class="text-muted">Not provided</span>';
    }

    return nl2br(e((string) $value));
}

function displayScholarshipMoney(mixed $value): string
{
    if ($value === null || $value === '') {
        return 'Not provided';
    }

    return '$' . number_format((float) $value, 2);
}

// Prepare record information.

$isActive = $scholarship['status'] === 'active';

$isNational =
    $scholarship['national_or_state_local'] === 'National';

$officialUrl = (string) ($scholarship['official_url'] ?? '');

$hasSafeUrl = isSafeExternalUrl($officialUrl);

$qualityWarnings = [];

if (empty($scholarship['verification_date'])) {
    $qualityWarnings[] = 'Verification date is missing.';
}

if (empty($scholarship['contributing_student'])) {
    $qualityWarnings[] = 'Contributing student is not identified.';
}

if ($isNational && empty($scholarship['theme_name'])) {
    $qualityWarnings[] = 'National theme is not assigned.';
}

if (!$grades) {
    $qualityWarnings[] =
        'Eligible grade levels are missing. This may affect personalized matching.';
}

if (!$categories) {
    $qualityWarnings[] = 'Scholarship categories are missing.';
}

if (!$fields) {
    $qualityWarnings[] = 'Fields of study are missing.';
}

if (
    empty($scholarship['application_deadline']) &&
    (int) $scholarship['rolling_deadline'] !== 1
) {
    $qualityWarnings[] = 'Application deadline is not provided.';
}

if (!$hasSafeUrl) {
    $qualityWarnings[] =
        'Official scholarship URL is missing or unsupported.';
}

$sections = [

    'Basic Information' => [
        'icon' => 'bi-info-circle',
        'items' => [
            'Provider' => $scholarship['provider_name'],
            'Provider Type' => $scholarship['provider_type'],
            'Official URL' => $officialUrl,
            'Discovery Source' => $scholarship['discovery_source'],
            'National or State/Local' =>
                $scholarship['national_or_state_local'],
            'State' => $scholarship['state_name'],
            'National Theme' => $scholarship['theme_name'],
            'School Level' => $scholarship['school_level'],
            'Contributing Student' =>
                $scholarship['contributing_student'],
            'Import Batch' => $scholarship['import_batch_id']
        ]
    ],

    'Award Information' => [
        'icon' => 'bi-cash-stack',
        'items' => [
            'Minimum Award' => displayScholarshipMoney(
                $scholarship['award_amount_min']
            ),
            'Maximum Award' => displayScholarshipMoney(
                $scholarship['award_amount_max']
            ),
            'Number of Awards' =>
                $scholarship['number_of_awards'],
            'Renewable' => $scholarship['renewable'],
            'Maximum Potential Value' =>
                displayScholarshipMoney(
                    $scholarship['maximum_potential_value']
                )
        ]
    ],

    'Application Information' => [
        'icon' => 'bi-calendar-event',
        'items' => [
            'Application Open Date' =>
                $scholarship['application_open_date'],
            'Application Deadline' =>
                $scholarship['application_deadline'],
            'Rolling Deadline' =>
                (int) $scholarship['rolling_deadline'] === 1
                    ? 'Yes' : 'No',
            'Application Method' =>
                $scholarship['application_method'],
            'Verification Date' =>
                $scholarship['verification_date']
        ]
    ],

    'Eligibility Requirements' => [
        'icon' => 'bi-person-check',
        'items' => [
            'Residency Requirement' =>
                $scholarship['residency_requirement'],
            'Minimum GPA' => $scholarship['minimum_gpa'],
            'Financial Need Required' =>
                $scholarship['financial_need_required'],
            'Essay Required' =>
                $scholarship['essay_required'],
            'Recommendation Required' =>
                $scholarship['recommendation_required'],
            'Transcript/Test Required' =>
                $scholarship['transcript_test_required'],
            'Community Service Required' =>
                $scholarship['community_service_required'],
            'Leadership Required' =>
                $scholarship['leadership_required'],
            'Other Eligibility' =>
                $scholarship['other_eligibility']
        ]
    ],

    'Additional Information' => [
        'icon' => 'bi-file-earmark-text',
        'items' => [
            'Notes' => $scholarship['notes'],
            'Created At' => $scholarship['created_at'],
            'Updated At' => $scholarship['updated_at']
        ]
    ]
];

$pageTitle = 'View Scholarship | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Scholarship header -->

    <section class="hero-section">

        <div class="container">

            <div class="hero-eyebrow mb-3">
                Administration &bull; Scholarship Details
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3">

                <span class="badge bg-light text-dark">
                    Record #<?= $id ?>
                </span>

                <span class="badge <?= $isActive
                    ? 'bg-success'
                    : 'bg-secondary' ?>">

                    <?= e(ucfirst($scholarship['status'])) ?>

                </span>

                <span class="badge bg-light text-dark">

                    <?= e($scholarship['national_or_state_local']) ?>

                </span>

            </div>

            <h1 class="mb-3">

                <?= e($scholarship['scholarship_name']) ?>

            </h1>

            <p class="mb-4">

                <i class="bi bi-building me-2"
                   aria-hidden="true"></i>

                <?= e($scholarship['provider_name']) ?>

            </p>

            <div class="d-flex flex-wrap gap-2">

                <a href="/admin/scholarship_form.php?id=<?= $id ?>"
                   class="btn btn-light">

                    <i class="bi bi-pencil-square me-2"
                       aria-hidden="true"></i>

                    Edit Scholarship

                </a>

                <a href="/admin/scholarships.php"
                   class="btn btn-outline-light">

                    <i class="bi bi-arrow-left me-2"
                       aria-hidden="true"></i>

                    Master Scholarship List

                </a>

                <?php if ($hasSafeUrl): ?>

                    <a href="<?= e($officialUrl) ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-outline-light">

                        Official Website

                        <i class="bi bi-box-arrow-up-right ms-2"
                           aria-hidden="true"></i>

                    </a>

                <?php endif; ?>

            </div>

        </div>

    </section>

    <div class="container py-5">

        <!-- Record summary -->

        <section class="row g-3 mb-4"
                 aria-label="Scholarship overview">

            <div class="col-12 col-md-4">

                <div class="stat-card h-100">

                    <div class="stat-icon mb-3">

                        <i class="bi bi-cash-stack fs-4"
                           aria-hidden="true"></i>

                    </div>

                    <h2 class="stat-label">Maximum Award</h2>

                    <p class="fs-4 fw-bold mb-0">

                        <?= e(displayScholarshipMoney(
                            $scholarship['award_amount_max']
                        )) ?>

                    </p>

                </div>

            </div>

            <div class="col-12 col-md-4">

                <div class="stat-card h-100">

                    <div class="stat-icon mb-3">

                        <i class="bi bi-calendar-event fs-4"
                           aria-hidden="true"></i>

                    </div>

                    <h2 class="stat-label">Application Deadline</h2>

                    <p class="fs-4 fw-bold mb-0">

                        <?php if (!empty(
                            $scholarship['application_deadline']
                        )): ?>

                            <?= e($scholarship['application_deadline']) ?>

                        <?php elseif (
                            (int) $scholarship['rolling_deadline'] === 1
                        ): ?>

                            Rolling

                        <?php else: ?>

                            Not provided

                        <?php endif; ?>

                    </p>

                </div>

            </div>

            <div class="col-12 col-md-4">

                <div class="stat-card h-100">

                    <div class="stat-icon mb-3">

                        <i class="bi bi-shield-check fs-4"
                           aria-hidden="true"></i>

                    </div>

                    <h2 class="stat-label">Verification Date</h2>

                    <p class="fs-4 fw-bold mb-0">

                        <?= displayScholarshipValue(
                            $scholarship['verification_date']
                        ) ?>

                    </p>

                </div>

            </div>

        </section>

        <!-- Data quality review -->

        <?php if ($qualityWarnings): ?>

            <section class="alert alert-warning mb-4"
                     aria-labelledby="quality-heading">

                <h2 id="quality-heading" class="h5">

                    <i class="bi bi-exclamation-triangle me-2"
                       aria-hidden="true"></i>

                    Record Quality Review

                </h2>

                <p>
                    The following information may require
                    administrative review:
                </p>

                <ul class="mb-3">

                    <?php foreach ($qualityWarnings as $warning): ?>

                        <li><?= e($warning) ?></li>

                    <?php endforeach; ?>

                </ul>

                <p class="small mb-3">
                    Missing information does not necessarily make
                    a scholarship invalid. Confirm details with
                    the official provider before making corrections.
                </p>

                <a href="/admin/scholarship_form.php?id=<?= $id ?>"
                   class="btn btn-sm btn-outline-dark">

                    Review and Edit Record

                </a>

            </section>

        <?php endif; ?>

        <div class="row g-4">

            <!-- Main scholarship information -->

            <div class="col-12 col-xl-8">

                <?php foreach ($sections as $heading => $section): ?>

                    <section class="card mb-4">

                        <div class="card-header bg-white p-3">

                            <h2 class="h5 mb-0">

                                <i class="bi <?= e($section['icon']) ?> me-2"
                                   aria-hidden="true"></i>

                                <?= e($heading) ?>

                            </h2>

                        </div>

                        <div class="table-responsive">

                            <table class="table table-striped
                                          align-middle mb-0">

                                <caption class="visually-hidden">

                                    <?= e($heading) ?>

                                </caption>

                                <tbody>

                                    <?php foreach (
                                        $section['items'] as $label => $value
                                    ): ?>

                                        <tr>

                                            <th scope="row"
                                                style="width: 38%;">

                                                <?= e($label) ?>

                                            </th>

                                            <td class="text-break">

                                                <?php if (
                                                    $label === 'Official URL'
                                                    && $hasSafeUrl
                                                ): ?>

                                                    <a href="<?= e($officialUrl) ?>"
                                                       target="_blank"
                                                       rel="noopener noreferrer">

                                                        <?= e($officialUrl) ?>

                                                    </a>

                                                <?php else: ?>

                                                    <?= displayScholarshipValue(
                                                        $value
                                                    ) ?>

                                                <?php endif; ?>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    </section>

                <?php endforeach; ?>

            </div>

            <!-- Related eligibility information -->

            <aside class="col-12 col-xl-4">

                <section class="card mb-4">

                    <div class="card-header bg-white p-3">

                        <h2 class="h5 mb-0">

                            <i class="bi bi-mortarboard me-2"
                               aria-hidden="true"></i>

                            Related Eligibility

                        </h2>

                    </div>

                    <div class="card-body p-4">

                        <h3 class="h6 mb-3">
                            Eligible Grades
                        </h3>

                        <div class="d-flex flex-wrap gap-2 mb-4">

                            <?php if ($grades): ?>

                                <?php foreach ($grades as $grade): ?>

                                    <span class="badge bg-primary">

                                        Grade <?= e((string) $grade) ?>

                                    </span>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <span class="text-muted small">
                                    Not provided
                                </span>

                            <?php endif; ?>

                        </div>

                        <hr>

                        <h3 class="h6 mb-3">
                            Scholarship Categories
                        </h3>

                        <div class="d-flex flex-wrap gap-2 mb-4">

                            <?php if ($categories): ?>

                                <?php foreach ($categories as $category): ?>

                                    <span class="badge bg-light text-dark
                                                 border text-wrap text-start">

                                        <?= e($category) ?>

                                    </span>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <span class="text-muted small">
                                    Not provided
                                </span>

                            <?php endif; ?>

                        </div>

                        <hr>

                        <h3 class="h6 mb-3">
                            Fields of Study
                        </h3>

                        <div class="d-flex flex-wrap gap-2">

                            <?php if ($fields): ?>

                                <?php foreach ($fields as $field): ?>

                                    <span class="badge bg-light text-dark
                                                 border text-wrap text-start">

                                        <?= e($field) ?>

                                    </span>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <span class="text-muted small">
                                    Not provided
                                </span>

                            <?php endif; ?>

                        </div>

                    </div>

                </section>

                <!-- Administrative actions -->

                <section class="card mb-4">

                    <div class="card-body p-4">

                        <h2 class="h5 mb-3">
                            Record Management
                        </h2>

                        <p class="small text-muted">
                            Review scholarship details and maintain
                            accurate information for students and parents.
                        </p>

                        <div class="d-grid gap-2">

                            <a href="/admin/scholarship_form.php?id=<?= $id ?>"
                               class="btn btn-primary">

                                <i class="bi bi-pencil-square me-2"
                                   aria-hidden="true"></i>

                                Edit Scholarship

                            </a>

                            <?php if ($isActive): ?>

                                <a href="/pages/scholarship_detail.php?id=<?= $id ?>"
                                   class="btn btn-outline-primary">

                                    View Public Listing

                                </a>

                            <?php endif; ?>

                            <a href="/admin/data_quality.php"
                               class="btn btn-outline-secondary">

                                Data Quality Dashboard

                            </a>

                            <a href="/admin/scholarships.php"
                               class="btn btn-outline-secondary">

                                Back to Master List

                            </a>

                        </div>

                    </div>

                </section>

                <section class="card">

                    <div class="card-body p-4">

                        <h2 class="h5 mb-3">

                            <i class="bi bi-info-circle me-2"
                               aria-hidden="true"></i>

                            Verification Guidance

                        </h2>

                        <p class="small text-muted mb-0">

                            Always verify award amounts, deadlines,
                            eligibility requirements and application
                            instructions using the official scholarship
                            provider. Do not replace unknown information
                            with unverified estimates.

                        </p>

                    </div>

                </section>

            </aside>

        </div>

    </div>

</main>

<?php require_once $projectRoot . '/includes/footer.php'; ?>

<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Administrative Scholarship Create/Edit Form
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/config.php';

require_role('Administrator');

$pdo = getDBConnection();

// Determine whether this is a new or existing scholarship.

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (isset($_GET['id']) && (!$id || $id < 1)) {
    http_response_code(400);
    exit('Invalid scholarship ID.');
}

$isEditing = $id !== null && $id !== false;

// Load reference data.

$providers = $pdo->query(
    'SELECT provider_id, provider_name
     FROM providers ORDER BY provider_name'
)->fetchAll();

$states = $pdo->query(
    'SELECT state_id, state_name
     FROM states ORDER BY state_name'
)->fetchAll();

$themes = $pdo->query(
    'SELECT theme_id, theme_name
     FROM national_themes ORDER BY theme_name'
)->fetchAll();

$grades = $pdo->query(
    'SELECT grade_id, grade_number
     FROM grade_levels ORDER BY grade_number'
)->fetchAll();

$categories = $pdo->query(
    'SELECT category_id, category_name
     FROM categories ORDER BY category_name'
)->fetchAll();

$fields = $pdo->query(
    'SELECT field_id, field_name
     FROM fields_of_study ORDER BY field_name'
)->fetchAll();

// Default values for new scholarships.

$scholarship = [
    'scholarship_name' => '',
    'provider_id' => '',
    'official_url' => '',
    'discovery_source' => '',
    'national_or_state_local' => 'State/Local',
    'state_id' => '',
    'theme_id' => '',
    'school_level' => '',
    'award_amount_min' => '',
    'award_amount_max' => '',
    'number_of_awards' => '',
    'renewable' => 'Unknown',
    'maximum_potential_value' => '',
    'application_open_date' => '',
    'application_deadline' => '',
    'rolling_deadline' => 0,
    'residency_requirement' => '',
    'minimum_gpa' => '',
    'financial_need_required' => 'Unknown',
    'essay_required' => 'Unknown',
    'recommendation_required' => 'Unknown',
    'transcript_test_required' => 'Unknown',
    'community_service_required' => 'Unknown',
    'leadership_required' => 'Unknown',
    'other_eligibility' => '',
    'application_method' => '',
    'verification_date' => '',
    'notes' => '',
    'contributing_student' => '',
];

$selectedGrades = [];
$selectedCategories = [];
$selectedFields = [];

// Load existing scholarship information when editing.

if ($isEditing) {

    $stmt = $pdo->prepare(
        'SELECT * FROM scholarships WHERE scholarship_id = ?'
    );

    $stmt->execute([$id]);

    $existing = $stmt->fetch();

    if (!$existing) {
        http_response_code(404);
        exit('Scholarship not found.');
    }

    $scholarship = array_merge($scholarship, $existing);

    $relations = [
        'scholarship_grades' => ['grade_id', 'grades'],
        'scholarship_categories' => ['category_id', 'categories'],
        'scholarship_fields' => ['field_id', 'fields'],
    ];

    foreach ($relations as $table => [$column, $type]) {

        $stmt = $pdo->prepare(
            "SELECT `$column` FROM `$table` WHERE scholarship_id = ?"
        );

        $stmt->execute([$id]);

        $values = array_map(
            'intval',
            $stmt->fetchAll(PDO::FETCH_COLUMN)
        );

        if ($type === 'grades') {
            $selectedGrades = $values;
        } elseif ($type === 'categories') {
            $selectedCategories = $values;
        } else {
            $selectedFields = $values;
        }
    }
}

// Safely format existing values.

function formValue(array $data, string $field): string
{
    return e((string) ($data[$field] ?? ''));
}

// Reusable select field.

function formSelect(
    string $name,
    string $label,
    array $options,
    mixed $selected,
    bool $required = false
): void {

    echo '<div class="col-12 col-md-6">';

    echo '<label class="form-label fw-semibold" for="'
        . e($name) . '">'
        . e($label);

    if ($required) {
        echo ' <span class="text-danger" aria-hidden="true">*</span>';
    }

    echo '</label>';

    echo '<select class="form-select" id="' . e($name)
        . '" name="' . e($name) . '"'
        . ($required ? ' required' : '') . '>';

    echo '<option value="">Select an option</option>';

    foreach ($options as $value => $text) {

        $isSelected = (string) $selected === (string) $value;

        echo '<option value="' . e((string) $value) . '"'
            . ($isSelected ? ' selected' : '') . '>'
            . e((string) $text)
            . '</option>';
    }

    echo '</select></div>';
}

// Reusable input field.

function formInput(
    string $name,
    string $label,
    array $data,
    string $type = 'text',
    bool $required = false
): void {

    echo '<div class="col-12 col-md-6">';

    echo '<label class="form-label fw-semibold" for="'
        . e($name) . '">'
        . e($label);

    if ($required) {
        echo ' <span class="text-danger" aria-hidden="true">*</span>';
    }

    echo '</label>';

    echo '<input class="form-control" type="' . e($type)
        . '" id="' . e($name)
        . '" name="' . e($name)
        . '" value="' . formValue($data, $name) . '"'
        . ($type === 'number' ? ' step="0.01" min="0"' : '')
        . ($required ? ' required' : '') . '>';

    echo '</div>';
}

// Reusable textarea.

function formTextarea(
    string $name,
    string $label,
    array $data
): void {

    echo '<div class="col-12">';

    echo '<label class="form-label fw-semibold" for="'
        . e($name) . '">'
        . e($label)
        . '</label>';

    echo '<textarea class="form-control" rows="4" id="'
        . e($name)
        . '" name="' . e($name) . '">'
        . formValue($data, $name)
        . '</textarea>';

    echo '</div>';
}

function yesNoOptions(): array
{
    return [
        'Yes' => 'Yes',
        'No' => 'No',
        'Unknown' => 'Unknown',
    ];
}

$formHeading = $isEditing
    ? 'Edit Scholarship'
    : 'Create Scholarship';

$pageTitle = $formHeading . ' | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Page header -->

    <section class="hero-section">

        <div class="container">

            <div class="hero-eyebrow mb-3">
                Administration &bull; Scholarship Management
            </div>

            <?php if ($isEditing): ?>

                <span class="badge bg-light text-dark mb-3">
                    Scholarship #<?= (int) $id ?>
                </span>

            <?php endif; ?>

            <h1 class="mb-3">
                <?= e($formHeading) ?>
            </h1>

            <p class="mb-4">

                <?php if ($isEditing): ?>

                    Update scholarship details, application
                    requirements and eligibility information.

                <?php else: ?>

                    Add a new scholarship opportunity to the
                    nationwide scholarship database.

                <?php endif; ?>

            </p>

            <div class="d-flex flex-wrap gap-2">

                <a href="/admin/scholarships.php"
                   class="btn btn-outline-light">

                    <i class="bi bi-arrow-left me-2"
                       aria-hidden="true"></i>

                    Master Scholarship List

                </a>

                <?php if ($isEditing): ?>

                    <a href="/admin/scholarship_view.php?id=<?= (int) $id ?>"
                       class="btn btn-light">

                        <i class="bi bi-eye me-2"
                           aria-hidden="true"></i>

                        View Scholarship

                    </a>

                <?php endif; ?>

            </div>

        </div>

    </section>

    <div class="container py-5">

        <?php if ($isEditing): ?>

            <div class="card mb-4">

                <div class="card-body p-4">

                    <div class="d-flex align-items-center gap-3">

                        <div class="stat-icon">

                            <i class="bi bi-pencil-square fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <div>

                            <div class="small text-muted mb-1">
                                Currently editing
                            </div>

                            <h2 class="h5 mb-0">

                                <?= e($scholarship['scholarship_name']) ?>

                            </h2>

                        </div>

                    </div>

                </div>

            </div>

        <?php endif; ?>

        <div class="alert alert-info mb-4">

            <i class="bi bi-info-circle me-2"
               aria-hidden="true"></i>

            Fields marked with an asterisk (*) are required.
            Leave optional information blank or select Unknown
            when reliable information is unavailable.

        </div>

        <div class="row g-4">

            <!-- Main scholarship form -->

            <div class="col-12 col-xl-9">

                <form id="scholarshipForm"
                      action="/admin/scholarship_save.php"
                      method="post"
                      novalidate>

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e(csrf_token()) ?>">

                    <input type="hidden"
                           name="scholarship_id"
                           value="<?= $isEditing ? (int) $id : '' ?>">

                    <!-- Section 1: Basic Information -->

                    <section class="card mb-4"
                             id="basic-information"
                             aria-labelledby="basic-heading">

                        <div class="card-header bg-white p-4">

                            <h2 id="basic-heading" class="h5 mb-2">

                                <i class="bi bi-info-circle me-2"
                                   aria-hidden="true"></i>

                                1. Basic Information

                            </h2>

                            <p class="small text-muted mb-0">
                                Identify the scholarship, provider,
                                official website and geographic coverage.
                            </p>

                        </div>

                        <div class="card-body p-4">

                            <div class="row g-4">

                                <?php

                                formInput(
                                    'scholarship_name',
                                    'Scholarship Name',
                                    $scholarship,
                                    'text',
                                    true
                                );

                                formSelect(
                                    'provider_id',
                                    'Scholarship Provider',
                                    array_column(
                                        $providers,
                                        'provider_name',
                                        'provider_id'
                                    ),
                                    $scholarship['provider_id'],
                                    true
                                );

                                formInput(
                                    'official_url',
                                    'Official Scholarship URL',
                                    $scholarship,
                                    'url',
                                    true
                                );

                                formSelect(
                                    'national_or_state_local',
                                    'National or State/Local',
                                    [
                                        'National' => 'National',
                                        'State/Local' => 'State/Local'
                                    ],
                                    $scholarship['national_or_state_local'],
                                    true
                                );

                                formSelect(
                                    'state_id',
                                    'State',
                                    array_column(
                                        $states,
                                        'state_name',
                                        'state_id'
                                    ),
                                    $scholarship['state_id']
                                );

                                formSelect(
                                    'theme_id',
                                    'National Theme',
                                    array_column(
                                        $themes,
                                        'theme_name',
                                        'theme_id'
                                    ),
                                    $scholarship['theme_id']
                                );

                                formSelect(
                                    'school_level',
                                    'School Level',
                                    [
                                        'Middle School' => 'Middle School',
                                        'High School' => 'High School',
                                        'Both' => 'Both',
                                    ],
                                    $scholarship['school_level']
                                );

                                formInput(
                                    'contributing_student',
                                    'Contributing Student',
                                    $scholarship
                                );

                                formTextarea(
                                    'discovery_source',
                                    'Discovery Source',
                                    $scholarship
                                );

                                ?>

                            </div>

                            <div class="bg-light border rounded p-3 mt-4">

                                <p class="small mb-0">

                                    <i class="bi bi-lightbulb me-2"
                                       aria-hidden="true"></i>

                                    Use the official scholarship provider
                                    website. Assign the appropriate state
                                    or national theme when known.

                                </p>

                            </div>

                        </div>

                    </section>

                    <!-- Section 2: Award Information -->

                    <section class="card mb-4"
                             id="award-information"
                             aria-labelledby="award-heading">

                        <div class="card-header bg-white p-4">

                            <h2 id="award-heading" class="h5 mb-2">

                                <i class="bi bi-cash-stack me-2"
                                   aria-hidden="true"></i>

                                2. Award Information

                            </h2>

                            <p class="small text-muted mb-0">
                                Record financial award amounts,
                                availability and renewal opportunities.
                            </p>

                        </div>

                        <div class="card-body p-4">

                            <div class="row g-4">

                                <?php

                                formInput(
                                    'award_amount_min',
                                    'Minimum Award Amount ($)',
                                    $scholarship,
                                    'number'
                                );

                                formInput(
                                    'award_amount_max',
                                    'Maximum Award Amount ($)',
                                    $scholarship,
                                    'number'
                                );

                                formInput(
                                    'number_of_awards',
                                    'Number of Awards',
                                    $scholarship,
                                    'number'
                                );

                                formInput(
                                    'maximum_potential_value',
                                    'Maximum Potential Value ($)',
                                    $scholarship,
                                    'number'
                                );

                                formSelect(
                                    'renewable',
                                    'Renewable',
                                    yesNoOptions(),
                                    $scholarship['renewable'],
                                    true
                                );

                                ?>

                            </div>

                            <div class="bg-light border rounded p-3 mt-4">

                                <p class="small mb-0">

                                    <i class="bi bi-info-circle me-2"
                                       aria-hidden="true"></i>

                                    Enter monetary amounts without
                                    currency symbols or commas.
                                    Leave unknown amounts blank rather
                                    than entering an estimated value.

                                </p>

                            </div>

                        </div>

                    </section>

                    <!-- Section 3: Application Information -->

                    <section class="card mb-4"
                             id="application-information"
                             aria-labelledby="application-heading">

                        <div class="card-header bg-white p-4">

                            <h2 id="application-heading"
                                class="h5 mb-2">

                                <i class="bi bi-calendar-event me-2"
                                   aria-hidden="true"></i>

                                3. Application Information

                            </h2>

                            <p class="small text-muted mb-0">
                                Manage application dates,
                                submission methods and verification.
                            </p>

                        </div>

                        <div class="card-body p-4">

                            <div class="row g-4">

                                <?php

                                formInput(
                                    'application_open_date',
                                    'Application Open Date',
                                    $scholarship,
                                    'date'
                                );

                                formInput(
                                    'application_deadline',
                                    'Application Deadline',
                                    $scholarship,
                                    'date'
                                );

                                formSelect(
                                    'application_method',
                                    'Application Method',
                                    [
                                        'Online Form' => 'Online Form',
                                        'Email' => 'Email',
                                        'Mail' => 'Mail',
                                        'Other' => 'Other',
                                    ],
                                    $scholarship['application_method']
                                );

                                formInput(
                                    'verification_date',
                                    'Verification Date',
                                    $scholarship,
                                    'date'
                                );

                                ?>

                                <div class="col-12">

                                    <div class="border rounded bg-light p-3">

                                        <div class="form-check">

                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   id="rolling_deadline"
                                                   name="rolling_deadline"
                                                   value="1"
                                                   aria-describedby="rolling-help"
                                                   <?= (int) $scholarship['rolling_deadline'] === 1
                                                       ? 'checked' : '' ?>>

                                            <label class="form-check-label fw-semibold"
                                                   for="rolling_deadline">

                                                Rolling Deadline

                                            </label>

                                        </div>

                                        <p id="rolling-help"
                                           class="small text-muted mb-0 mt-2">

                                            Select this option when the
                                            provider confirms that applications
                                            are accepted on a rolling basis.

                                        </p>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </section>

                    <!-- Section 4: Eligibility Requirements -->

                    <section class="card mb-4"
                             id="eligibility-requirements"
                             aria-labelledby="eligibility-heading">

                        <div class="card-header bg-white p-4">

                            <h2 id="eligibility-heading"
                                class="h5 mb-2">

                                <i class="bi bi-person-check me-2"
                                   aria-hidden="true"></i>

                                4. Eligibility Requirements

                            </h2>

                            <p class="small text-muted mb-0">
                                Specify academic, financial and
                                additional application requirements.
                            </p>

                        </div>

                        <div class="card-body p-4">

                            <div class="row g-4">

                                <?php

                                formInput(
                                    'minimum_gpa',
                                    'Minimum GPA',
                                    $scholarship,
                                    'number'
                                );

                                foreach ([
                                    'financial_need_required' =>
                                        'Financial Need Required',

                                    'essay_required' =>
                                        'Essay Required',

                                    'recommendation_required' =>
                                        'Recommendation Required',

                                    'transcript_test_required' =>
                                        'Transcript/Test Required',

                                    'community_service_required' =>
                                        'Community Service Required',

                                    'leadership_required' =>
                                        'Leadership Required',

                                ] as $name => $label) {

                                    formSelect(
                                        $name,
                                        $label,
                                        yesNoOptions(),
                                        $scholarship[$name],
                                        true
                                    );
                                }

                                formTextarea(
                                    'residency_requirement',
                                    'Residency Requirement',
                                    $scholarship
                                );

                                formTextarea(
                                    'other_eligibility',
                                    'Other Eligibility Requirements',
                                    $scholarship
                                );

                                ?>

                            </div>

                            <div class="bg-light border rounded p-3 mt-4">

                                <p class="small mb-0">

                                    <i class="bi bi-lightbulb me-2"
                                       aria-hidden="true"></i>

                                    Select Unknown when a requirement
                                    has not been confirmed. Minimum GPA
                                    must be between 0.00 and 4.00.

                                </p>

                            </div>

                        </div>

                    </section>

                    <!-- Section 5: Classification -->

                    <section class="card mb-4"
                             id="classification"
                             aria-labelledby="classification-heading">

                        <div class="card-header bg-white p-4">

                            <h2 id="classification-heading"
                                class="h5 mb-2">

                                <i class="bi bi-mortarboard me-2"
                                   aria-hidden="true"></i>

                                5. Grades, Categories and Fields

                            </h2>

                            <p class="small text-muted mb-0">

                                Select all applicable classifications
                                to support scholarship search and
                                personalized matching.

                            </p>

                        </div>

                        <div class="card-body p-4">

                            <div class="alert alert-info small mb-4">

                                <i class="bi bi-info-circle me-2"
                                   aria-hidden="true"></i>

                                Accurate grade levels and fields of
                                study are particularly important for
                                personalized scholarship matching.

                            </div>

                            <div class="row g-4">

                                <!-- Eligible Grades -->

                                <div class="col-12 col-lg-4">

                                    <fieldset class="border rounded p-3 h-100">

                                        <legend class="float-none w-auto px-2 fs-6 fw-bold">

                                            Eligible Grades

                                        </legend>

                                        <p class="small text-muted">

                                            Select applicable grades.

                                        </p>

                                        <div class="border rounded p-3"
                                             style="max-height: 340px; overflow-y: auto;">

                                            <?php foreach ($grades as $grade): ?>

                                                <div class="form-check mb-3">

                                                    <input class="form-check-input"
                                                           type="checkbox"
                                                           name="grades[]"
                                                           value="<?= (int) $grade['grade_id'] ?>"
                                                           id="grade<?= (int) $grade['grade_id'] ?>"
                                                           <?= in_array(
                                                               (int) $grade['grade_id'],
                                                               $selectedGrades,
                                                               true
                                                           ) ? 'checked' : '' ?>>

                                                    <label class="form-check-label"
                                                           for="grade<?= (int) $grade['grade_id'] ?>">

                                                        Grade <?= (int) $grade['grade_number'] ?>

                                                    </label>

                                                </div>

                                            <?php endforeach; ?>

                                        </div>

                                    </fieldset>

                                </div>

                                <!-- Categories -->

                                <div class="col-12 col-lg-4">

                                    <fieldset class="border rounded p-3 h-100">

                                        <legend class="float-none w-auto px-2 fs-6 fw-bold">

                                            Categories

                                        </legend>

                                        <p class="small text-muted">

                                            Select relevant categories.

                                        </p>

                                        <div class="border rounded p-3"
                                             style="max-height: 340px; overflow-y: auto;">

                                            <?php foreach ($categories as $category): ?>

                                                <div class="form-check mb-3">

                                                    <input class="form-check-input"
                                                           type="checkbox"
                                                           name="categories[]"
                                                           value="<?= (int) $category['category_id'] ?>"
                                                           id="category<?= (int) $category['category_id'] ?>"
                                                           <?= in_array(
                                                               (int) $category['category_id'],
                                                               $selectedCategories,
                                                               true
                                                           ) ? 'checked' : '' ?>>

                                                    <label class="form-check-label text-break"
                                                           for="category<?= (int) $category['category_id'] ?>">

                                                        <?= e($category['category_name']) ?>

                                                    </label>

                                                </div>

                                            <?php endforeach; ?>

                                        </div>

                                    </fieldset>

                                </div>

                                <!-- Fields of Study -->

                                <div class="col-12 col-lg-4">

                                    <fieldset class="border rounded p-3 h-100">

                                        <legend class="float-none w-auto px-2 fs-6 fw-bold">

                                            Fields of Study

                                        </legend>

                                        <p class="small text-muted">

                                            Select relevant academic fields.

                                        </p>

                                        <div class="border rounded p-3"
                                             style="max-height: 340px; overflow-y: auto;">

                                            <?php foreach ($fields as $field): ?>

                                                <div class="form-check mb-3">

                                                    <input class="form-check-input"
                                                           type="checkbox"
                                                           name="fields[]"
                                                           value="<?= (int) $field['field_id'] ?>"
                                                           id="field<?= (int) $field['field_id'] ?>"
                                                           <?= in_array(
                                                               (int) $field['field_id'],
                                                               $selectedFields,
                                                               true
                                                           ) ? 'checked' : '' ?>>

                                                    <label class="form-check-label text-break"
                                                           for="field<?= (int) $field['field_id'] ?>">

                                                        <?= e($field['field_name']) ?>

                                                    </label>

                                                </div>

                                            <?php endforeach; ?>

                                        </div>

                                    </fieldset>

                                </div>

                            </div>

                        </div>

                    </section>

                    <!-- Section 6: Additional Notes -->

                    <section class="card mb-4"
                             id="additional-notes"
                             aria-labelledby="notes-heading">

                        <div class="card-header bg-white p-4">

                            <h2 id="notes-heading" class="h5 mb-2">

                                <i class="bi bi-file-earmark-text me-2"
                                   aria-hidden="true"></i>

                                6. Additional Notes

                            </h2>

                            <p class="small text-muted mb-0">

                                Record supplementary scholarship
                                details and relevant information.

                            </p>

                        </div>

                        <div class="card-body p-4">

                            <div class="row g-3">

                                <?php

                                formTextarea(
                                    'notes',
                                    'Notes',
                                    $scholarship
                                );

                                ?>

                            </div>

                            <p class="small text-muted mt-3 mb-0">

                                Do not include passwords, confidential
                                information or sensitive personal data.

                            </p>

                        </div>

                    </section>

                    <!-- Save and cancel -->

                    <section class="card"
                             aria-labelledby="save-heading">

                        <div class="card-body p-4">

                            <h2 id="save-heading" class="h5 mb-2">

                                <i class="bi bi-check-circle me-2"
                                   aria-hidden="true"></i>

                                Review and Save

                            </h2>

                            <p class="text-muted mb-4">

                                Review the information above before
                                saving this scholarship to the database.

                            </p>

                            <div class="d-flex flex-wrap gap-2">

                                <button type="submit"
                                        class="btn btn-primary">

                                    <i class="bi bi-floppy me-2"
                                       aria-hidden="true"></i>

                                    <?= $isEditing
                                        ? 'Save Changes'
                                        : 'Create Scholarship' ?>

                                </button>

                                <a href="/admin/scholarships.php"
                                   class="btn btn-outline-secondary">

                                    Cancel

                                </a>

                            </div>

                        </div>

                    </section>

                </form>

            </div>

            <!-- Sidebar -->

            <aside class="col-12 col-xl-3">

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <h2 class="h5 mb-3">

                            <i class="bi bi-list-ul me-2"
                               aria-hidden="true"></i>

                            Form Sections

                        </h2>

                        <nav aria-label="Scholarship form sections">

                            <div class="list-group list-group-flush">

                                <a href="#basic-information"
                                   class="list-group-item list-group-item-action px-0">

                                    1. Basic Information

                                </a>

                                <a href="#award-information"
                                   class="list-group-item list-group-item-action px-0">

                                    2. Award Information

                                </a>

                                <a href="#application-information"
                                   class="list-group-item list-group-item-action px-0">

                                    3. Application Information

                                </a>

                                <a href="#eligibility-requirements"
                                   class="list-group-item list-group-item-action px-0">

                                    4. Eligibility Requirements

                                </a>

                                <a href="#classification"
                                   class="list-group-item list-group-item-action px-0">

                                    5. Classification

                                </a>

                                <a href="#additional-notes"
                                   class="list-group-item list-group-item-action px-0">

                                    6. Additional Notes

                                </a>

                                <a href="#save-heading"
                                   class="list-group-item list-group-item-action px-0">

                                    Review and Save

                                </a>

                            </div>

                        </nav>

                    </div>

                </div>

                <!-- Data quality guidance -->

                <section class="card mb-4">

                    <div class="card-body p-4">

                        <h2 class="h5 mb-3">

                            <i class="bi bi-shield-check me-2"
                               aria-hidden="true"></i>

                            Data Quality

                        </h2>

                        <p class="small text-muted">

                            Maintain reliable scholarship information
                            by following these guidelines.

                        </p>

                        <ul class="small ps-3 mb-0">

                            <li class="mb-2">
                                Verify the official scholarship URL.
                            </li>

                            <li class="mb-2">
                                Confirm application deadlines.
                            </li>

                            <li class="mb-2">
                                Enter accurate award amounts.
                            </li>

                            <li class="mb-2">
                                Select applicable grade levels.
                            </li>

                            <li class="mb-2">
                                Assign appropriate fields of study.
                            </li>

                            <li>
                                Avoid inventing missing information.
                            </li>

                        </ul>

                    </div>

                </section>

                <!-- Required information -->

                <section class="card mb-4">

                    <div class="card-body p-4">

                        <h2 class="h5 mb-3">

                            <i class="bi bi-clipboard-check me-2"
                               aria-hidden="true"></i>

                            Required Information

                        </h2>

                        <ul class="small ps-3 mb-3">

                            <li class="mb-2">
                                Scholarship name
                            </li>

                            <li class="mb-2">
                                Scholarship provider
                            </li>

                            <li class="mb-2">
                                Official scholarship URL
                            </li>

                            <li class="mb-2">
                                National or state/local classification
                            </li>

                            <li>
                                Yes, No or Unknown for requirement
                                and renewable selections
                            </li>

                        </ul>

                        <p class="small text-muted mb-0">

                            Optional information may remain blank
                            when it cannot be verified.

                        </p>

                    </div>

                </section>

                <!-- Administrative navigation -->

                <section class="card">

                    <div class="card-body p-4">

                        <h2 class="h5 mb-3">

                            Administrative Resources

                        </h2>

                        <div class="d-grid gap-2">

                            <a href="/admin/scholarships.php"
                               class="btn btn-outline-secondary btn-sm">

                                Master Scholarship List

                            </a>

                            <a href="/admin/data_quality.php"
                               class="btn btn-outline-secondary btn-sm">

                                Data Quality Dashboard

                            </a>

                            <a href="/admin/dashboard.php"
                               class="btn btn-outline-secondary btn-sm">

                                Admin Dashboard

                            </a>

                        </div>

                        <p class="small text-muted mt-3 mb-0">

                            Save your changes before navigating
                            away from this form.

                        </p>

                    </div>

                </section>

            </aside>

        </div>

    </div>

</main>

<!-- Existing client-side validation dependencies -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.21.0/jquery.validate.min.js"></script>

<script>
$(function () {

    // Validate optional decimal fields.

    $.validator.addMethod(
        'scholarshipDecimal',
        function (value, element, max) {

            if (this.optional(element)) {
                return true;
            }

            return /^\d+(?:\.\d{1,2})?$/.test(value)
                && Number(value) <= max;

        },
        'Enter a valid nonnegative number with at most two decimal places.'
    );

    // Validate whole-number award counts.

    $.validator.addMethod(
        'wholeNumber',
        function (value, element) {

            if (this.optional(element)) {
                return true;
            }

            return /^\d+$/.test(value)
                && Number(value) <= 2147483647;

        },
        'Enter a nonnegative whole number.'
    );

    // Accept only HTTP and HTTPS URLs.

    $.validator.addMethod(
        'httpUrl',
        function (value, element) {

            if (this.optional(element)) {
                return true;
            }

            try {

                const url = new URL(value);

                return ['http:', 'https:'].includes(url.protocol)
                    && url.hostname !== '';

            } catch (error) {

                return false;
            }

        },
        'Enter a valid HTTP or HTTPS URL.'
    );

    // Ensure maximum award is not below minimum award.

    $.validator.addMethod(
        'awardRange',
        function (value, element) {

            if (this.optional(element)) {
                return true;
            }

            const minimum = $('#award_amount_min').val();

            return minimum === ''
                || Number(value) >= Number(minimum);

        },
        'Maximum award cannot be less than minimum award.'
    );

    $('#number_of_awards').attr('step', '1');

    // Preserve existing scholarship validation rules.

    $('#scholarshipForm').validate({

        rules: {

            scholarship_name: {
                required: true,
                maxlength: 255
            },

            provider_id: {
                required: true
            },

            official_url: {
                required: true,
                maxlength: 1000,
                httpUrl: true
            },

            national_or_state_local: {
                required: true
            },

            renewable: {
                required: true
            },

            financial_need_required: {
                required: true
            },

            essay_required: {
                required: true
            },

            recommendation_required: {
                required: true
            },

            transcript_test_required: {
                required: true
            },

            community_service_required: {
                required: true
            },

            leadership_required: {
                required: true
            },

            award_amount_min: {
                scholarshipDecimal: 9999999999.99
            },

            award_amount_max: {
                scholarshipDecimal: 9999999999.99,
                awardRange: true
            },

            maximum_potential_value: {
                scholarshipDecimal: 9999999999.99
            },

            minimum_gpa: {
                scholarshipDecimal: 4
            },

            number_of_awards: {
                wholeNumber: true
            },

            contributing_student: {
                maxlength: 150
            }
        },

        errorElement: 'div',

        errorClass: 'text-danger small mt-1',

        highlight: function (element) {

            $(element)
                .addClass('is-invalid')
                .attr('aria-invalid', 'true');

        },

        unhighlight: function (element) {

            $(element)
                .removeClass('is-invalid')
                .removeAttr('aria-invalid');

        },

        errorPlacement: function (error, element) {

            error.insertAfter(element);

        }

    });

});
</script>

<?php require_once $projectRoot . '/includes/footer.php'; ?>

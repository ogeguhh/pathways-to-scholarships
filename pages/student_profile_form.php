<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Student Profile Form
 */

require_once dirname(__DIR__) . '/includes/profile_service.php';

$user = requireFamilyUser();

$pdo = getDBConnection();

$userId = (int) $user['user_id'];

$isParent = $user['role_name'] === 'Parent';

$profile = null;
$profileId = null;

// Retrieve an existing profile only if it belongs
// to the authenticated account.

if (isset($_GET['id'])) {

    $profileId = familyPositiveId($_GET['id']);

    if (!$profileId ||
        !($profile = ownedProfile($pdo, $profileId, $userId))) {

        http_response_code(404);
        exit('Profile not found.');
    }

} elseif (!$isParent) {

    // Students maintain one personal eligibility profile.

    $existing = familyProfiles($pdo, $userId);

    if ($existing) {

        header('Location: /pages/student_profile_form.php?id='
            . (int) $existing[0]['profile_id']);

        exit;
    }
}

// Retrieve available states.

$states = familyStates($pdo);

// Retrieve supported grade levels.

$grades = $pdo->query("
    SELECT grade_id, grade_number
    FROM grade_levels
    WHERE grade_number BETWEEN 6 AND 12
    ORDER BY grade_number
")->fetchAll(PDO::FETCH_ASSOC);

// Retrieve available academic interests.

$fields = $pdo->query("
    SELECT field_id, field_name
    FROM fields_of_study
    ORDER BY field_name
")->fetchAll(PDO::FETCH_ASSOC);

// Retrieve previously selected interests.

$selected = $profileId
    ? profileInterestIds($pdo, $profileId)
    : [];

$error = $_SESSION['family_error'] ?? '';

unset($_SESSION['family_error']);

$isEditing = $profile !== null;

$pageTitle = $isEditing
    ? 'Edit Profile'
    : 'Create Profile';

$displayTitle = $isEditing
    ? ($isParent ? 'Edit Child Profile' : 'Edit Student Profile')
    : ($isParent ? 'Add Child Profile' : 'Create Student Profile');

require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Page hero -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">

                        <?= $isParent
                            ? 'Parent Account &bull; Academic Profiles'
                            : 'Student Account &bull; Academic Profile' ?>

                    </div>

                    <h1 class="mb-3">

                        <?= e($displayTitle) ?>

                    </h1>

                    <p class="mb-0">

                        <?= $isEditing
                            ? 'Update academic information and interests to keep scholarship recommendations relevant.'
                            : 'Provide academic information to discover scholarship opportunities that match your educational goals.' ?>

                    </p>

                    <a href="/pages/student_profiles.php"
                       class="btn btn-outline-light mt-4">

                        <i class="bi bi-arrow-left me-2"
                           aria-hidden="true"></i>

                        Back to Profiles

                    </a>

                </div>

                <div class="col-lg-3 text-center
                            d-none d-lg-block">

                    <i class="bi <?= $isEditing
                        ? 'bi-pencil-square'
                        : 'bi-person-plus' ?>"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>


    <div class="container py-5">

        <!-- Error notification -->

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger mb-4"
                 role="alert">

                <i class="bi bi-exclamation-circle me-2"
                   aria-hidden="true"></i>

                <?= e($error) ?>

            </div>

        <?php endif; ?>


        <div class="row g-4">

            <!-- Main profile form -->

            <div class="col-lg-8">

                <form method="POST"
                      action="/pages/student_profile_save.php"
                      id="studentProfileForm">

                    <!-- CSRF protection -->

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrf_token()) ?>"
                    >

                    <input
                        type="hidden"
                        name="profile_id"
                        value="<?= $profileId ?? '' ?>"
                    >


                    <!-- Academic information section -->

                    <section class="card mb-4"
                             aria-labelledby="academic-heading">

                        <div class="card-body p-4 p-lg-5">

                            <div class="d-flex align-items-center
                                        gap-3 mb-4">

                                <div class="stat-icon flex-shrink-0">

                                    <i class="bi bi-person-vcard fs-4"
                                       aria-hidden="true"></i>

                                </div>

                                <div>

                                    <h2 id="academic-heading"
                                        class="h3 mb-1">

                                        Academic Information

                                    </h2>

                                    <p class="text-muted mb-0">

                                        Provide the student's
                                        basic academic details.

                                    </p>

                                </div>

                            </div>

                            <hr class="mb-4">

                            <p class="small text-muted mb-4">

                                Fields marked with an asterisk
                                (*) are required.

                            </p>


                            <!-- Student or child identity -->

                            <?php if ($isParent): ?>

                                <div class="mb-4">

                                    <label for="student_name"
                                           class="form-label
                                                  fw-semibold">

                                        Child Name *

                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text
                                                     bg-light">

                                            <i class="bi bi-person"
                                               aria-hidden="true"></i>

                                        </span>

                                        <input
                                            type="text"
                                            id="student_name"
                                            name="student_name"
                                            class="form-control"
                                            maxlength="150"
                                            value="<?= e($profile['student_name'] ?? '') ?>"
                                            placeholder="Enter child's name"
                                            required
                                        >

                                    </div>

                                    <div class="form-text">

                                        Enter a name to identify
                                        this child's profile.

                                    </div>

                                </div>

                            <?php else: ?>

                                <div class="bg-light border
                                            rounded-3 p-4 mb-4">

                                    <div class="d-flex
                                                align-items-center
                                                gap-3">

                                        <div class="stat-icon
                                                    flex-shrink-0">

                                            <i class="bi bi-mortarboard
                                                      fs-4"
                                               aria-hidden="true"></i>

                                        </div>

                                        <div>

                                            <p class="small
                                                      text-muted mb-1">

                                                Student Name

                                            </p>

                                            <p class="fw-semibold
                                                      text-break mb-0">

                                                <?= e($user['full_name']) ?>

                                            </p>

                                        </div>

                                    </div>

                                </div>

                            <?php endif; ?>


                            <!-- State and grade level -->

                            <div class="row g-4">

                                <!-- State selection -->

                                <div class="col-md-6">

                                    <label for="state_id"
                                           class="form-label
                                                  fw-semibold">

                                        State *

                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text
                                                     bg-light">

                                            <i class="bi bi-geo-alt"
                                               aria-hidden="true"></i>

                                        </span>

                                        <select
                                            id="state_id"
                                            name="state_id"
                                            class="form-select"
                                            aria-describedby="stateHelp"
                                            required
                                        >

                                            <option value="">

                                                Select state

                                            </option>

                                            <?php foreach ($states as $state): ?>

                                                <option
                                                    value="<?= (int) $state['state_id'] ?>"
                                                    <?= (int) ($profile['state_id'] ?? 0)
                                                        === (int) $state['state_id']
                                                        ? 'selected' : '' ?>
                                                >

                                                    <?= e($state['state_name']) ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </div>

                                    <div id="stateHelp"
                                         class="form-text">

                                        Select the student's
                                        state of residence.

                                    </div>

                                </div>


                                <!-- Grade selection -->

                                <div class="col-md-6">

                                    <label for="grade_id"
                                           class="form-label
                                                  fw-semibold">

                                        Grade Level *

                                    </label>

                                    <div class="input-group">

                                        <span class="input-group-text
                                                     bg-light">

                                            <i class="bi bi-book"
                                               aria-hidden="true"></i>

                                        </span>

                                        <select
                                            id="grade_id"
                                            name="grade_id"
                                            class="form-select"
                                            aria-describedby="gradeHelp"
                                            required
                                        >

                                            <option value="">

                                                Select grade

                                            </option>

                                            <?php foreach ($grades as $grade): ?>

                                                <option
                                                    value="<?= (int) $grade['grade_id'] ?>"
                                                    <?= (int) ($profile['grade_id'] ?? 0)
                                                        === (int) $grade['grade_id']
                                                        ? 'selected' : '' ?>
                                                >

                                                    Grade <?= (int) $grade['grade_number'] ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                    </div>

                                    <div id="gradeHelp"
                                         class="form-text">

                                        Select the student's
                                        current grade level.

                                    </div>

                                </div>

                            </div>

                        </div>

                    </section>


                    <!-- Academic interests section -->

                    <section class="card mb-4"
                             aria-labelledby="interests-heading">

                        <div class="card-body p-4 p-lg-5">

                            <div class="d-flex align-items-center
                                        gap-3 mb-4">

                                <div class="stat-icon flex-shrink-0">

                                    <i class="bi bi-stars fs-4"
                                       aria-hidden="true"></i>

                                </div>

                                <div>

                                    <h2 id="interests-heading"
                                        class="h3 mb-1">

                                        Academic Interests

                                    </h2>

                                    <p class="text-muted mb-0">

                                        Personalize scholarship
                                        recommendations.

                                    </p>

                                </div>

                            </div>

                            <hr class="mb-4">

                            <fieldset>

                                <legend class="h5 mb-2">

                                    Fields of Interest

                                </legend>

                                <p class="text-muted mb-4"
                                   id="interestsHelp">

                                    Select the fields of study
                                    that interest the student.
                                    You may select multiple fields.

                                </p>

                                <?php if ($fields): ?>

                                    <div class="row g-3">

                                        <?php foreach ($fields as $field): ?>

                                            <?php
                                            $fid = (int) $field['field_id'];
                                            ?>

                                            <div class="col-12 col-md-6">

                                                <div class="border
                                                            rounded-3
                                                            p-3 h-100">

                                                    <div class="form-check
                                                                mb-0">

                                                        <input
                                                            type="checkbox"
                                                            class="form-check-input"
                                                            id="field_<?= $fid ?>"
                                                            name="fields[]"
                                                            value="<?= $fid ?>"
                                                            <?= in_array($fid, $selected, true)
                                                                ? 'checked' : '' ?>
                                                        >

                                                        <label
                                                            class="form-check-label
                                                                   fw-semibold
                                                                   d-block"
                                                            for="field_<?= $fid ?>"
                                                        >

                                                            <?= e($field['field_name']) ?>

                                                        </label>

                                                    </div>

                                                </div>

                                            </div>

                                        <?php endforeach; ?>

                                    </div>

                                <?php else: ?>

                                    <div class="alert alert-info mb-0">

                                        No fields of study are
                                        currently available.

                                    </div>

                                <?php endif; ?>

                            </fieldset>

                            <div class="bg-light border rounded-3
                                        p-3 mt-4">

                                <div class="d-flex align-items-start
                                            gap-3">

                                    <i class="bi bi-lightbulb
                                              text-success fs-5"
                                       aria-hidden="true"></i>

                                    <p class="small text-muted mb-0">

                                        You can update academic
                                        interests at any time as
                                        educational goals change.

                                    </p>

                                </div>

                            </div>

                        </div>

                    </section>


                    <!-- Save and cancel section -->

                    <section class="card"
                             aria-labelledby="save-heading">

                        <div class="card-body p-4">

                            <h2 id="save-heading"
                                class="h5 mb-2">

                                <?= $isEditing
                                    ? 'Save Your Changes'
                                    : 'Complete Your Profile' ?>

                            </h2>

                            <p class="text-muted mb-4">

                                <?= $isEditing
                                    ? 'Review the updated information before saving your changes.'
                                    : 'Review the information above and save your profile to get started with personalized scholarship matching.' ?>

                            </p>

                            <div class="d-flex flex-column
                                        flex-sm-row gap-3">

                                <button
                                    type="submit"
                                    class="btn btn-success btn-lg"
                                >

                                    <i class="bi bi-check-circle me-2"
                                       aria-hidden="true"></i>

                                    <?= $isEditing
                                        ? 'Save Changes'
                                        : 'Save Profile' ?>

                                </button>

                                <a href="/pages/student_profiles.php"
                                   class="btn btn-outline-secondary
                                          btn-lg">

                                    Cancel

                                </a>

                            </div>

                        </div>

                    </section>

                </form>

            </div>


            <!-- Profile guidance sidebar -->

            <aside class="col-lg-4"
                   aria-label="Profile information and guidance">


                <!-- Profile overview -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-person-circle fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">

                            Profile Overview

                        </h2>

                        <dl class="mb-0">

                            <dt class="small text-muted fw-normal">

                                Account Type

                            </dt>

                            <dd class="fw-semibold mb-3">

                                <?= e($user['role_name']) ?>

                            </dd>

                            <dt class="small text-muted fw-normal">

                                Profile Type

                            </dt>

                            <dd class="fw-semibold mb-3">

                                <?= $isParent
                                    ? 'Child Profile'
                                    : 'Personal Student Profile' ?>

                            </dd>

                            <dt class="small text-muted fw-normal">

                                Current Action

                            </dt>

                            <dd class="mb-0">

                                <span class="badge bg-primary">

                                    <?= $isEditing
                                        ? 'Editing Profile'
                                        : 'Creating Profile' ?>

                                </span>

                            </dd>

                        </dl>

                    </div>

                </div>


                <!-- Matching guidance -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-search fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">

                            Why This Information Matters

                        </h2>

                        <div class="d-flex align-items-start
                                    gap-3 mb-4">

                            <i class="bi bi-geo-alt
                                      text-success fs-5"
                               aria-hidden="true"></i>

                            <div>

                                <h3 class="h6 mb-1">

                                    State of Residence

                                </h3>

                                <p class="small text-muted mb-0">

                                    Helps identify relevant
                                    state and local scholarship
                                    opportunities.

                                </p>

                            </div>

                        </div>

                        <div class="d-flex align-items-start
                                    gap-3 mb-4">

                            <i class="bi bi-book
                                      text-success fs-5"
                               aria-hidden="true"></i>

                            <div>

                                <h3 class="h6 mb-1">

                                    Grade Level

                                </h3>

                                <p class="small text-muted mb-0">

                                    Helps identify scholarships
                                    appropriate for the student's
                                    current education level.

                                </p>

                            </div>

                        </div>

                        <div class="d-flex align-items-start gap-3">

                            <i class="bi bi-stars
                                      text-success fs-5"
                               aria-hidden="true"></i>

                            <div>

                                <h3 class="h6 mb-1">

                                    Academic Interests

                                </h3>

                                <p class="small text-muted mb-0">

                                    Helps discover scholarships
                                    related to preferred fields
                                    of study.

                                </p>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- Next steps -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-list-check fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">

                            What Happens Next?

                        </h2>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <span class="badge bg-primary
                                         rounded-circle p-2">

                                1

                            </span>

                            <p class="small text-muted mb-0">

                                Save the student's academic profile.

                            </p>

                        </div>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <span class="badge bg-primary
                                         rounded-circle p-2">

                                2

                            </span>

                            <p class="small text-muted mb-0">

                                Open the profile and select
                                View Matches.

                            </p>

                        </div>

                        <div class="d-flex align-items-start gap-3">

                            <span class="badge bg-primary
                                         rounded-circle p-2">

                                3

                            </span>

                            <p class="small text-muted mb-0">

                                Explore relevant scholarships
                                and save opportunities for later.

                            </p>

                        </div>

                    </div>

                </div>


                <!-- Privacy and eligibility information -->

                <div class="card">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-shield-check fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5">

                            Privacy and Eligibility

                        </h2>

                        <p class="small text-muted">

                            Academic profiles are associated
                            with your account and used to
                            personalize scholarship matching.

                        </p>

                        <p class="small text-muted mb-0">

                            Scholarship matches do not guarantee
                            eligibility or funding. Always review
                            the official provider's requirements
                            before applying.

                        </p>

                    </div>

                </div>

            </aside>

        </div>

    </div>

</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

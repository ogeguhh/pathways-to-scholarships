<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Saved Scholarship Dashboard
 */

require_once dirname(__DIR__) . '/includes/saved_service.php';
require_once dirname(__DIR__) . '/includes/matching_service.php';

$user = requireFamilyUser();

$pdo = getDBConnection();

$userId = (int) $user['user_id'];

$isParent = $user['role_name'] === 'Parent';

$profiles = familyProfiles($pdo, $userId);

$profileId = null;
$selectedProfile = null;
$items = [];

// Validate requested profile ownership.

if (isset($_GET['profile_id'])) {

    $profileId = familyPositiveId($_GET['profile_id']);

    if (!$profileId || !ownedProfile($pdo, $profileId, $userId)) {

        http_response_code(404);
        exit('Profile not found.');
    }

} elseif ($profiles) {

    $profileId = (int) $profiles[0]['profile_id'];
}

// Retrieve saved scholarships for the selected profile.

if ($profileId) {

    foreach ($profiles as $profile) {

        if ((int) $profile['profile_id'] === $profileId) {

            $selectedProfile = $profile;
            break;
        }
    }

    $stmt = $pdo->prepare("
        SELECT s.scholarship_id, s.scholarship_name,
               s.award_amount_min, s.award_amount_max,
               s.application_deadline, s.rolling_deadline,
               s.status, p.provider_name,
               ss.application_status, ss.saved_at
        FROM saved_scholarships ss
        JOIN student_profiles sp
            ON sp.profile_id = ss.profile_id
        JOIN scholarships s
            ON s.scholarship_id = ss.scholarship_id
        JOIN providers p
            ON p.provider_id = s.provider_id
        WHERE ss.profile_id = ?
          AND sp.user_id = ?
        ORDER BY s.application_deadline IS NULL,
                 s.application_deadline,
                 s.scholarship_id
    ");

    $stmt->execute([$profileId, $userId]);

    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Preserve existing bookmark functionality.

$context = bookmarkContext($pdo);

$statusOptions = [
    'Interested',
    'In Progress',
    'Submitted',
    'Awarded',
    'Not Awarded'
];

$pageTitle = 'Saved Scholarships | Pathways to Scholarships';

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

                        Personal Dashboard &bull; Scholarship Tracking

                    </div>

                    <h1 class="mb-3">

                        Saved Scholarships

                    </h1>

                    <p class="mb-4">

                        Organize your scholarship opportunities,
                        monitor application progress and keep
                        important deadlines in one convenient place.

                    </p>

                    <div class="d-flex flex-wrap gap-3">

                        <a href="/pages/scholarships.php"
                           class="btn btn-light">

                            <i class="bi bi-search me-2"
                               aria-hidden="true"></i>

                            Browse Scholarships

                        </a>

                        <a href="/pages/upcoming_deadlines.php"
                           class="btn btn-outline-light">

                            <i class="bi bi-calendar-event me-2"
                               aria-hidden="true"></i>

                            Upcoming Deadlines

                        </a>

                    </div>

                </div>

                <div class="col-lg-3 text-center
                            d-none d-lg-block">

                    <i class="bi bi-bookmark-star"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>


    <div class="container py-5">

        <?php if (!$profiles): ?>

            <!-- No academic profile available -->

            <div class="card">

                <div class="card-body text-center p-5">

                    <div class="stat-icon mx-auto mb-4"
                         style="width: 80px; height: 80px;">

                        <i class="bi bi-person-plus fs-1"
                           aria-hidden="true"></i>

                    </div>

                    <h2 class="h3 mb-3">

                        Create a Profile to Get Started

                    </h2>

                    <p class="text-muted mb-4">

                        <?= $isParent
                            ? 'Create a child profile before saving and tracking scholarship opportunities for your children.'
                            : 'Create your student profile before saving scholarships and tracking your applications.' ?>

                    </p>

                    <a href="/pages/student_profiles.php"
                       class="btn btn-success btn-lg">

                        <i class="bi bi-person-vcard me-2"
                           aria-hidden="true"></i>

                        Manage Profiles

                    </a>

                </div>

            </div>


        <?php else: ?>

            <!-- Parent profile selection -->

            <?php if ($isParent): ?>

                <section class="card mb-4"
                         aria-labelledby="profile-selection-heading">

                    <div class="card-body p-4">

                        <div class="d-flex align-items-center
                                    gap-3 mb-4">

                            <div class="stat-icon flex-shrink-0">

                                <i class="bi bi-people fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <div>

                                <h2 id="profile-selection-heading"
                                    class="h4 mb-1">

                                    Select a Child Profile

                                </h2>

                                <p class="text-muted mb-0">

                                    Manage saved scholarships
                                    for each child individually.

                                </p>

                            </div>

                        </div>

                        <form method="GET"
                              action="/pages/saved_scholarships.php"
                              class="row g-3 align-items-end">

                            <div class="col-12 col-md-7">

                                <label for="profile_id"
                                       class="form-label fw-semibold">

                                    Child Profile

                                </label>

                                <select id="profile_id"
                                        name="profile_id"
                                        class="form-select">

                                    <?php foreach ($profiles as $profile): ?>

                                        <option
                                            value="<?= (int) $profile['profile_id'] ?>"
                                            <?= (int) $profile['profile_id'] === $profileId
                                                ? 'selected' : '' ?>
                                        >

                                            <?= e($profile['student_name']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="col-12 col-md-5">

                                <button type="submit"
                                        class="btn btn-success w-100">

                                    <i class="bi bi-bookmark me-2"
                                       aria-hidden="true"></i>

                                    View Saved Scholarships

                                </button>

                            </div>

                        </form>

                    </div>

                </section>

            <?php endif; ?>


            <!-- Selected profile overview -->

            <?php if ($selectedProfile): ?>

                <section class="card mb-5"
                         aria-labelledby="selected-profile-heading">

                    <div class="card-body p-4">

                        <div class="d-flex flex-wrap
                                    align-items-center
                                    justify-content-between gap-3">

                            <div class="d-flex align-items-center
                                        gap-3">

                                <div class="stat-icon flex-shrink-0"
                                     style="width: 60px; height: 60px;">

                                    <i class="bi bi-mortarboard fs-3"
                                       aria-hidden="true"></i>

                                </div>

                                <div>

                                    <p class="small text-muted mb-1">

                                        Selected Academic Profile

                                    </p>

                                    <h2 id="selected-profile-heading"
                                        class="h4 text-break mb-1">

                                        <?= e(
                                            $selectedProfile['student_name']
                                            ?: $user['full_name']
                                        ) ?>

                                    </h2>

                                    <p class="small text-muted mb-0">

                                        <?= e($selectedProfile['state_name']) ?>

                                        &bull;

                                        Grade <?= (int) $selectedProfile['grade_number'] ?>

                                    </p>

                                </div>

                            </div>

                            <a href="/pages/my_matches.php?profile_id=<?= $profileId ?>"
                               class="btn btn-outline-primary">

                                <i class="bi bi-stars me-2"
                                   aria-hidden="true"></i>

                                View Matches

                            </a>

                        </div>

                    </div>

                </section>

            <?php endif; ?>


            <!-- Scholarship management overview -->

            <section class="mb-5"
                     aria-labelledby="management-heading">

                <h2 id="management-heading"
                    class="h3 mb-3">

                    Scholarship Management

                </h2>

                <div class="row g-4">

                    <div class="col-12 col-md-4">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-bookmark-star fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h5 mb-2">

                                Saved Opportunities

                            </h3>

                            <p class="small text-muted mb-0">

                                Keep scholarships of interest
                                organized in your personal list.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-4">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-list-check fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h5 mb-2">

                                Application Progress

                            </h3>

                            <p class="small text-muted mb-0">

                                Update each scholarship's status
                                as you complete your application.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-4">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-calendar-event fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h5 mb-2">

                                Deadline Tracking

                            </h3>

                            <p class="small text-muted mb-3">

                                Review application deadlines
                                and plan your next steps.

                            </p>

                            <a href="/pages/upcoming_deadlines.php"
                               class="btn btn-sm btn-outline-primary">

                                View Deadlines

                            </a>

                        </div>

                    </div>

                </div>

            </section>


            <!-- Saved scholarship results -->

            <section aria-labelledby="saved-heading">

                <div class="d-flex flex-wrap
                            align-items-center
                            justify-content-between
                            gap-3 mb-4">

                    <div>

                        <h2 id="saved-heading"
                            class="h3 mb-2">

                            Your Saved Scholarships

                        </h2>

                        <p class="text-muted mb-0">

                            Manage saved opportunities for
                            the selected academic profile.

                        </p>

                    </div>

                    <a href="/pages/scholarships.php"
                       class="btn btn-outline-primary">

                        <i class="bi bi-plus-circle me-2"
                           aria-hidden="true"></i>

                        Find More Scholarships

                    </a>

                </div>


                <!-- Preserve existing JavaScript list ID -->

                <div id="savedScholarshipList"
                     class="row g-4">

                    <?php if (!$items): ?>

                        <div class="col-12">

                            <div class="card">

                                <div class="card-body
                                            text-center p-5">

                                    <div class="stat-icon mx-auto mb-4"
                                         style="width: 80px;
                                                height: 80px;">

                                        <i class="bi bi-bookmark fs-1"
                                           aria-hidden="true"></i>

                                    </div>

                                    <h3 class="h4 mb-3">

                                        No Saved Scholarships

                                    </h3>

                                    <p class="text-muted mb-4">

                                        Explore the scholarship
                                        directory or your personalized
                                        matches and save opportunities
                                        that interest you.

                                    </p>

                                    <div class="d-flex flex-column
                                                flex-sm-row
                                                justify-content-center
                                                gap-3">

                                        <a href="/pages/scholarships.php"
                                           class="btn btn-success">

                                            <i class="bi bi-search me-2"
                                               aria-hidden="true"></i>

                                            Browse Scholarships

                                        </a>

                                        <a href="/pages/my_matches.php?profile_id=<?= $profileId ?>"
                                           class="btn btn-outline-primary">

                                            View My Matches

                                        </a>

                                    </div>

                                </div>

                            </div>

                        </div>

                    <?php endif; ?>


                    <?php foreach ($items as $item): ?>

                        <?php

                        $scholarshipId =
                            (int) $item['scholarship_id'];

                        $isActive =
                            $item['status'] === 'active';

                        $statusId =
                            'status_' . $profileId
                            . '_' . $scholarshipId;

                        ?>

                        <!-- Preserve existing bookmark selectors -->

                        <div class="col-12 col-md-6
                                    col-xl-4 saved-scholarship-item"
                             data-profile-id="<?= $profileId ?>"
                             data-scholarship-id="<?= $scholarshipId ?>">

                            <article class="card scholarship-card h-100"
                                     aria-labelledby="saved-name-<?= $scholarshipId ?>">

                                <div class="card-body
                                            d-flex flex-column p-4">

                                    <!-- Scholarship availability -->

                                    <div class="d-flex flex-wrap
                                                gap-2 mb-3">

                                        <?php if ($isActive): ?>

                                            <span class="badge bg-success">

                                                <i class="bi bi-check-circle me-1"
                                                   aria-hidden="true"></i>

                                                Active Record

                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">

                                                <i class="bi bi-archive me-1"
                                                   aria-hidden="true"></i>

                                                Archived

                                            </span>

                                        <?php endif; ?>

                                        <span class="badge bg-light
                                                     text-dark border">

                                            <i class="bi bi-bookmark-fill me-1"
                                               aria-hidden="true"></i>

                                            Saved

                                        </span>

                                    </div>


                                    <!-- Scholarship identity -->

                                    <h3 id="saved-name-<?= $scholarshipId ?>"
                                        class="h5 text-break mb-2">

                                        <?php if ($isActive): ?>

                                            <a href="/pages/scholarship_detail.php?id=<?= $scholarshipId ?>"
                                               class="text-decoration-none">

                                                <?= e($item['scholarship_name']) ?>

                                            </a>

                                        <?php else: ?>

                                            <?= e($item['scholarship_name']) ?>

                                        <?php endif; ?>

                                    </h3>

                                    <p class="small text-muted
                                              text-break mb-4">

                                        <i class="bi bi-building me-1"
                                           aria-hidden="true"></i>

                                        <?= e($item['provider_name']) ?>

                                    </p>


                                    <!-- Award information -->

                                    <div class="bg-light border
                                                rounded-3 p-3 mb-4">

                                        <p class="small text-muted mb-1">

                                            Scholarship Award

                                        </p>

                                        <p class="scholarship-amount
                                                  fw-bold text-break mb-0">

                                            <?= e(familyAwardLabel($item)) ?>

                                        </p>

                                    </div>


                                    <!-- Deadline information -->

                                    <div class="d-flex align-items-start
                                                gap-3 mb-4">

                                        <i class="bi bi-calendar-event
                                                  text-success fs-5"
                                           aria-hidden="true"></i>

                                        <div>

                                            <p class="small text-muted mb-1">

                                                Application Deadline

                                            </p>

                                            <p class="fw-semibold mb-0">

                                                <?= e(familyDeadlineLabel($item)) ?>

                                            </p>

                                        </div>

                                    </div>

                                    <hr class="mt-0 mb-4">


                                    <!-- Application status control -->
                                    <!-- Existing JavaScript hooks preserved -->

                                    <div class="application-status-control
                                                mb-4"
                                         data-profile-id="<?= $profileId ?>"
                                         data-scholarship-id="<?= $scholarshipId ?>"
                                         data-csrf="<?= e(csrf_token()) ?>">

                                        <label class="form-label fw-semibold"
                                               for="<?= e($statusId) ?>">

                                            <i class="bi bi-list-check
                                                      text-success me-1"
                                               aria-hidden="true"></i>

                                            Application Status

                                        </label>

                                        <select
                                            id="<?= e($statusId) ?>"
                                            class="form-select application-status-select"
                                            data-previous-status="<?= e($item['application_status']) ?>"
                                            aria-describedby="<?= e($statusId) ?>_help"
                                        >

                                            <?php foreach ($statusOptions as $statusOption): ?>

                                                <option
                                                    value="<?= e($statusOption) ?>"
                                                    <?= $item['application_status'] === $statusOption
                                                        ? 'selected' : '' ?>
                                                >

                                                    <?= e($statusOption) ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <div id="<?= e($statusId) ?>_help"
                                             class="form-text">

                                            Update your progress
                                            as your application advances.

                                        </div>

                                        <div class="application-status-message
                                                    small mt-1"
                                             role="status"
                                             aria-live="polite"></div>

                                    </div>


                                    <!-- Scholarship actions -->

                                    <div class="mt-auto">

                                        <?php if ($isActive): ?>

                                            <div class="d-grid mb-3">

                                                <a href="/pages/scholarship_detail.php?id=<?= $scholarshipId ?>"
                                                   class="btn btn-success">

                                                    View Details

                                                    <i class="bi bi-arrow-right
                                                              ms-2"
                                                       aria-hidden="true"></i>

                                                </a>

                                            </div>

                                        <?php else: ?>

                                            <div class="alert alert-secondary
                                                        small mb-3">

                                                <i class="bi bi-info-circle me-1"
                                                   aria-hidden="true"></i>

                                                This scholarship has been
                                                archived and is no longer
                                                available in the active directory.

                                            </div>

                                        <?php endif; ?>


                                        <!-- Preserve selected-profile bookmark controls -->

                                        <?php

                                        $itemContext = $context;

                                        $itemContext['profiles'] =
                                            array_values(
                                                array_filter(
                                                    $profiles,
                                                    fn($p) =>
                                                        (int) $p['profile_id']
                                                        === $profileId
                                                )
                                            );

                                        renderBookmark(
                                            $itemContext,
                                            $scholarshipId,
                                            $profileId
                                        );

                                        ?>

                                    </div>

                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                </div>

            </section>


            <!-- Application status guidance -->

            <section class="card mt-5"
                     aria-labelledby="status-guide-heading">

                <div class="card-body p-4">

                    <div class="d-flex align-items-center
                                gap-3 mb-4">

                        <div class="stat-icon flex-shrink-0">

                            <i class="bi bi-info-circle fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <div>

                            <h2 id="status-guide-heading"
                                class="h4 mb-1">

                                Understanding Application Statuses

                            </h2>

                            <p class="text-muted mb-0">

                                Track each scholarship throughout
                                your application process.

                            </p>

                        </div>

                    </div>

                    <div class="row g-3">

                        <div class="col-12 col-md-6 col-xl">

                            <div class="bg-light border
                                        rounded-3 p-3 h-100">

                                <i class="bi bi-bookmark
                                          text-primary fs-4"
                                   aria-hidden="true"></i>

                                <h3 class="h6 mt-3 mb-2">

                                    Interested

                                </h3>

                                <p class="small text-muted mb-0">

                                    Saved for future consideration.

                                </p>

                            </div>

                        </div>

                        <div class="col-12 col-md-6 col-xl">

                            <div class="bg-light border
                                        rounded-3 p-3 h-100">

                                <i class="bi bi-pencil-square
                                          text-primary fs-4"
                                   aria-hidden="true"></i>

                                <h3 class="h6 mt-3 mb-2">

                                    In Progress

                                </h3>

                                <p class="small text-muted mb-0">

                                    Preparing application materials.

                                </p>

                            </div>

                        </div>

                        <div class="col-12 col-md-6 col-xl">

                            <div class="bg-light border
                                        rounded-3 p-3 h-100">

                                <i class="bi bi-send
                                          text-primary fs-4"
                                   aria-hidden="true"></i>

                                <h3 class="h6 mt-3 mb-2">

                                    Submitted

                                </h3>

                                <p class="small text-muted mb-0">

                                    Application has been submitted
                                    to the provider.

                                </p>

                            </div>

                        </div>

                        <div class="col-12 col-md-6 col-xl">

                            <div class="bg-light border
                                        rounded-3 p-3 h-100">

                                <i class="bi bi-trophy
                                          text-success fs-4"
                                   aria-hidden="true"></i>

                                <h3 class="h6 mt-3 mb-2">

                                    Awarded

                                </h3>

                                <p class="small text-muted mb-0">

                                    Scholarship funding has
                                    been awarded.

                                </p>

                            </div>

                        </div>

                        <div class="col-12 col-md-6 col-xl">

                            <div class="bg-light border
                                        rounded-3 p-3 h-100">

                                <i class="bi bi-x-circle
                                          text-secondary fs-4"
                                   aria-hidden="true"></i>

                                <h3 class="h6 mt-3 mb-2">

                                    Not Awarded

                                </h3>

                                <p class="small text-muted mb-0">

                                    Application was unsuccessful.

                                </p>

                            </div>

                        </div>

                    </div>

                    <div class="alert alert-info mt-4 mb-0">

                        <i class="bi bi-info-circle me-2"
                           aria-hidden="true"></i>

                        Application statuses are personal tracking
                        tools. Updating a status does not submit an
                        application or communicate with a scholarship
                        provider.

                    </div>

                </div>

            </section>


            <!-- Additional resources -->

            <section class="card mt-4"
                     aria-labelledby="resources-heading">

                <div class="card-body p-4">

                    <div class="row align-items-center g-4">

                        <div class="col-lg-7">

                            <h2 id="resources-heading"
                                class="h4 mb-2">

                                Continue Your Scholarship Journey

                            </h2>

                            <p class="text-muted mb-0">

                                Discover additional opportunities,
                                review personalized matches and
                                stay informed about upcoming deadlines.

                                Always verify application requirements
                                directly with the official provider.

                            </p>

                        </div>

                        <div class="col-lg-5">

                            <div class="d-grid gap-2">

                                <a href="/pages/my_matches.php?profile_id=<?= $profileId ?>"
                                   class="btn btn-outline-primary">

                                    <i class="bi bi-stars me-2"
                                       aria-hidden="true"></i>

                                    My Matches

                                </a>

                                <a href="/pages/upcoming_deadlines.php"
                                   class="btn btn-outline-primary">

                                    <i class="bi bi-calendar-event me-2"
                                       aria-hidden="true"></i>

                                    Upcoming Deadlines

                                </a>

                            </div>

                        </div>

                    </div>

                </div>

            </section>

        <?php endif; ?>

    </div>

</main>

<!-- Preserve existing JavaScript dependencies -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="/assets/js/scholarship_bookmarks.js"></script>

<script src="/assets/js/application_status.js"></script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

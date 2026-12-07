<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Upcoming Deadlines Dashboard
 */

require_once dirname(__DIR__) . '/includes/deadline_service.php';

$user = requireFamilyUser();
$pdo = getDBConnection();
$userId = (int) $user['user_id'];
$isParent = $user['role_name'] === 'Parent';

$profiles = familyProfiles($pdo, $userId);

// Validate the requested deadline range.

$days = familyPositiveId($_GET['days'] ?? '30');

if (!in_array($days, [30, 60, 90], true)) {
    http_response_code(400);
    exit('Invalid deadline range.');
}

// Validate the requested profile and ownership.

$profileId = null;
$requestedProfile = $_GET['profile_id'] ?? '';

if ($requestedProfile !== '') {

    $profileId = familyPositiveId($requestedProfile);

    if (!$profileId ||
        !ownedProfile($pdo, $profileId, $userId)) {

        http_response_code(404);
        exit('Profile not found.');
    }
}

// Retrieve upcoming deadlines using the existing service.

$items = familySavedItems(
    $pdo,
    $userId,
    $profileId,
    $days
);

// Calculate dashboard statistics.

$totalDeadlines = count($items);

$dueSoon = count(array_filter(
    $items,
    fn($item) => (int) $item['days_remaining'] <= 7
));

$laterDeadlines = $totalDeadlines - $dueSoon;

$pageTitle = 'Upcoming Deadlines | Pathways to Scholarships';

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
                        Personal Dashboard &bull; Deadline Tracking
                    </div>

                    <h1 class="mb-3">
                        Upcoming Deadlines
                    </h1>

                    <p class="mb-4">
                        Stay organized, track important scholarship
                        application dates and prepare your applications
                        before their deadlines.
                    </p>

                    <div class="d-flex flex-wrap gap-3">

                        <a href="/pages/saved_scholarships.php<?= $profileId ? '?profile_id=' . $profileId : '' ?>"
                           class="btn btn-light">

                            <i class="bi bi-bookmark me-2"
                               aria-hidden="true"></i>

                            Saved Scholarships
                        </a>

                        <a href="/pages/my_matches.php<?= $profileId ? '?profile_id=' . $profileId : '' ?>"
                           class="btn btn-outline-light">

                            <i class="bi bi-stars me-2"
                               aria-hidden="true"></i>

                            My Matches
                        </a>

                    </div>
                </div>

                <div class="col-lg-3 text-center d-none d-lg-block">

                    <i class="bi bi-calendar-check"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>
        </div>
    </section>

    <div class="container py-5">

        <?php if (!$profiles): ?>

            <!-- No profile available -->

            <div class="card">
                <div class="card-body text-center p-4 p-md-5">

                    <div class="stat-icon mx-auto mb-4"
                         style="width: 80px; height: 80px;">

                        <i class="bi bi-calendar-plus fs-1"
                           aria-hidden="true"></i>

                    </div>

                    <h2 class="h3 mb-3">
                        Start Tracking Scholarship Deadlines
                    </h2>

                    <p class="text-muted mb-4">

                        <?= $isParent
                            ? 'Create a child profile and save scholarships to begin tracking application deadlines.'
                            : 'Create your student profile and save scholarships to begin tracking application deadlines.' ?>

                    </p>

                    <div class="d-flex flex-column flex-sm-row
                                justify-content-center gap-3">

                        <a href="/pages/student_profiles.php"
                           class="btn btn-success">

                            <i class="bi bi-person-vcard me-2"
                               aria-hidden="true"></i>

                            Manage Profiles
                        </a>

                        <a href="/pages/scholarships.php"
                           class="btn btn-outline-primary">

                            Browse Scholarships
                        </a>

                    </div>
                </div>
            </div>

        <?php else: ?>

            <!-- Deadline filters -->

            <section class="card mb-5"
                     aria-labelledby="filter-heading">

                <div class="card-body p-4">

                    <div class="d-flex align-items-center gap-3 mb-4">

                        <div class="stat-icon flex-shrink-0">

                            <i class="bi bi-funnel fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <div>

                            <h2 id="filter-heading" class="h4 mb-1">
                                Filter Upcoming Deadlines
                            </h2>

                            <p class="text-muted mb-0">
                                Choose the period you want to review.
                            </p>

                        </div>
                    </div>

                    <form method="GET"
                          action="/pages/upcoming_deadlines.php"
                          class="row g-3 align-items-end">

                        <?php if ($isParent): ?>

                            <div class="col-12 col-md-5">

                                <label for="profile_id"
                                       class="form-label fw-semibold">

                                    Child Profile
                                </label>

                                <select name="profile_id"
                                        id="profile_id"
                                        class="form-select">

                                    <option value="">
                                        All Children
                                    </option>

                                    <?php foreach ($profiles as $profile): ?>

                                        <option
                                            value="<?= (int) $profile['profile_id'] ?>"
                                            <?= $profileId === (int) $profile['profile_id']
                                                ? 'selected' : '' ?>>

                                            <?= e($profile['student_name']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                        <?php elseif ($profileId): ?>

                            <input type="hidden"
                                   name="profile_id"
                                   value="<?= $profileId ?>">

                        <?php endif; ?>

                        <div class="col-12 <?= $isParent
                            ? 'col-md-4' : 'col-md-8' ?>">

                            <label for="days"
                                   class="form-label fw-semibold">

                                Deadline Range
                            </label>

                            <select id="days"
                                    name="days"
                                    class="form-select">

                                <?php foreach ([30, 60, 90] as $range): ?>

                                    <option value="<?= $range ?>"
                                        <?= $days === $range
                                            ? 'selected' : '' ?>>

                                        Next <?= $range ?> Days

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-12 <?= $isParent
                            ? 'col-md-3' : 'col-md-4' ?>">

                            <button type="submit"
                                    class="btn btn-success w-100">

                                <i class="bi bi-funnel me-2"
                                   aria-hidden="true"></i>

                                Apply Filter
                            </button>

                        </div>

                    </form>
                </div>
            </section>

            <!-- Deadline overview statistics -->

            <section class="mb-5"
                     aria-labelledby="overview-heading">

                <div class="d-flex flex-wrap align-items-center
                            justify-content-between gap-3 mb-3">

                    <h2 id="overview-heading" class="h3 mb-0">
                        Deadline Overview
                    </h2>

                    <span class="badge bg-light text-dark border
                                 px-3 py-2">

                        <i class="bi bi-calendar-range me-1"
                           aria-hidden="true"></i>

                        Next <?= $days ?> Days

                    </span>

                </div>

                <div class="row g-4">

                    <!-- Total deadlines -->

                    <div class="col-12 col-md-4">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-calendar-event fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="stat-label mb-2">
                                Upcoming Deadlines
                            </h3>

                            <p class="stat-number mb-2">
                                <?= number_format($totalDeadlines) ?>
                            </p>

                            <p class="small text-muted mb-0">
                                Saved scholarship deadlines within
                                the selected period.
                            </p>

                        </div>
                    </div>

                    <!-- Urgent deadlines -->

                    <div class="col-12 col-md-4">

                        <div class="stat-card h-100
                                    <?= $dueSoon > 0
                                        ? 'border border-warning' : '' ?>">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-clock-history fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="stat-label mb-2">
                                Due Within 7 Days
                            </h3>

                            <p class="stat-number mb-2
                                      <?= $dueSoon > 0
                                          ? 'text-danger' : '' ?>">

                                <?= number_format($dueSoon) ?>

                            </p>

                            <p class="small text-muted mb-0">
                                Scholarship deadlines approaching
                                within the next seven days.
                            </p>

                        </div>
                    </div>

                    <!-- Later deadlines -->

                    <div class="col-12 col-md-4">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-calendar-check fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="stat-label mb-2">
                                Later Deadlines
                            </h3>

                            <p class="stat-number mb-2">
                                <?= number_format($laterDeadlines) ?>
                            </p>

                            <p class="small text-muted mb-0">
                                Deadlines more than seven days away
                                within the selected period.
                            </p>

                        </div>
                    </div>

                </div>
            </section>

            <!-- Urgent deadline notification -->

            <?php if ($dueSoon > 0): ?>

                <div class="alert alert-warning mb-5">

                    <div class="d-flex align-items-start gap-3">

                        <i class="bi bi-exclamation-triangle fs-4"
                           aria-hidden="true"></i>

                        <div>

                            <h2 class="h5 mb-2">
                                Approaching Deadlines
                            </h2>

                            <p class="mb-0">

                                You have <?= $dueSoon ?>

                                scholarship deadline<?= $dueSoon === 1
                                    ? '' : 's' ?>

                                within the next seven days.
                                Review your application statuses
                                and complete any remaining requirements.

                            </p>

                        </div>
                    </div>
                </div>

            <?php endif; ?>

            <!-- Upcoming deadline results -->

            <section aria-labelledby="deadlines-heading">

                <div class="d-flex flex-wrap align-items-center
                            justify-content-between gap-3 mb-4">

                    <div>

                        <h2 id="deadlines-heading" class="h3 mb-2">
                            Your Upcoming Deadlines
                        </h2>

                        <p class="text-muted mb-0">
                            Review saved scholarship deadlines
                            within the next <?= $days ?> days.
                        </p>

                    </div>

                    <a href="/pages/saved_scholarships.php<?= $profileId ? '?profile_id=' . $profileId : '' ?>"
                       class="btn btn-outline-primary">

                        <i class="bi bi-bookmark me-2"
                           aria-hidden="true"></i>

                        Manage Saved Scholarships

                    </a>

                </div>

                <?php if (!$items): ?>

                    <!-- Empty deadline state -->

                    <div class="card">

                        <div class="card-body text-center p-4 p-md-5">

                            <div class="stat-icon mx-auto mb-4"
                                 style="width: 80px; height: 80px;">

                                <i class="bi bi-calendar2-check fs-1"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h4 mb-3">
                                No Upcoming Deadlines
                            </h3>

                            <p class="text-muted mb-3">

                                No saved scholarship deadlines fall
                                within the next <?= $days ?> days.

                            </p>

                            <p class="text-muted mb-4">

                                Try selecting a longer deadline range,
                                reviewing your saved scholarships or
                                exploring additional opportunities.

                            </p>

                            <div class="d-flex flex-column flex-sm-row
                                        justify-content-center gap-3">

                                <?php if ($days < 90): ?>

                                    <a href="/pages/upcoming_deadlines.php?days=90<?= $profileId ? '&amp;profile_id=' . $profileId : '' ?>"
                                       class="btn btn-success">

                                        <i class="bi bi-calendar-range me-2"
                                           aria-hidden="true"></i>

                                        View Next 90 Days

                                    </a>

                                <?php endif; ?>

                                <a href="/pages/scholarships.php"
                                   class="btn btn-outline-primary">

                                    Browse Scholarships

                                </a>

                            </div>
                        </div>
                    </div>

                <?php else: ?>

                    <div class="row g-4">

                        <?php foreach ($items as $item): ?>

                            <?php

                            $scholarshipId =
                                (int) $item['scholarship_id'];

                            $itemProfileId =
                                (int) $item['profile_id'];

                            $daysRemaining =
                                (int) $item['days_remaining'];

                            $isUrgent = $daysRemaining <= 7;

                            $applicationStatus =
                                $item['application_status'];

                            $statusClass = match ($applicationStatus) {
                                'Interested' => 'bg-secondary',
                                'In Progress' => 'bg-primary',
                                'Submitted' => 'bg-info text-dark',
                                'Awarded' => 'bg-success',
                                'Not Awarded' => 'bg-secondary',
                                default => 'bg-secondary'
                            };

                            $headingId = 'deadline-'
                                . $itemProfileId
                                . '-'
                                . $scholarshipId;

                            ?>

                            <div class="col-12 col-md-6 col-xl-4">

                                <article
                                    class="card scholarship-card h-100
                                           <?= $isUrgent
                                               ? 'border-warning' : '' ?>"
                                    aria-labelledby="<?= e($headingId) ?>">

                                    <div class="card-body
                                                d-flex flex-column p-4">

                                        <!-- Deadline priority -->

                                        <div class="d-flex flex-wrap
                                                    align-items-center
                                                    gap-2 mb-3">

                                            <?php if ($isUrgent): ?>

                                                <span class="badge bg-warning text-dark">

                                                    <i class="bi bi-exclamation-circle me-1"
                                                       aria-hidden="true"></i>

                                                    Approaching Deadline

                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-primary">

                                                    <i class="bi bi-calendar-event me-1"
                                                       aria-hidden="true"></i>

                                                    Upcoming

                                                </span>

                                            <?php endif; ?>

                                        </div>

                                        <!-- Scholarship identity -->

                                        <h3 id="<?= e($headingId) ?>"
                                            class="h5 text-break mb-3">

                                            <a href="/pages/scholarship_detail.php?id=<?= $scholarshipId ?>"
                                               class="text-decoration-none">

                                                <?= e($item['scholarship_name']) ?>

                                            </a>

                                        </h3>

                                        <!-- Child profile information -->

                                        <?php if ($isParent): ?>

                                            <div class="d-flex
                                                        align-items-center
                                                        gap-2 mb-3">

                                                <i class="bi bi-person-circle text-success"
                                                   aria-hidden="true"></i>

                                                <span class="small text-muted">
                                                    Child:
                                                </span>

                                                <span class="small fw-semibold text-break">

                                                    <?= e($item['student_name']) ?>

                                                </span>

                                            </div>

                                        <?php endif; ?>

                                        <!-- Deadline information -->

                                        <div class="rounded-3 border p-3 mb-4
                                                    <?= $isUrgent
                                                        ? 'bg-warning-subtle border-warning'
                                                        : 'bg-light' ?>">

                                            <div class="d-flex
                                                        align-items-start
                                                        gap-3">

                                                <i class="bi bi-calendar-event fs-4
                                                          <?= $isUrgent
                                                              ? 'text-dark'
                                                              : 'text-success' ?>"
                                                   aria-hidden="true"></i>

                                                <div>

                                                    <p class="small text-muted mb-1">
                                                        Application Deadline
                                                    </p>

                                                    <p class="fs-5 fw-bold mb-2">

                                                        <?= e(familyDeadlineLabel($item)) ?>

                                                    </p>

                                                    <div>

                                                        <?php renderDeadlineIndicator($item); ?>

                                                    </div>

                                                </div>
                                            </div>

                                        </div>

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

                                        <!-- Application status -->

                                        <div class="mb-4">

                                            <p class="small text-muted mb-2">
                                                Application Status
                                            </p>

                                            <span class="badge
                                                         <?= $statusClass ?>
                                                         px-3 py-2">

                                                <?= e($applicationStatus) ?>

                                            </span>

                                        </div>

                                        <!-- Scholarship actions -->

                                        <div class="mt-auto">

                                            <div class="d-grid gap-2">

                                                <a href="/pages/scholarship_detail.php?id=<?= $scholarshipId ?>"
                                                   class="btn btn-success">

                                                    View Details

                                                    <i class="bi bi-arrow-right ms-2"
                                                       aria-hidden="true"></i>

                                                </a>

                                                <a href="/pages/saved_scholarships.php?profile_id=<?= $itemProfileId ?>"
                                                   class="btn btn-outline-primary">

                                                    <i class="bi bi-list-check me-2"
                                                       aria-hidden="true"></i>

                                                    Manage Application

                                                </a>

                                            </div>

                                        </div>
                                    </div>

                                </article>
                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </section>

            <!-- Deadline preparation guidance -->

            <section class="card mt-5"
                     aria-labelledby="preparation-heading">

                <div class="card-body p-4">

                    <div class="d-flex align-items-center gap-3 mb-4">

                        <div class="stat-icon flex-shrink-0">

                            <i class="bi bi-list-check fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <div>

                            <h2 id="preparation-heading"
                                class="h4 mb-1">

                                Prepare Before Your Deadline

                            </h2>

                            <p class="text-muted mb-0">

                                Stay organized throughout
                                the application process.

                            </p>

                        </div>
                    </div>

                    <div class="row g-3">

                        <div class="col-12 col-md-6 col-xl-3">

                            <div class="bg-light border rounded-3
                                        p-3 h-100">

                                <i class="bi bi-file-earmark-text
                                          text-success fs-3"
                                   aria-hidden="true"></i>

                                <h3 class="h6 mt-3 mb-2">
                                    Review Requirements
                                </h3>

                                <p class="small text-muted mb-0">

                                    Confirm eligibility criteria,
                                    required documents and
                                    application instructions.

                                </p>

                            </div>
                        </div>

                        <div class="col-12 col-md-6 col-xl-3">

                            <div class="bg-light border rounded-3
                                        p-3 h-100">

                                <i class="bi bi-folder-check
                                          text-success fs-3"
                                   aria-hidden="true"></i>

                                <h3 class="h6 mt-3 mb-2">
                                    Gather Materials
                                </h3>

                                <p class="small text-muted mb-0">

                                    Prepare transcripts, essays
                                    and recommendation letters
                                    when required.

                                </p>

                            </div>
                        </div>

                        <div class="col-12 col-md-6 col-xl-3">

                            <div class="bg-light border rounded-3
                                        p-3 h-100">

                                <i class="bi bi-send-check
                                          text-success fs-3"
                                   aria-hidden="true"></i>

                                <h3 class="h6 mt-3 mb-2">
                                    Submit Early
                                </h3>

                                <p class="small text-muted mb-0">

                                    Complete applications before
                                    the deadline to avoid
                                    last-minute issues.

                                </p>

                            </div>
                        </div>

                        <div class="col-12 col-md-6 col-xl-3">

                            <div class="bg-light border rounded-3
                                        p-3 h-100">

                                <i class="bi bi-check2-square
                                          text-success fs-3"
                                   aria-hidden="true"></i>

                                <h3 class="h6 mt-3 mb-2">
                                    Update Your Status
                                </h3>

                                <p class="small text-muted mb-0">

                                    Keep your saved scholarship
                                    application statuses accurate
                                    and up to date.

                                </p>

                            </div>
                        </div>

                    </div>

                    <div class="alert alert-info mt-4 mb-0">

                        <i class="bi bi-info-circle me-2"
                           aria-hidden="true"></i>

                        This dashboard displays saved scholarships
                        with known deadlines within the selected
                        date range. Always verify application dates
                        directly with the official scholarship provider.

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

                                Stay on Track

                            </h2>

                            <p class="text-muted mb-0">

                                Review your saved scholarships,
                                discover personalized matches
                                and continue exploring educational
                                funding opportunities.

                            </p>

                        </div>

                        <div class="col-lg-5">

                            <div class="d-grid gap-2">

                                <a href="/pages/saved_scholarships.php<?= $profileId ? '?profile_id=' . $profileId : '' ?>"
                                   class="btn btn-outline-primary">

                                    <i class="bi bi-bookmark me-2"
                                       aria-hidden="true"></i>

                                    Saved Scholarships

                                </a>

                                <a href="/pages/my_matches.php<?= $profileId ? '?profile_id=' . $profileId : '' ?>"
                                   class="btn btn-outline-primary">

                                    <i class="bi bi-stars me-2"
                                       aria-hidden="true"></i>

                                    My Matches

                                </a>

                            </div>
                        </div>

                    </div>
                </div>
            </section>

        <?php endif; ?>

    </div>

</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

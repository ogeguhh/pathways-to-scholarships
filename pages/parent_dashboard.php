<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Parent Dashboard
 */

require_once dirname(__DIR__) . '/includes/deadline_service.php';

// This dashboard is restricted specifically to Parent accounts.

require_role('Parent');

$user = current_user();
$pdo = getDBConnection();
$userId = (int) $user['user_id'];

// Retrieve owned child profiles and saved scholarships.

$profiles = familyProfiles($pdo, $userId);

$items = familySavedItems($pdo, $userId);

$upcoming = familySavedItems(
    $pdo,
    $userId,
    null,
    30
);

$dueSoon = count(array_filter(
    $upcoming,
    fn($item) => (int) $item['days_remaining'] <= 7
));

// Group saved scholarships by their owned child profile.

$byProfile = [];

foreach ($items as $item) {
    $byProfile[(int) $item['profile_id']][] = $item;
}

// Family dashboard statistics.

$summary = [
    [
        'label' => 'Child Profiles',
        'value' => count($profiles),
        'icon' => 'bi-people',
        'description' => 'Student profiles managed by your account.'
    ],
    [
        'label' => 'Saved Scholarships',
        'value' => count($items),
        'icon' => 'bi-bookmark-star',
        'description' => 'Scholarships saved across all children.'
    ],
    [
        'label' => 'Deadlines in 30 Days',
        'value' => count($upcoming),
        'icon' => 'bi-calendar-event',
        'description' => 'Upcoming family application deadlines.'
    ],
    [
        'label' => 'Due Within 7 Days',
        'value' => $dueSoon,
        'icon' => 'bi-clock-history',
        'description' => 'Deadlines requiring immediate attention.'
    ]
];

$pageTitle = 'Parent Dashboard | Pathways to Scholarships';

require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Parent dashboard hero -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">
                        Parent Account &bull; Family Scholarship Management
                    </div>

                    <h1 class="mb-3">
                        Parent Dashboard
                    </h1>

                    <p class="mb-2">
                        Welcome, <?= e($user['full_name']) ?>.
                    </p>

                    <p class="mb-4">

                        Manage your children's scholarship opportunities,
                        monitor application progress and stay informed
                        about important deadlines in one place.

                    </p>

                    <div class="d-flex flex-wrap gap-3">

                        <a href="/pages/student_profiles.php"
                           class="btn btn-light">

                            <i class="bi bi-people me-2"
                               aria-hidden="true"></i>

                            Manage Child Profiles

                        </a>

                        <a href="/pages/upcoming_deadlines.php?days=30"
                           class="btn btn-outline-light">

                            <i class="bi bi-calendar-check me-2"
                               aria-hidden="true"></i>

                            Upcoming Deadlines

                        </a>

                    </div>

                </div>

                <div class="col-lg-3 text-center d-none d-lg-block">

                    <i class="bi bi-people-fill"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>

    <div class="container py-5">

        <!-- Family overview -->

        <section class="mb-5"
                 aria-labelledby="overview-heading">

            <div class="mb-4">

                <h2 id="overview-heading" class="h3 mb-2">
                    Family Overview
                </h2>

                <p class="text-muted mb-0">

                    A summary of your children's scholarship
                    activity and upcoming application deadlines.

                </p>

            </div>

            <div class="row g-4">

                <?php foreach ($summary as $stat): ?>

                    <?php
                    $isUrgentStat =
                        $stat['label'] === 'Due Within 7 Days'
                        && $stat['value'] > 0;
                    ?>

                    <div class="col-12 col-sm-6 col-xl-3">

                        <div class="stat-card h-100
                                    <?= $isUrgentStat
                                        ? 'border border-warning'
                                        : '' ?>">

                            <div class="stat-icon mb-3">

                                <i class="bi <?= e($stat['icon']) ?> fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="stat-label mb-2">

                                <?= e($stat['label']) ?>

                            </h3>

                            <p class="stat-number mb-2
                                      <?= $isUrgentStat
                                          ? 'text-danger' : '' ?>">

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

        <!-- Urgent deadline notification -->

        <?php if ($dueSoon > 0): ?>

            <div class="alert alert-warning mb-5">

                <div class="d-flex flex-wrap
                            align-items-center
                            justify-content-between gap-3">

                    <div class="d-flex align-items-start gap-3">

                        <i class="bi bi-exclamation-triangle fs-3"
                           aria-hidden="true"></i>

                        <div>

                            <h2 class="h5 mb-2">
                                Important Family Deadlines
                            </h2>

                            <p class="mb-0">

                                Your family has <?= $dueSoon ?>

                                scholarship deadline<?= $dueSoon === 1
                                    ? '' : 's' ?>

                                within the next seven days.
                                Review the application statuses
                                and remaining requirements.

                            </p>

                        </div>

                    </div>

                    <a href="/pages/upcoming_deadlines.php?days=30"
                       class="btn btn-outline-dark">

                        Review Deadlines

                        <i class="bi bi-arrow-right ms-2"
                           aria-hidden="true"></i>

                    </a>

                </div>

            </div>

        <?php endif; ?>

        <!-- Quick actions -->

        <section class="mb-5"
                 aria-labelledby="actions-heading">

            <h2 id="actions-heading" class="h3 mb-4">
                Quick Actions
            </h2>

            <div class="row g-3">

                <div class="col-12 col-sm-6 col-xl-3">

                    <a href="/pages/student_profiles.php"
                       class="card h-100 text-decoration-none">

                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-person-vcard fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h6 mb-2">
                                Child Profiles
                            </h3>

                            <p class="small text-muted mb-3">

                                Create and manage your children's
                                academic profiles.

                            </p>

                            <span class="small fw-semibold text-success">

                                Manage Profiles

                                <i class="bi bi-arrow-right ms-1"
                                   aria-hidden="true"></i>

                            </span>

                        </div>

                    </a>

                </div>

                <div class="col-12 col-sm-6 col-xl-3">

                    <a href="/pages/my_matches.php"
                       class="card h-100 text-decoration-none">

                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-stars fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h6 mb-2">
                                Scholarship Matches
                            </h3>

                            <p class="small text-muted mb-3">

                                Discover personalized opportunities
                                for your children.

                            </p>

                            <span class="small fw-semibold text-success">

                                Explore Matches

                                <i class="bi bi-arrow-right ms-1"
                                   aria-hidden="true"></i>

                            </span>

                        </div>

                    </a>

                </div>

                <div class="col-12 col-sm-6 col-xl-3">

                    <a href="/pages/saved_scholarships.php"
                       class="card h-100 text-decoration-none">

                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-bookmark-check fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h6 mb-2">
                                Saved Scholarships
                            </h3>

                            <p class="small text-muted mb-3">

                                Review saved opportunities and
                                update application progress.

                            </p>

                            <span class="small fw-semibold text-success">

                                Manage Applications

                                <i class="bi bi-arrow-right ms-1"
                                   aria-hidden="true"></i>

                            </span>

                        </div>

                    </a>

                </div>

                <div class="col-12 col-sm-6 col-xl-3">

                    <a href="/pages/upcoming_deadlines.php"
                       class="card h-100 text-decoration-none">

                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-calendar-week fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h6 mb-2">
                                Deadline Tracker
                            </h3>

                            <p class="small text-muted mb-3">

                                Monitor important application dates
                                across all child profiles.

                            </p>

                            <span class="small fw-semibold text-success">

                                Track Deadlines

                                <i class="bi bi-arrow-right ms-1"
                                   aria-hidden="true"></i>

                            </span>

                        </div>

                    </a>

                </div>

            </div>

        </section>

        <!-- Upcoming family deadlines -->

        <section class="mb-5"
                 aria-labelledby="deadlineHeading">

            <div class="d-flex flex-wrap
                        justify-content-between
                        align-items-center gap-3 mb-4">

                <div>

                    <h2 id="deadlineHeading" class="h3 mb-2">
                        Upcoming Family Deadlines
                    </h2>

                    <p class="text-muted mb-0">

                        Application deadlines across all children
                        within the next 30 days.

                    </p>

                </div>

                <a href="/pages/upcoming_deadlines.php?days=30"
                   class="btn btn-outline-primary">

                    View All Deadlines

                    <i class="bi bi-arrow-right ms-2"
                       aria-hidden="true"></i>

                </a>

            </div>

            <?php if (!$upcoming): ?>

                <div class="card">

                    <div class="card-body text-center p-4 p-md-5">

                        <div class="stat-icon mx-auto mb-3"
                             style="width: 72px; height: 72px;">

                            <i class="bi bi-calendar2-check fs-2"
                               aria-hidden="true"></i>

                        </div>

                        <h3 class="h5 mb-2">
                            No Upcoming Family Deadlines
                        </h3>

                        <p class="text-muted mb-4">

                            No saved scholarship deadlines fall
                            within the next 30 days.

                        </p>

                        <a href="/pages/upcoming_deadlines.php?days=90"
                           class="btn btn-outline-primary">

                            View Next 90 Days

                        </a>

                    </div>

                </div>

            <?php else: ?>

                <div class="card">

                    <div class="card-body p-0">

                        <div class="list-group list-group-flush rounded-3">

                            <?php foreach ($upcoming as $item): ?>

                                <?php

                                $daysRemaining =
                                    (int) $item['days_remaining'];

                                $isUrgent = $daysRemaining <= 7;

                                ?>

                                <div class="list-group-item p-4
                                            <?= $isUrgent
                                                ? 'bg-warning-subtle'
                                                : '' ?>">

                                    <div class="d-flex flex-column
                                                flex-lg-row
                                                justify-content-between
                                                align-items-lg-center
                                                gap-3">

                                        <div class="d-flex
                                                    align-items-start
                                                    gap-3">

                                            <div class="stat-icon
                                                        flex-shrink-0">

                                                <i class="bi bi-calendar-event fs-4"
                                                   aria-hidden="true"></i>

                                            </div>

                                            <div>

                                                <h3 class="h6 text-break mb-2">

                                                    <?php if ($item['status'] === 'active'): ?>

                                                        <a href="/pages/scholarship_detail.php?id=<?= (int) $item['scholarship_id'] ?>"
                                                           class="text-decoration-none">

                                                            <?= e($item['scholarship_name']) ?>

                                                        </a>

                                                    <?php else: ?>

                                                        <?= e($item['scholarship_name']) ?>

                                                    <?php endif; ?>

                                                </h3>

                                                <p class="small text-muted mb-2">

                                                    <i class="bi bi-person me-1"
                                                       aria-hidden="true"></i>

                                                    <?= e($item['student_name']) ?>

                                                    &middot;

                                                    <?= e($item['application_status']) ?>

                                                </p>

                                                <p class="small fw-semibold mb-0">

                                                    <i class="bi bi-calendar3 me-1"
                                                       aria-hidden="true"></i>

                                                    <?= e(familyDeadlineLabel($item)) ?>

                                                </p>

                                            </div>

                                        </div>

                                        <div class="d-flex flex-wrap
                                                    align-items-center
                                                    gap-3">

                                            <div>

                                                <?php renderDeadlineIndicator($item); ?>

                                            </div>

                                            <a href="/pages/saved_scholarships.php?profile_id=<?= (int) $item['profile_id'] ?>"
                                               class="btn btn-sm btn-outline-primary">

                                                Manage Application

                                            </a>

                                        </div>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>

                </div>

            <?php endif; ?>

        </section>

        <!-- Child profiles and saved scholarships -->

        <section aria-labelledby="childrenHeading">

            <div class="d-flex flex-wrap
                        justify-content-between
                        align-items-center gap-3 mb-4">

                <div>

                    <h2 id="childrenHeading" class="h3 mb-2">
                        Children's Scholarship Progress
                    </h2>

                    <p class="text-muted mb-0">

                        Review each child's saved scholarships
                        and individual application progress.

                    </p>

                </div>

                <a href="/pages/student_profiles.php"
                   class="btn btn-success">

                    <i class="bi bi-people me-2"
                       aria-hidden="true"></i>

                    Manage Child Profiles

                </a>

            </div>

            <?php if (!$profiles): ?>

                <div class="card mb-4">

                    <div class="card-body text-center p-4 p-md-5">

                        <div class="stat-icon mx-auto mb-4"
                             style="width: 80px; height: 80px;">

                            <i class="bi bi-person-plus fs-1"
                               aria-hidden="true"></i>

                        </div>

                        <h3 class="h4 mb-3">
                            Add Your First Child Profile
                        </h3>

                        <p class="text-muted mb-4">

                            Create a child profile to receive
                            personalized scholarship matches,
                            save opportunities and track deadlines.

                        </p>

                        <a href="/pages/student_profile_form.php"
                           class="btn btn-success">

                            <i class="bi bi-plus-circle me-2"
                               aria-hidden="true"></i>

                            Add Child Profile

                        </a>

                    </div>

                </div>

            <?php endif; ?>

            <?php foreach ($profiles as $profile): ?>

                <?php

                $pid = (int) $profile['profile_id'];

                $childItems = $byProfile[$pid] ?? [];

                $childSavedCount = count($childItems);

                $childUpcoming = count(array_filter(
                    $upcoming,
                    fn($item) =>
                        (int) $item['profile_id'] === $pid
                ));

                $childDueSoon = count(array_filter(
                    $upcoming,
                    fn($item) =>
                        (int) $item['profile_id'] === $pid
                        && (int) $item['days_remaining'] <= 7
                ));

                $childHeadingId = 'child-heading-' . $pid;

                ?>

                <article class="card mb-4"
                         aria-labelledby="<?= e($childHeadingId) ?>">

                    <!-- Child profile header -->

                    <div class="card-header bg-white p-4">

                        <div class="d-flex flex-column
                                    flex-xl-row
                                    justify-content-between
                                    align-items-xl-center gap-3">

                            <div class="d-flex
                                        align-items-center gap-3">

                                <div class="stat-icon flex-shrink-0"
                                     style="width: 58px; height: 58px;">

                                    <i class="bi bi-person-circle fs-3"
                                       aria-hidden="true"></i>

                                </div>

                                <div>

                                    <h3 id="<?= e($childHeadingId) ?>"
                                        class="h4 text-break mb-2">

                                        <?= e($profile['student_name']) ?>

                                    </h3>

                                    <div class="d-flex flex-wrap
                                                gap-3 small text-muted">

                                        <span>

                                            <i class="bi bi-geo-alt me-1"
                                               aria-hidden="true"></i>

                                            <?= e($profile['state_name']) ?>

                                        </span>

                                        <span>

                                            <i class="bi bi-book me-1"
                                               aria-hidden="true"></i>

                                            Grade <?= (int) $profile['grade_number'] ?>

                                        </span>

                                    </div>

                                </div>

                            </div>

                            <div class="d-flex flex-wrap gap-2">

                                <a href="/pages/student_profile_form.php?id=<?= $pid ?>"
                                   class="btn btn-sm btn-outline-secondary">

                                    <i class="bi bi-pencil me-1"
                                       aria-hidden="true"></i>

                                    Edit Profile

                                </a>

                                <a href="/pages/my_matches.php?profile_id=<?= $pid ?>"
                                   class="btn btn-sm btn-success">

                                    <i class="bi bi-stars me-1"
                                       aria-hidden="true"></i>

                                    View Matches

                                </a>

                                <a href="/pages/saved_scholarships.php?profile_id=<?= $pid ?>"
                                   class="btn btn-sm btn-outline-primary">

                                    <i class="bi bi-bookmark me-1"
                                       aria-hidden="true"></i>

                                    Manage Applications

                                </a>

                            </div>

                        </div>

                    </div>

                    <div class="card-body p-4">

                        <!-- Individual child statistics -->

                        <div class="row g-3 mb-4">

                            <div class="col-12 col-sm-4">

                                <div class="bg-light border
                                            rounded-3 p-3 h-100">

                                    <p class="small text-muted mb-1">
                                        Saved Scholarships
                                    </p>

                                    <p class="fs-3 fw-bold
                                              text-success mb-0">

                                        <?= number_format($childSavedCount) ?>

                                    </p>

                                </div>

                            </div>

                            <div class="col-12 col-sm-4">

                                <div class="bg-light border
                                            rounded-3 p-3 h-100">

                                    <p class="small text-muted mb-1">
                                        Deadlines in 30 Days
                                    </p>

                                    <p class="fs-3 fw-bold mb-0">

                                        <?= number_format($childUpcoming) ?>

                                    </p>

                                </div>

                            </div>

                            <div class="col-12 col-sm-4">

                                <div class="rounded-3 border p-3 h-100
                                            <?= $childDueSoon > 0
                                                ? 'bg-warning-subtle border-warning'
                                                : 'bg-light' ?>">

                                    <p class="small text-muted mb-1">
                                        Due Within 7 Days
                                    </p>

                                    <p class="fs-3 fw-bold mb-0
                                              <?= $childDueSoon > 0
                                                  ? 'text-danger'
                                                  : '' ?>">

                                        <?= number_format($childDueSoon) ?>

                                    </p>

                                </div>

                            </div>

                        </div>

                        <div class="d-flex flex-wrap
                                    justify-content-between
                                    align-items-center gap-2 mb-3">

                            <h4 class="h5 mb-0">
                                Saved Scholarships
                            </h4>

                            <a href="/pages/upcoming_deadlines.php?profile_id=<?= $pid ?>&amp;days=30"
                               class="btn btn-sm btn-outline-primary">

                                <i class="bi bi-calendar-event me-1"
                                   aria-hidden="true"></i>

                                Child Deadlines

                            </a>

                        </div>

                        <?php if (!$childItems): ?>

                            <!-- Child empty state -->

                            <div class="bg-light border
                                        rounded-3 text-center p-4">

                                <i class="bi bi-bookmark
                                          fs-2 text-success"
                                   aria-hidden="true"></i>

                                <h5 class="h6 mt-3 mb-2">
                                    No Saved Scholarships Yet
                                </h5>

                                <p class="small text-muted mb-3">

                                    Explore personalized scholarship
                                    matches and save relevant
                                    opportunities for this child.

                                </p>

                                <a href="/pages/my_matches.php?profile_id=<?= $pid ?>"
                                   class="btn btn-sm btn-success">

                                    Explore Scholarship Matches

                                </a>

                            </div>

                        <?php else: ?>

                            <div class="list-group list-group-flush">

                                <?php foreach ($childItems as $item): ?>

                                    <?php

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

                                    ?>

                                    <div class="list-group-item px-0 py-4">

                                        <div class="d-flex flex-column
                                                    flex-lg-row
                                                    justify-content-between
                                                    align-items-lg-start
                                                    gap-3">

                                            <div>

                                                <h5 class="h6 text-break mb-2">

                                                    <?php if ($item['status'] === 'active'): ?>

                                                        <a href="/pages/scholarship_detail.php?id=<?= (int) $item['scholarship_id'] ?>"
                                                           class="text-decoration-none">

                                                            <?= e($item['scholarship_name']) ?>

                                                        </a>

                                                    <?php else: ?>

                                                        <?= e($item['scholarship_name']) ?>

                                                    <?php endif; ?>

                                                </h5>

                                                <?php if ($item['status'] !== 'active'): ?>

                                                    <span class="badge bg-secondary mb-2">
                                                        No Longer Active
                                                    </span>

                                                <?php endif; ?>

                                                <p class="small mb-2">

                                                    <strong>Deadline:</strong>

                                                    <?= e(familyDeadlineLabel($item)) ?>

                                                </p>

                                                <p class="small mb-2">

                                                    <strong>Award:</strong>

                                                    <?= e(familyAwardLabel($item)) ?>

                                                </p>

                                                <div>

                                                    <?php renderDeadlineIndicator($item); ?>

                                                </div>

                                            </div>

                                            <div class="d-flex flex-column
                                                        align-items-start
                                                        align-items-lg-end
                                                        gap-2">

                                                <span class="small text-muted">

                                                    Application Status

                                                </span>

                                                <span class="badge
                                                             <?= $statusClass ?>
                                                             px-3 py-2">

                                                    <?= e($applicationStatus) ?>

                                                </span>

                                            </div>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

        <!-- Parent guidance -->

        <section class="card mt-5"
                 aria-labelledby="guidance-heading">

            <div class="card-body p-4">

                <div class="d-flex align-items-center gap-3 mb-4">

                    <div class="stat-icon flex-shrink-0">

                        <i class="bi bi-lightbulb fs-4"
                           aria-hidden="true"></i>

                    </div>

                    <div>

                        <h2 id="guidance-heading" class="h4 mb-1">

                            Supporting Your Children's Success

                        </h2>

                        <p class="text-muted mb-0">

                            Make the most of your family
                            scholarship dashboard.

                        </p>

                    </div>

                </div>

                <div class="row g-3">

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="bg-light border
                                    rounded-3 p-3 h-100">

                            <i class="bi bi-person-check
                                      text-success fs-3"
                               aria-hidden="true"></i>

                            <h3 class="h6 mt-3 mb-2">
                                Keep Profiles Updated
                            </h3>

                            <p class="small text-muted mb-0">

                                Update grade levels, locations and
                                academic interests as your
                                children's needs change.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="bg-light border
                                    rounded-3 p-3 h-100">

                            <i class="bi bi-search
                                      text-success fs-3"
                               aria-hidden="true"></i>

                            <h3 class="h6 mt-3 mb-2">
                                Explore Opportunities
                            </h3>

                            <p class="small text-muted mb-0">

                                Review personalized matches and
                                browse additional scholarship
                                opportunities regularly.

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
                                Monitor Deadlines
                            </h3>

                            <p class="small text-muted mb-0">

                                Track upcoming deadlines and
                                help prepare application
                                materials in advance.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="bg-light border
                                    rounded-3 p-3 h-100">

                            <i class="bi bi-list-check
                                      text-success fs-3"
                               aria-hidden="true"></i>

                            <h3 class="h6 mt-3 mb-2">
                                Track Progress
                            </h3>

                            <p class="small text-muted mb-0">

                                Update application statuses
                                to maintain an organized
                                overview of family progress.

                            </p>

                        </div>

                    </div>

                </div>

                <div class="alert alert-info mt-4 mb-0">

                    <i class="bi bi-shield-check me-2"
                       aria-hidden="true"></i>

                    Your family dashboard displays child profiles
                    and saved scholarship information associated
                    with your account. Always verify scholarship
                    eligibility and deadlines with official providers.

                </div>

            </div>

        </section>

        <!-- Additional scholarship resources -->

        <section class="card mt-4"
                 aria-labelledby="resources-heading">

            <div class="card-body p-4">

                <div class="row align-items-center g-4">

                    <div class="col-lg-7">

                        <h2 id="resources-heading" class="h4 mb-2">

                            Discover More Opportunities

                        </h2>

                        <p class="text-muted mb-0">

                            Explore the scholarship database
                            and learn more about available
                            educational funding opportunities.

                        </p>

                    </div>

                    <div class="col-lg-5">

                        <div class="d-grid gap-2">

                            <a href="/pages/scholarships.php"
                               class="btn btn-success">

                                <i class="bi bi-search me-2"
                                   aria-hidden="true"></i>

                                Browse All Scholarships

                            </a>

                            <a href="/pages/scholarship_facts.php"
                               class="btn btn-outline-primary">

                                <i class="bi bi-bar-chart me-2"
                                   aria-hidden="true"></i>

                                Scholarship Facts and Statistics

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </section>

    </div>

</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

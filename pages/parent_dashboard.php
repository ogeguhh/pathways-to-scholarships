<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/deadline_service.php';

// This dashboard is restricted specifically to Parent accounts.
require_role('Parent');

$user = current_user();
$pdo = getDBConnection();
$userId = (int) $user['user_id'];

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

$summary = [
    'Child Profiles' => count($profiles),
    'Saved Scholarships' => count($items),
    'Deadlines in 30 Days' => count($upcoming),
    'Due Within 7 Days' => $dueSoon
];

$pageTitle = 'Parent Dashboard | Pathways to Scholarships';

require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/nav.php';
?>

<main class="container py-4">

    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>

            <h1>Parent Dashboard</h1>

            <p class="text-muted mb-0">
                Manage your children's scholarship progress in one place.
            </p>

        </div>

        <a href="/pages/student_profiles.php"
           class="btn btn-primary">
            Manage Child Profiles
        </a>

    </div>

    <div class="row g-3 mb-4">

        <?php foreach ($summary as $label => $value): ?>

            <div class="col-6 col-lg-3">

                <div class="card shadow-sm h-100">

                    <div class="card-body">

                        <h2 class="h6"><?= e($label) ?></h2>

                        <p class="display-6 mb-0">
                            <?= $value ?>
                        </p>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

    <section class="mb-5" aria-labelledby="deadlineHeading">

        <div class="d-flex flex-wrap justify-content-between
                    align-items-center gap-2 mb-3">

            <h2 id="deadlineHeading" class="h4 mb-0">
                Upcoming Family Deadlines
            </h2>

            <a href="/pages/upcoming_deadlines.php?days=30"
               class="btn btn-outline-primary btn-sm">
                View All Deadlines
            </a>

        </div>

        <?php if (!$upcoming): ?>

            <div class="alert alert-info">
                No family scholarship deadlines in the next 30 days.
            </div>

        <?php else: ?>

            <div class="list-group">

                <?php foreach ($upcoming as $item): ?>

                    <div class="list-group-item">

                        <div class="d-flex flex-wrap
                                    justify-content-between gap-2">

                            <div>

                                <h3 class="h6 mb-1">

                                    <a href="/pages/scholarship_detail.php?id=<?= (int) $item['scholarship_id'] ?>">
                                        <?= e($item['scholarship_name']) ?>
                                    </a>

                                </h3>

                                <p class="small mb-1">

                                    <?= e($item['student_name']) ?>

                                    &middot;

                                    <?= e($item['application_status']) ?>

                                </p>

                                <p class="mb-0">
                                    <?= e(familyDeadlineLabel($item)) ?>
                                </p>

                            </div>

                            <div>
                                <?php renderDeadlineIndicator($item); ?>
                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <section aria-labelledby="childrenHeading">

        <h2 id="childrenHeading" class="h4 mb-3">
            Children's Saved Scholarships
        </h2>

        <?php if (!$profiles): ?>

            <div class="alert alert-info">
                Add a child profile to start tracking scholarships.
            </div>

        <?php endif; ?>

        <?php foreach ($profiles as $profile): ?>

            <?php
            $pid = (int) $profile['profile_id'];
            $childItems = $byProfile[$pid] ?? [];
            ?>

            <article class="card shadow-sm mb-4">

                <div class="card-header bg-white py-3">

                    <div class="d-flex flex-wrap
                                justify-content-between gap-2">

                        <div>

                            <h3 class="h5 mb-1">
                                <?= e($profile['student_name']) ?>
                            </h3>

                            <p class="text-muted mb-0">

                                <?= e($profile['state_name']) ?>

                                &middot;

                                Grade <?= (int) $profile['grade_number'] ?>

                                &middot;

                                <?= count($childItems) ?> saved

                            </p>

                        </div>

                        <div class="d-flex flex-wrap gap-2">

                            <a class="btn btn-sm btn-outline-primary"
                               href="/pages/my_matches.php?profile_id=<?= $pid ?>">
                                My Matches
                            </a>

                            <a class="btn btn-sm btn-outline-primary"
                               href="/pages/saved_scholarships.php?profile_id=<?= $pid ?>">
                                Manage Applications
                            </a>

                        </div>

                    </div>

                </div>

                <div class="card-body">

                    <?php if (!$childItems): ?>

                        <p class="text-muted mb-0">
                            No saved scholarships for this child.
                        </p>

                    <?php else: ?>

                        <div class="list-group list-group-flush">

                            <?php foreach ($childItems as $item): ?>

                                <div class="list-group-item px-0">

                                    <h4 class="h6">

                                        <?php if ($item['status'] === 'active'): ?>

                                            <a href="/pages/scholarship_detail.php?id=<?= (int) $item['scholarship_id'] ?>">
                                                <?= e($item['scholarship_name']) ?>
                                            </a>

                                        <?php else: ?>

                                            <?= e($item['scholarship_name']) ?>

                                        <?php endif; ?>

                                    </h4>

                                    <p class="mb-1">
                                        <strong>Application Status:</strong>
                                        <?= e($item['application_status']) ?>
                                    </p>

                                    <p class="mb-1">
                                        <strong>Deadline:</strong>
                                        <?= e(familyDeadlineLabel($item)) ?>
                                    </p>

                                    <?php renderDeadlineIndicator($item); ?>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </div>

            </article>

        <?php endforeach; ?>

    </section>

</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

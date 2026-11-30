<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/deadline_service.php';

$user = requireFamilyUser();
$pdo = getDBConnection();
$userId = (int) $user['user_id'];
$isParent = $user['role_name'] === 'Parent';

$profiles = familyProfiles($pdo, $userId);

$days = familyPositiveId($_GET['days'] ?? '30');

if (!in_array($days, [30, 60, 90], true)) {
    http_response_code(400);
    exit('Invalid deadline range.');
}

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

$items = familySavedItems(
    $pdo,
    $userId,
    $profileId,
    $days
);

$dueSoon = count(array_filter(
    $items,
    fn($item) => (int) $item['days_remaining'] <= 7
));

$pageTitle = 'Upcoming Deadlines | Pathways to Scholarships';

require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/nav.php';
?>

<main class="container py-4">

    <h1>Upcoming Deadlines</h1>

    <p class="text-muted">
        Track upcoming application deadlines for your saved scholarships.
    </p>

    <?php if (!$profiles): ?>

        <div class="alert alert-info">
            Create a profile and save scholarships to track deadlines.
        </div>

        <a href="/pages/student_profiles.php"
           class="btn btn-primary">
            Manage Profiles
        </a>

    <?php else: ?>

        <form method="GET"
              action="/pages/upcoming_deadlines.php"
              class="row g-3 align-items-end mb-4">

            <?php if ($isParent): ?>

                <div class="col-12 col-md-5">

                    <label for="profile_id" class="form-label">
                        Child Profile
                    </label>

                    <select name="profile_id"
                            id="profile_id"
                            class="form-select">

                        <option value="">All Children</option>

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

            <?php endif; ?>

            <div class="col-12 col-md-4">

                <label for="days" class="form-label">
                    Deadline Range
                </label>

                <select id="days"
                        name="days"
                        class="form-select">

                    <?php foreach ([30, 60, 90] as $range): ?>

                        <option value="<?= $range ?>"
                            <?= $days === $range ? 'selected' : '' ?>>

                            Next <?= $range ?> Days

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-auto">

                <button type="submit" class="btn btn-primary">
                    Apply Filter
                </button>

            </div>

        </form>

        <div class="row g-3 mb-4">

            <div class="col-6">

                <div class="card shadow-sm h-100">

                    <div class="card-body">

                        <h2 class="h6">Upcoming Deadlines</h2>

                        <p class="display-6 mb-0">
                            <?= count($items) ?>
                        </p>

                    </div>

                </div>

            </div>

            <div class="col-6">

                <div class="card shadow-sm h-100">

                    <div class="card-body">

                        <h2 class="h6">Due Within 7 Days</h2>

                        <p class="display-6 mb-0">
                            <?= $dueSoon ?>
                        </p>

                    </div>

                </div>

            </div>

        </div>

        <?php if (!$items): ?>

            <div class="alert alert-info">

                No saved scholarship deadlines fall within
                the next <?= $days ?> days.

            </div>

        <?php else: ?>

            <div class="row g-3">

                <?php foreach ($items as $item): ?>

                    <div class="col-12 col-md-6">

                        <article class="card shadow-sm h-100
                            <?= (int) $item['days_remaining'] <= 7
                                ? 'border-warning' : '' ?>">

                            <div class="card-body">

                                <h2 class="h5">
                                    <?= e($item['scholarship_name']) ?>
                                </h2>

                                <?php if ($isParent): ?>

                                    <p class="mb-1">
                                        <strong>Child:</strong>
                                        <?= e($item['student_name']) ?>
                                    </p>

                                <?php endif; ?>

                                <p class="mb-1">
                                    <strong>Deadline:</strong>
                                    <?= e(familyDeadlineLabel($item)) ?>
                                </p>

                                <p>
                                    <?php renderDeadlineIndicator($item); ?>
                                </p>

                                <p class="mb-1">
                                    <strong>Application Status:</strong>
                                    <?= e($item['application_status']) ?>
                                </p>

                                <p>
                                    <strong>Award:</strong>
                                    <?= e(familyAwardLabel($item)) ?>
                                </p>

                                <div class="d-flex flex-wrap gap-2">

                                    <a class="btn btn-outline-primary"
                                       href="/pages/scholarship_detail.php?id=<?= (int) $item['scholarship_id'] ?>">
                                        View Details
                                    </a>

                                    <a class="btn btn-outline-secondary"
                                       href="/pages/saved_scholarships.php?profile_id=<?= (int) $item['profile_id'] ?>">
                                        Manage Application
                                    </a>

                                </div>

                            </div>

                        </article>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <a href="/pages/saved_scholarships.php"
           class="btn btn-outline-primary mt-4">
            View Saved Scholarships
        </a>

    <?php endif; ?>

</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

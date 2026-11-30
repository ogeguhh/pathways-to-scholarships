<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/saved_service.php';
require_once dirname(__DIR__) . '/includes/matching_service.php';

$user = requireFamilyUser();
$pdo = getDBConnection();
$userId = (int) $user['user_id'];

$profiles = familyProfiles($pdo, $userId);
$profileId = null;
$items = [];

if (isset($_GET['profile_id'])) {

    $profileId = familyPositiveId($_GET['profile_id']);

    if (!$profileId || !ownedProfile($pdo, $profileId, $userId)) {
        http_response_code(404);
        exit('Profile not found.');
    }

} elseif ($profiles) {

    $profileId = (int) $profiles[0]['profile_id'];
}

if ($profileId) {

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

$context = bookmarkContext($pdo);

$pageTitle = 'Saved Scholarships | Pathways to Scholarships';

require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/nav.php';
?>

<main class="container py-4">

    <h1>Saved Scholarships</h1>

    <p class="text-muted mb-4">
        View and manage scholarships saved to your selected profile.
    </p>

    <?php if (!$profiles): ?>

        <div class="alert alert-info">
            Create a profile before saving scholarships.
        </div>

        <a href="/pages/student_profiles.php"
           class="btn btn-primary">
            Manage Profiles
        </a>

    <?php else: ?>

        <?php if ($user['role_name'] === 'Parent'): ?>

            <form method="GET"
                  class="row g-2 align-items-end mb-4">

                <div class="col-md-6">

                    <label for="profile_id" class="form-label">
                        Select Child Profile
                    </label>

                    <select id="profile_id"
                            name="profile_id"
                            class="form-select">

                        <?php foreach ($profiles as $profile): ?>

                            <option value="<?= (int) $profile['profile_id'] ?>"
                                <?= (int) $profile['profile_id'] === $profileId
                                    ? 'selected' : '' ?>>

                                <?= e($profile['student_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-auto">
                    <button class="btn btn-primary" type="submit">
                        View Saved Scholarships
                    </button>
                </div>

            </form>

        <?php endif; ?>

        <div id="savedScholarshipList" class="row g-3">

            <?php if (!$items): ?>

                <div class="col-12">
                    <div class="alert alert-info">
                        No saved scholarships.
                    </div>
                </div>

            <?php endif; ?>

            <?php foreach ($items as $item): ?>

                <div class="col-12 col-md-6 saved-scholarship-item"
                     data-profile-id="<?= $profileId ?>"
                     data-scholarship-id="<?= (int) $item['scholarship_id'] ?>">

                    <article class="card shadow-sm h-100">

                        <div class="card-body">

                            <h2 class="h5">
                                <?= e($item['scholarship_name']) ?>
                            </h2>

                            <p class="text-muted">
                                <?= e($item['provider_name']) ?>
                            </p>

                            <p class="mb-1">
                                <strong>Award:</strong>
                                <?= e(familyAwardLabel($item)) ?>
                            </p>

                            <p class="mb-1">
                                <strong>Deadline:</strong>
                                <?= e(familyDeadlineLabel($item)) ?>
                            </p>

                            <div class="application-status-control mb-3"
                                 data-profile-id="<?= $profileId ?>"
                                 data-scholarship-id="<?= (int) $item['scholarship_id'] ?>"
                                 data-csrf="<?= e(csrf_token()) ?>">

                                <label class="form-label fw-semibold"
                                       for="status_<?= $profileId ?>_<?= (int) $item['scholarship_id'] ?>">
                                    Application Status
                                </label>

                                <select
                                    id="status_<?= $profileId ?>_<?= (int) $item['scholarship_id'] ?>"
                                    class="form-select application-status-select"
                                    data-previous-status="<?= e($item['application_status']) ?>">

                                    <?php foreach ([
                                        'Interested',
                                        'In Progress',
                                        'Submitted',
                                        'Awarded',
                                        'Not Awarded'
                                    ] as $statusOption): ?>

                                        <option value="<?= e($statusOption) ?>"
                                            <?= $item['application_status'] === $statusOption
                                                ? 'selected' : '' ?>>

                                            <?= e($statusOption) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <div class="application-status-message small mt-1"
                                     role="status"
                                     aria-live="polite"></div>

                            </div>

                            <?php if ($item['status'] === 'active'): ?>

                                <a class="btn btn-outline-primary mb-3"
                                   href="/pages/scholarship_detail.php?id=<?= (int) $item['scholarship_id'] ?>">
                                    View Details
                                </a>

                            <?php else: ?>

                                <p class="text-muted">
                                    This scholarship has been archived.
                                </p>

                            <?php endif; ?>

                            <?php
                            // Restrict controls to the selected profile
                            // when viewing that profile's saved list.
                            $itemContext = $context;

                            $itemContext['profiles'] = array_values(
                                array_filter(
                                    $profiles,
                                    fn($p) =>
                                        (int) $p['profile_id'] === $profileId
                                )
                            );

                            renderBookmark(
                                $itemContext,
                                (int) $item['scholarship_id'],
                                $profileId
                            );
                            ?>

                        </div>

                    </article>

                </div>

            <?php endforeach; ?>

        </div>

        <a href="/pages/scholarships.php"
           class="btn btn-outline-primary mt-4">
            Browse Scholarships
        </a>

    <?php endif; ?>

</main>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="/assets/js/scholarship_bookmarks.js"></script>
<script src="/assets/js/application_status.js"></script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

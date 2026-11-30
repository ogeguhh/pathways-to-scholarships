<?php
declare(strict_types=1);

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/family.php';

require_role(['Student', 'Parent']);

$pdo = getDBConnection();
$userId = current_user_id();
$profiles = getUserProfiles($pdo, $userId);
$profileParameter = $_GET['profile_id'] ?? null;
$selectedProfile = null;
$profileId = null;
$deadlines = [];

if ($profileParameter !== null && $profileParameter !== '') {
    $profileId = filter_var($profileParameter, FILTER_VALIDATE_INT);

    if ($profileId === false || $profileId < 1) {
        http_response_code(400);
        exit('Invalid profile ID.');
    }

    $selectedProfile = requireOwnedProfile($pdo, $userId, $profileId);
} elseif ($profiles !== []) {
    $selectedProfile = $profiles[0];
    $profileId = (int) $selectedProfile['profile_id'];
}

if ($selectedProfile !== null) {
    $stmt = $pdo->prepare(
        "SELECT
            s.scholarship_id,
            s.scholarship_name,
            s.application_deadline,
            DATEDIFF(s.application_deadline, CURRENT_DATE()) AS days_remaining,
            p.provider_name,
            ss.application_status
         FROM saved_scholarships ss
         JOIN student_profiles profile
           ON profile.profile_id = ss.profile_id
         JOIN scholarships s
           ON s.scholarship_id = ss.scholarship_id
         JOIN providers p
           ON p.provider_id = s.provider_id
         WHERE ss.profile_id = :profile_id
           AND profile.user_id = :user_id
           AND s.status = 'active'
           AND s.application_deadline >= CURRENT_DATE()
         ORDER BY s.application_deadline ASC, s.scholarship_name ASC"
    );
    $stmt->execute([
        ':profile_id' => $profileId,
        ':user_id' => $userId,
    ]);
    $deadlines = $stmt->fetchAll();
}

$pageTitle = 'Upcoming Deadlines | Pathways to Scholarships';
require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content" class="container py-5" tabindex="-1">
    <h1 class="mb-3">Upcoming Deadlines</h1>
    <p class="lead">
        Deadlines within the next 14 days are highlighted.
    </p>

    <?php if ($profiles === []): ?>
        <div class="alert alert-info">
            Create a profile and save scholarships to track deadlines.
            <a href="/pages/profiles.php">Manage profiles</a>
        </div>
    <?php else: ?>
        <form method="get" class="row g-2 align-items-end mb-4">
            <div class="col-md-6">
                <label for="profile_id" class="form-label">Student profile</label>
                <select id="profile_id" name="profile_id" class="form-select">
                    <?php foreach ($profiles as $profileOption): ?>
                        <option value="<?= (int) $profileOption['profile_id'] ?>"
                            <?= $profileId === (int) $profileOption['profile_id']
                                ? 'selected' : '' ?>>
                            <?= e($profileOption['student_name'] ?: 'Student') ?>
                            — Grade <?= (int) $profileOption['grade_number'] ?>,
                            <?= e($profileOption['state_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-outline-primary" type="submit">
                    View Deadlines
                </button>
            </div>
        </form>

        <?php if ($deadlines === []): ?>
            <div class="alert alert-info">
                No saved scholarships have an upcoming application deadline.
                <a href="/pages/my_matches.php?profile_id=<?= $profileId ?>">
                    Find matches
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Deadline</th>
                            <th>Scholarship</th>
                            <th>Provider</th>
                            <th>Status</th>
                            <th>Time remaining</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($deadlines as $item): ?>
                            <?php $daysRemaining = (int) $item['days_remaining']; ?>
                            <tr class="<?= $daysRemaining <= 14 ? 'table-warning' : '' ?>">
                                <td><?= e($item['application_deadline']) ?></td>
                                <td>
                                    <a href="/pages/scholarship_detail.php?id=<?= (int) $item['scholarship_id'] ?>&amp;profile_id=<?= $profileId ?>">
                                        <?= e($item['scholarship_name']) ?>
                                    </a>
                                </td>
                                <td><?= e($item['provider_name']) ?></td>
                                <td><?= e($item['application_status']) ?></td>
                                <td>
                                    <?php if ($daysRemaining === 0): ?>
                                        <span class="badge text-bg-danger">Due today</span>
                                    <?php elseif ($daysRemaining <= 14): ?>
                                        <span class="badge text-bg-warning">
                                            Due in <?= $daysRemaining ?> day(s)
                                        </span>
                                    <?php else: ?>
                                        <?= $daysRemaining ?> day(s)
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require_once $projectRoot . '/includes/footer.php'; ?>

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
$savedScholarships = [];
$statuses = ['Interested', 'In Progress', 'Submitted', 'Awarded', 'Not Awarded'];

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
        'SELECT
            s.scholarship_id,
            s.scholarship_name,
            s.application_deadline,
            s.award_amount_max,
            s.status AS scholarship_status,
            p.provider_name,
            ss.application_status,
            ss.saved_at
         FROM saved_scholarships ss
         JOIN student_profiles profile
           ON profile.profile_id = ss.profile_id
         JOIN scholarships s
           ON s.scholarship_id = ss.scholarship_id
         JOIN providers p
           ON p.provider_id = s.provider_id
         WHERE ss.profile_id = :profile_id
           AND profile.user_id = :user_id
         ORDER BY
            s.application_deadline IS NULL,
            s.application_deadline ASC,
            s.scholarship_name ASC'
    );
    $stmt->execute([
        ':profile_id' => $profileId,
        ':user_id' => $userId,
    ]);
    $savedScholarships = $stmt->fetchAll();
}

$pageTitle = 'Saved Scholarships | Pathways to Scholarships';
require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content" class="container py-5" tabindex="-1">
    <h1 class="mb-3">Saved Scholarships</h1>

    <?php if ($profiles === []): ?>
        <div class="alert alert-info">
            Create a profile before saving scholarships.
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
                    View Saved
                </button>
            </div>
        </form>

        <p>
            <a class="btn btn-outline-primary"
               href="/pages/upcoming_deadlines.php?profile_id=<?= $profileId ?>">
                Upcoming Deadlines
            </a>
        </p>

        <?php if ($savedScholarships === []): ?>
            <div class="alert alert-info">
                No scholarships are saved for this profile yet.
                <a href="/pages/my_matches.php?profile_id=<?= $profileId ?>">
                    Find matches
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Scholarship</th>
                            <th>Provider</th>
                            <th>Deadline</th>
                            <th>Application status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($savedScholarships as $scholarship): ?>
                            <tr>
                                <td>
                                    <a href="/pages/scholarship_detail.php?id=<?= (int) $scholarship['scholarship_id'] ?>&amp;profile_id=<?= $profileId ?>">
                                        <?= e($scholarship['scholarship_name']) ?>
                                    </a>
                                    <?php if ($scholarship['scholarship_status'] !== 'active'): ?>
                                        <span class="badge text-bg-secondary">
                                            <?= e(ucfirst($scholarship['scholarship_status'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($scholarship['provider_name']) ?></td>
                                <td>
                                    <?= e($scholarship['application_deadline'] ?? 'Not specified') ?>
                                </td>
                                <td>
                                    <select class="form-select"
                                            data-application-status
                                            data-profile-id="<?= $profileId ?>"
                                            data-scholarship-id="<?= (int) $scholarship['scholarship_id'] ?>"
                                            data-csrf-token="<?= e(csrf_token()) ?>"
                                            data-current-status="<?= e($scholarship['application_status']) ?>">
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?= e($status) ?>"
                                                <?= $scholarship['application_status'] === $status
                                                    ? 'selected' : '' ?>>
                                                <?= e($status) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="small" role="status" data-status-message></span>
                                </td>
                                <td>
                                    <?php renderScholarshipSaveControl(
                                        (int) $scholarship['scholarship_id'],
                                        $profileId,
                                        true,
                                        csrf_token()
                                    ); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<script src="/assets/js/scholarship_saves.js"></script>
<script src="/assets/js/application_status.js"></script>
<?php require_once $projectRoot . '/includes/footer.php'; ?>

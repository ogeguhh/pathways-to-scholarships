<?php
declare(strict_types=1);

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/family.php';

require_role('Parent');

$pdo = getDBConnection();
$userId = current_user_id();
$profiles = getUserProfiles($pdo, $userId);
$savedByProfile = [];

if ($profiles !== []) {
    $stmt = $pdo->prepare(
        "SELECT
            profile.profile_id,
            profile.student_name,
            profile.state_id,
            profile.grade_id,
            state.state_name,
            grade.grade_number,
            s.scholarship_id,
            s.scholarship_name,
            s.application_deadline,
            DATEDIFF(s.application_deadline, CURRENT_DATE()) AS days_remaining,
            s.status AS scholarship_status,
            p.provider_name,
            ss.application_status
         FROM student_profiles profile
         JOIN states state ON state.state_id = profile.state_id
         JOIN grade_levels grade ON grade.grade_id = profile.grade_id
         LEFT JOIN saved_scholarships ss
           ON ss.profile_id = profile.profile_id
         LEFT JOIN scholarships s
           ON s.scholarship_id = ss.scholarship_id
         LEFT JOIN providers p
           ON p.provider_id = s.provider_id
         WHERE profile.user_id = :user_id
         ORDER BY
            profile.student_name,
            s.application_deadline IS NULL,
            s.application_deadline,
            s.scholarship_name"
    );
    $stmt->execute([':user_id' => $userId]);

    foreach ($stmt->fetchAll() as $row) {
        $profileKey = (int) $row['profile_id'];
        if (!isset($savedByProfile[$profileKey])) {
            $savedByProfile[$profileKey] = [
                'profile' => [
                    'profile_id' => $profileKey,
                    'student_name' => $row['student_name'],
                    'state_name' => $row['state_name'],
                    'grade_number' => (int) $row['grade_number'],
                ],
                'items' => [],
            ];
        }

        if ($row['scholarship_id'] !== null) {
            $savedByProfile[$profileKey]['items'][] = $row;
        }
    }
}

$pageTitle = 'Parent Dashboard | Pathways to Scholarships';
require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content" class="container py-5" tabindex="-1">
    <h1 class="mb-3">Parent Dashboard</h1>
    <p class="lead">
        Review each child's saved scholarships, application status, and deadlines.
    </p>

    <p>
        <a class="btn btn-primary" href="/pages/profiles.php">
            Manage Child Profiles
        </a>
    </p>

    <?php if ($profiles === []): ?>
        <div class="alert alert-info">
            Add a child profile to start tracking matches and deadlines.
        </div>
    <?php else: ?>
        <?php foreach ($savedByProfile as $group): ?>
            <?php $profile = $group['profile']; ?>
            <section class="card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h5 mb-0">
                            <?= e($profile['student_name'] ?: 'Student') ?>
                        </h2>
                        <span class="text-muted">
                            Grade <?= $profile['grade_number'] ?>,
                            <?= e($profile['state_name']) ?>
                        </span>
                    </div>
                    <div class="d-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary"
                           href="/pages/my_matches.php?profile_id=<?= $profile['profile_id'] ?>">
                            My Matches
                        </a>
                        <a class="btn btn-sm btn-outline-primary"
                           href="/pages/upcoming_deadlines.php?profile_id=<?= $profile['profile_id'] ?>">
                            Upcoming Deadlines
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($group['items'] === []): ?>
                        <p class="mb-0">No scholarships saved for this profile.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Scholarship</th>
                                        <th>Application status</th>
                                        <th>Deadline</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($group['items'] as $item): ?>
                                        <?php
                                        $daysRemaining = $item['days_remaining'] === null
                                            ? null
                                            : (int) $item['days_remaining'];
                                        $dueSoon = $daysRemaining !== null &&
                                            $daysRemaining >= 0 &&
                                            $daysRemaining <= 14;
                                        ?>
                                        <tr class="<?= $dueSoon ? 'table-warning' : '' ?>">
                                            <td>
                                                <a href="/pages/scholarship_detail.php?id=<?= (int) $item['scholarship_id'] ?>&amp;profile_id=<?= $profile['profile_id'] ?>">
                                                    <?= e($item['scholarship_name']) ?>
                                                </a>
                                                <?php if ($item['scholarship_status'] !== 'active'): ?>
                                                    <span class="badge text-bg-secondary">
                                                        <?= e(ucfirst($item['scholarship_status'])) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= e($item['application_status']) ?></td>
                                            <td>
                                                <?= e($item['application_deadline'] ?? 'Not specified') ?>
                                                <?php if ($dueSoon && $daysRemaining === 0): ?>
                                                    <span class="badge text-bg-danger">Due today</span>
                                                <?php elseif ($dueSoon): ?>
                                                    <span class="badge text-bg-warning">
                                                        <?= $daysRemaining ?> day(s) left
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<?php require_once $projectRoot . '/includes/footer.php'; ?>

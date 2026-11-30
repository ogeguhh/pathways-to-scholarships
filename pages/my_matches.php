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

$matches = [];
$interestNames = [];

if ($selectedProfile !== null) {
    $interestStmt = $pdo->prepare(
        'SELECT f.field_name
         FROM profile_interests pi
         JOIN fields_of_study f ON f.field_id = pi.field_id
         WHERE pi.profile_id = :profile_id
         ORDER BY f.field_name'
    );
    $interestStmt->execute([':profile_id' => $profileId]);
    $interestNames = $interestStmt->fetchAll(PDO::FETCH_COLUMN);

    $matchStmt = $pdo->prepare(
        "SELECT
            s.scholarship_id,
            s.scholarship_name,
            s.official_url,
            s.national_or_state_local,
            s.award_amount_max,
            s.application_deadline,
            p.provider_name,
            st.state_name,
            CASE WHEN saved.scholarship_id IS NULL
                 THEN 0 ELSE 1 END AS is_saved
         FROM scholarships s
         JOIN providers p ON p.provider_id = s.provider_id
         LEFT JOIN states st ON st.state_id = s.state_id
         LEFT JOIN saved_scholarships saved
           ON saved.scholarship_id = s.scholarship_id
          AND saved.profile_id = :saved_profile_id
         WHERE s.status = 'active'
           AND (
                s.application_deadline IS NULL
                OR s.application_deadline >= CURRENT_DATE()
           )
           AND (
                s.state_id = :profile_state_id
                OR s.national_or_state_local = 'National'
           )
           AND (
                NOT EXISTS (
                    SELECT 1
                    FROM scholarship_grades sg_any
                    WHERE sg_any.scholarship_id = s.scholarship_id
                )
                OR EXISTS (
                    SELECT 1
                    FROM scholarship_grades sg_match
                    WHERE sg_match.scholarship_id = s.scholarship_id
                      AND sg_match.grade_id = :profile_grade_id
                )
           )
           AND (
                NOT EXISTS (
                    SELECT 1
                    FROM profile_interests pi_any
                    WHERE pi_any.profile_id = :profile_interest_check
                )
                OR NOT EXISTS (
                    SELECT 1
                    FROM scholarship_fields sf_any
                    WHERE sf_any.scholarship_id = s.scholarship_id
                )
                OR EXISTS (
                    SELECT 1
                    FROM scholarship_fields sf_match
                    JOIN profile_interests pi_match
                      ON pi_match.field_id = sf_match.field_id
                    WHERE sf_match.scholarship_id = s.scholarship_id
                      AND pi_match.profile_id = :profile_interest_match
                )
           )
         ORDER BY
            s.application_deadline IS NULL,
            s.application_deadline ASC,
            s.scholarship_name ASC"
    );
    $matchStmt->execute([
        ':saved_profile_id' => $profileId,
        ':profile_state_id' => (int) $selectedProfile['state_id'],
        ':profile_grade_id' => (int) $selectedProfile['grade_id'],
        ':profile_interest_check' => $profileId,
        ':profile_interest_match' => $profileId,
    ]);
    $matches = $matchStmt->fetchAll();
}

$pageTitle = 'My Scholarship Matches | Pathways to Scholarships';
require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content" class="container py-5" tabindex="-1">
    <h1 class="mb-3">My Scholarship Matches</h1>
    <p class="lead">
        Matches use the selected profile's state, grade, and fields of interest.
    </p>

    <?php if ($profiles === []): ?>
        <div class="alert alert-info">
            Create a profile to see personalized matches.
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
                    Show Matches
                </button>
            </div>
        </form>

        <section class="mb-4">
            <h2 class="h5">
                <?= e($selectedProfile['student_name'] ?: 'Student') ?>
                — Grade <?= (int) $selectedProfile['grade_number'] ?>,
                <?= e($selectedProfile['state_name']) ?>
            </h2>
            <p class="text-muted">
                Interests:
                <?= $interestNames === []
                    ? 'None selected'
                    : e(implode(', ', $interestNames)) ?>
            </p>
        </section>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a class="btn btn-outline-primary"
               href="/pages/saved_scholarships.php?profile_id=<?= $profileId ?>">
                View Saved Scholarships
            </a>
            <a class="btn btn-outline-primary"
               href="/pages/upcoming_deadlines.php?profile_id=<?= $profileId ?>">
                Upcoming Deadlines
            </a>
        </div>

        <h2 class="h4">Matching Scholarships (<?= count($matches) ?>)</h2>

        <?php if ($matches === []): ?>
            <div class="alert alert-info">
                No scholarships currently match this profile.
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($matches as $scholarship): ?>
                    <div class="col-md-6 col-xl-4">
                        <article class="card h-100">
                            <div class="card-body">
                                <h3 class="h5">
                                    <?= e($scholarship['scholarship_name']) ?>
                                </h3>
                                <p class="mb-1">
                                    <strong>Provider:</strong>
                                    <?= e($scholarship['provider_name']) ?>
                                </p>
                                <p class="mb-1">
                                    <strong>Type:</strong>
                                    <?= e($scholarship['national_or_state_local']) ?>
                                </p>
                                <p class="mb-1">
                                    <strong>Deadline:</strong>
                                    <?= e($scholarship['application_deadline'] ?? 'Not specified') ?>
                                </p>
                                <p class="mb-3">
                                    <strong>Award:</strong>
                                    <?= $scholarship['award_amount_max'] === null
                                        ? 'Not specified'
                                        : '$' . number_format(
                                            (float) $scholarship['award_amount_max'],
                                            2
                                        ) ?>
                                </p>
                                <a class="btn btn-sm btn-primary mb-2"
                                   href="/pages/scholarship_detail.php?id=<?= (int) $scholarship['scholarship_id'] ?>&amp;profile_id=<?= $profileId ?>">
                                    View Details
                                </a>
                                <?php renderScholarshipSaveControl(
                                    (int) $scholarship['scholarship_id'],
                                    $profileId,
                                    (bool) $scholarship['is_saved'],
                                    csrf_token()
                                ); ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<script src="/assets/js/scholarship_saves.js"></script>
<?php require_once $projectRoot . '/includes/footer.php'; ?>

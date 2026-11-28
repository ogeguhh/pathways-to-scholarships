<?php

declare(strict_types=1);

// Pathways to Scholarships
// Iteration 8: Personalized Scholarship Matches

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/interest_matching.php';

// Require authentication.
$user = current_user();

if (!$user) {
    header('Location: /pages/login.php');
    exit;
}

// Preserve Iteration 7 password security.
enforce_password_change($user);

// Only students and parents may access this page.
if (!in_array($user['role_name'], ['Student', 'Parent'], true)) {
    http_response_code(403);
    exit('403 Forbidden: You do not have permission to access this page.');
}

$pdo = getDBConnection();
$userId = (int) $user['user_id'];

$isParent = $user['role_name'] === 'Parent';

$pageTitle = 'My Matches';

// Load profiles owned by the current account.
$stmt = $pdo->prepare("
    SELECT
        sp.profile_id,
        sp.student_name,
        sp.grade_id,
        sp.state_id,
        gl.grade_number,
        st.state_name
    FROM student_profiles sp
    JOIN grade_levels gl
        ON sp.grade_id = gl.grade_id
    JOIN states st
        ON sp.state_id = st.state_id
    WHERE sp.user_id = ?
    ORDER BY sp.profile_id
");

$stmt->execute([$userId]);

$profiles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Students can only use their own scholarship profile.
if (!$isParent) {
    $profiles = array_slice($profiles, 0, 1);
}

$selectedProfile = null;
$selectedProfileId = 0;
$interests = [];
$matches = [];

// Determine which profile to use.
if (!empty($profiles)) {

    $selectedProfileId = (int) $profiles[0]['profile_id'];

    if (isset($_GET['profile_id'])) {

        $requestedId = filter_var(
            $_GET['profile_id'],
            FILTER_VALIDATE_INT
        );

        if ($requestedId === false || $requestedId < 1) {
            http_response_code(400);
            exit('Invalid profile ID.');
        }

        $selectedProfileId = $requestedId;
    }

    // Verify profile ownership.
    foreach ($profiles as $profile) {

        if ((int) $profile['profile_id'] === $selectedProfileId) {

            $selectedProfile = $profile;
            break;
        }
    }

    if (!$selectedProfile) {
        http_response_code(404);
        exit('Profile not found.');
    }

    // Load selected profile interests.
    $stmt = $pdo->prepare("
        SELECT fs.field_name
        FROM profile_interests pi
        JOIN fields_of_study fs
            ON pi.field_id = fs.field_id
        WHERE pi.profile_id = ?
        ORDER BY fs.field_name
    ");

    $stmt->execute([$selectedProfileId]);

    $interests = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Find eligible scholarships by grade, location and deadline.
    $stmt = $pdo->prepare("
        SELECT
            s.scholarship_id,
            s.scholarship_name,
            s.official_url,
            s.national_or_state_local,
            s.award_amount_min,
            s.award_amount_max,
            s.application_deadline,
            s.rolling_deadline,
            p.provider_name,
            st.state_name

        FROM scholarships s

        JOIN providers p
            ON s.provider_id = p.provider_id

        LEFT JOIN states st
            ON s.state_id = st.state_id

        WHERE s.status = 'active'

          AND (
              s.national_or_state_local = 'National'
              OR s.state_id = ?
          )

          AND (
              s.rolling_deadline = 1
              OR s.application_deadline IS NULL
              OR s.application_deadline >= CURDATE()
          )

          AND EXISTS (
              SELECT 1
              FROM scholarship_grades sg
              WHERE sg.scholarship_id = s.scholarship_id
                AND sg.grade_id = ?
          )

        ORDER BY
            s.application_deadline IS NULL,
            s.application_deadline ASC,
            s.scholarship_name ASC
    ");

    $stmt->execute([
        (int) $selectedProfile['state_id'],
        (int) $selectedProfile['grade_id']
    ]);

    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Load fields of study for matching scholarships.
    $scholarshipFields = [];

    if (!empty($matches) && !empty($interests)) {

        $scholarshipIds = array_map(
            'intval',
            array_column($matches, 'scholarship_id')
        );

        // Use batches to avoid excessively large SQL queries.
        foreach (array_chunk($scholarshipIds, 500) as $idBatch) {

            $placeholders = implode(
                ',',
                array_fill(0, count($idBatch), '?')
            );

            $stmt = $pdo->prepare("
                SELECT
                    sf.scholarship_id,
                    fs.field_name
                FROM scholarship_fields sf
                JOIN fields_of_study fs
                    ON sf.field_id = fs.field_id
                WHERE sf.scholarship_id IN ($placeholders)
            ");

            $stmt->execute($idBatch);

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $field) {

                $scholarshipFields[
                    (int) $field['scholarship_id']
                ][] = $field['field_name'];
            }
        }
    }

    // Calculate related-interest matches.
    foreach ($matches as &$scholarship) {

        $scholarshipId = (int) $scholarship['scholarship_id'];

        $fields = $scholarshipFields[$scholarshipId] ?? [];

        $matchedInterests = findRelatedInterests(
            $interests,
            $fields
        );

        $scholarship['matched_interests'] = $matchedInterests;

        $scholarship['interest_matches'] = count(
            $matchedInterests
        );
    }

    unset($scholarship);

    // Prioritize scholarships with the most related interests.
    usort($matches, function (array $a, array $b): int {

        $interestComparison =
            $b['interest_matches'] <=> $a['interest_matches'];

        if ($interestComparison !== 0) {
            return $interestComparison;
        }

        $deadlineA = $a['application_deadline'] ?? '9999-12-31';
        $deadlineB = $b['application_deadline'] ?? '9999-12-31';

        $deadlineComparison = strcmp(
            $deadlineA,
            $deadlineB
        );

        if ($deadlineComparison !== 0) {
            return $deadlineComparison;
        }

        return strcasecmp(
            $a['scholarship_name'],
            $b['scholarship_name']
        );
    });

} elseif (isset($_GET['profile_id'])) {

    http_response_code(404);
    exit('Profile not found.');
}

// Format scholarship award amounts.
function formatMatchAward(array $scholarship): string
{
    $min = $scholarship['award_amount_min'];
    $max = $scholarship['award_amount_max'];

    if ($min === null && $max === null) {
        return 'Not specified';
    }

    if ($min !== null && $max !== null) {

        if ((float) $min === (float) $max) {
            return '$' . number_format((float) $min, 2);
        }

        return '$' . number_format((float) $min, 2)
            . ' – $' . number_format((float) $max, 2);
    }

    if ($max !== null) {
        return 'Up to $' . number_format((float) $max, 2);
    }

    return 'From $' . number_format((float) $min, 2);
}

// Format scholarship deadlines.
function formatMatchDeadline(array $scholarship): string
{
    if ((int) $scholarship['rolling_deadline'] === 1) {
        return 'Rolling deadline';
    }

    if (empty($scholarship['application_deadline'])) {
        return 'Not specified';
    }

    return date(
        'F j, Y',
        strtotime($scholarship['application_deadline'])
    );
}

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';

?>

<main class="container py-5">

    <div class="mb-4">

        <h1 class="fw-bold">My Matches</h1>

        <p class="text-muted">
            Discover scholarship opportunities personalized
            to your grade level, state, and fields of interest.
        </p>

    </div>

    <?php if (empty($profiles)): ?>

        <div class="alert alert-info">

            <h2 class="h5">Create a Scholarship Profile</h2>

            <p>
                A scholarship profile is required before
                personalized recommendations can be generated.
            </p>

            <a
                href="<?= $isParent
                    ? '/pages/parent_profiles.php'
                    : '/pages/student_profile.php' ?>"
                class="btn btn-primary"
            >

                <?= $isParent
                    ? 'Create Child Profile'
                    : 'Create My Profile' ?>

            </a>

        </div>

    <?php else: ?>

        <?php if ($isParent): ?>

            <div class="card shadow-sm mb-4">

                <div class="card-body">

                    <form
                        method="GET"
                        action="/pages/my_matches.php"
                        class="row g-3 align-items-end"
                    >

                        <div class="col-md-8">

                            <label
                                for="profile_id"
                                class="form-label fw-semibold"
                            >
                                Select Child Profile
                            </label>

                            <select
                                id="profile_id"
                                name="profile_id"
                                class="form-select"
                            >

                                <?php foreach ($profiles as $profile): ?>

                                    <option
                                        value="<?= (int) $profile['profile_id'] ?>"
                                        <?= $selectedProfileId ===
                                            (int) $profile['profile_id']
                                            ? 'selected' : '' ?>
                                    >

                                        <?= e(
                                            $profile['student_name']
                                            ?? 'Child Profile'
                                        ) ?>

                                        — Grade
                                        <?= (int) $profile['grade_number'] ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-4">

                            <button
                                type="submit"
                                class="btn btn-primary w-100"
                            >
                                View Matches
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        <?php endif; ?>

        <!-- Selected profile summary -->

        <div class="card shadow-sm mb-4">

            <div class="card-header bg-white">

                <strong>Scholarship Profile</strong>

            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-4">

                        <div class="small text-muted">
                            Student
                        </div>

                        <div class="fw-semibold">

                            <?= e(
                                $selectedProfile['student_name']
                                ?? 'Student'
                            ) ?>

                        </div>

                    </div>

                    <div class="col-md-4">

                        <div class="small text-muted">
                            Grade Level
                        </div>

                        <div class="fw-semibold">

                            Grade
                            <?= (int) $selectedProfile['grade_number'] ?>

                        </div>

                    </div>

                    <div class="col-md-4">

                        <div class="small text-muted">
                            State
                        </div>

                        <div class="fw-semibold">

                            <?= e($selectedProfile['state_name']) ?>

                        </div>

                    </div>

                </div>

                <hr>

                <p class="fw-semibold mb-2">
                    Fields of Interest
                </p>

                <div class="d-flex flex-wrap gap-2 mb-3">

                    <?php if (empty($interests)): ?>

                        <span class="text-muted small">
                            No interests selected.
                        </span>

                    <?php endif; ?>

                    <?php foreach ($interests as $interest): ?>

                        <span class="badge bg-light text-dark border">

                            <?= e($interest) ?>

                        </span>

                    <?php endforeach; ?>

                </div>

                <a
                    href="<?= $isParent
                        ? '/pages/parent_profiles.php?edit=' .
                            $selectedProfileId
                        : '/pages/student_profile.php' ?>"
                    class="btn btn-outline-primary btn-sm"
                >
                    Edit Scholarship Profile
                </a>

            </div>

        </div>

        <!-- Scholarship results -->

        <div class="d-flex flex-wrap
                    justify-content-between
                    align-items-center mb-3">

            <h2 class="h4 mb-0">
                Recommended Scholarships
            </h2>

            <span class="badge bg-primary">

                <?= count($matches) ?> Matches

            </span>

        </div>

        <p class="text-muted small">

            Results are based on grade and location.
            Scholarships matching your selected or related
            fields of interest are displayed first.

        </p>

        <?php if (empty($matches)): ?>

            <div class="alert alert-info">

                <h3 class="h5">
                    No Matching Scholarships Found
                </h3>

                <p>
                    There are currently no scholarships matching
                    this profile's grade and state.
                </p>

                <a
                    href="/pages/scholarships.php"
                    class="btn btn-outline-primary"
                >
                    Browse All Scholarships
                </a>

            </div>

        <?php else: ?>

            <div class="row g-4">

                <?php foreach ($matches as $scholarship): ?>

                    <?php

                    $interestCount =
                        (int) $scholarship['interest_matches'];

                    $isNational =
                        $scholarship['national_or_state_local']
                        === 'National';

                    $officialUrl =
                        (string) $scholarship['official_url'];

                    $validUrl =
                        filter_var(
                            $officialUrl,
                            FILTER_VALIDATE_URL
                        ) !== false

                        && in_array(
                            strtolower((string) parse_url(
                                $officialUrl,
                                PHP_URL_SCHEME
                            )),
                            ['http', 'https'],
                            true
                        );

                    ?>

                    <div class="col-md-6 col-lg-4">

                        <div class="card shadow-sm h-100">

                            <div class="card-body">

                                <div class="d-flex flex-wrap
                                            gap-2 mb-3">

                                    <?php if ($interestCount > 0): ?>

                                        <span class="badge bg-success">
                                            Interest Match
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-primary">
                                            Grade &amp; Location Match
                                        </span>

                                    <?php endif; ?>

                                    <span class="badge bg-light
                                                 text-dark border">

                                        <?= $isNational
                                            ? 'National'
                                            : e(
                                                $scholarship['state_name']
                                                ?? 'State/Local'
                                            ) ?>

                                    </span>

                                </div>

                                <h3 class="h5 fw-bold">

                                    <?= e(
                                        $scholarship['scholarship_name']
                                    ) ?>

                                </h3>

                                <p class="text-muted small">

                                    <?= e(
                                        $scholarship['provider_name']
                                    ) ?>

                                </p>

                                <hr>

                                <p class="mb-2">

                                    <strong>Award:</strong>

                                    <?= e(
                                        formatMatchAward($scholarship)
                                    ) ?>

                                </p>

                                <p class="mb-2">

                                    <strong>Deadline:</strong>

                                    <?= e(
                                        formatMatchDeadline($scholarship)
                                    ) ?>

                                </p>

                                <?php if ($interestCount > 0): ?>

                                    <p class="small text-success mb-2">

                                        Matches
                                        <?= $interestCount ?>
                                        selected

                                        <?= $interestCount === 1
                                            ? 'interest'
                                            : 'interests' ?>.

                                    </p>

                                    <div class="d-flex flex-wrap gap-1">

                                        <?php foreach (
                                            $scholarship['matched_interests']
                                            as $matchedInterest
                                        ): ?>

                                            <span class="badge bg-light
                                                         text-success border">

                                                <?= e($matchedInterest) ?>

                                            </span>

                                        <?php endforeach; ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="card-footer bg-white">

                                <div class="d-flex flex-wrap gap-2">

                                    <a
                                        href="/pages/scholarship_detail.php?id=<?= (int) $scholarship['scholarship_id'] ?>"
                                        class="btn btn-primary btn-sm"
                                    >
                                        View Details
                                    </a>

                                    <?php if ($validUrl): ?>

                                        <a
                                            href="<?= e($officialUrl) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="btn btn-outline-secondary btn-sm"
                                        >
                                            Official Website
                                        </a>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <div class="alert alert-light border mt-4">

            Recommendations are based on your profile.
            Interest matches may include related academic subjects.
            Always review the scholarship's full eligibility
            requirements before applying.

        </div>

        <div class="d-flex flex-wrap gap-2 mt-4">

            <a
                href="<?= $isParent
                    ? '/pages/parent_profiles.php'
                    : '/pages/student_profile.php' ?>"
                class="btn btn-outline-primary"
            >

                <?= $isParent
                    ? 'Manage Child Profiles'
                    : 'My Scholarship Profile' ?>

            </a>

            <a
                href="/pages/scholarships.php"
                class="btn btn-outline-secondary"
            >
                Browse All Scholarships
            </a>

        </div>

    <?php endif; ?>

</main>

<?php

require_once $projectRoot . '/includes/footer.php';

?>
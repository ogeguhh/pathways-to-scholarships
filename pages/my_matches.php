<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/matching_service.php';

$user = requireFamilyUser();
$pdo = getDBConnection();
$userId = (int) $user['user_id'];

$profiles = familyProfiles($pdo, $userId);

$profileId = null;
$selectedProfile = null;
$matches = [];
$interests = [];

// Validate explicitly requested profile IDs before loading any data.
if (isset($_GET['profile_id'])) {

    $profileId = familyPositiveId($_GET['profile_id']);

    if (!$profileId ||
        !ownedProfile($pdo, $profileId, $userId)) {

        http_response_code(404);
        exit('Profile not found.');
    }

} elseif ($profiles) {

    // Select the first owned profile when no selection is provided.
    $profileId = (int) $profiles[0]['profile_id'];
}

if ($profileId) {

    foreach ($profiles as $profile) {

        if ((int) $profile['profile_id'] === $profileId) {
            $selectedProfile = $profile;
            break;
        }
    }

    if (!$selectedProfile) {
        http_response_code(404);
        exit('Profile not found.');
    }

    $stmt = $pdo->prepare("
        SELECT f.field_name
        FROM profile_interests pi
        JOIN fields_of_study f
            ON f.field_id = pi.field_id
        JOIN student_profiles sp
            ON sp.profile_id = pi.profile_id
        WHERE pi.profile_id = ?
          AND sp.user_id = ?
        ORDER BY f.field_name
    ");

    $stmt->execute([$profileId, $userId]);

    $interests = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $matches = findProfileMatches(
        $pdo, $profileId, $userId
    );
}

require_once dirname(__DIR__) . '/includes/saved_service.php';

$bookmarkData = bookmarkContext($pdo);

$pageTitle = 'My Matches | Pathways to Scholarships';

require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/nav.php';
?>

<main class="container py-4">

    <h1 class="mb-2">My Matches</h1>

    <p class="text-muted mb-4">
        Discover scholarships matching your selected profile's
        state, grade level and fields of interest.
    </p>

    <?php if (!$profiles): ?>

        <div class="alert alert-info">
            Create a student or child profile before viewing
            personalized scholarship matches.
        </div>

        <a href="/pages/student_profiles.php"
           class="btn btn-primary">
            Manage Profiles
        </a>

    <?php else: ?>

        <?php if ($user['role_name'] === 'Parent'): ?>

            <form method="GET"
                  action="/pages/my_matches.php"
                  class="row g-2 align-items-end mb-4">

                <div class="col-12 col-md-6">

                    <label for="profile_id" class="form-label">
                        Select Child Profile
                    </label>

                    <select name="profile_id"
                            id="profile_id"
                            class="form-select">

                        <?php foreach ($profiles as $profile): ?>

                            <option
                                value="<?= (int) $profile['profile_id'] ?>"
                                <?= (int) $profile['profile_id'] === $profileId
                                    ? 'selected' : '' ?>>

                                <?= e($profile['student_name']) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-auto">

                    <button type="submit" class="btn btn-primary">
                        View Matches
                    </button>

                </div>

            </form>

        <?php endif; ?>

        <section class="card shadow-sm mb-4">

            <div class="card-body">

                <h2 class="h5">
                    <?= e($selectedProfile['student_name']
                        ?: $user['full_name']) ?>
                </h2>

                <p class="mb-2">

                    <strong>State:</strong>
                    <?= e($selectedProfile['state_name']) ?>

                    <span class="mx-2">|</span>

                    <strong>Grade:</strong>
                    <?= (int) $selectedProfile['grade_number'] ?>

                </p>

                <p class="mb-2">

                    <strong>Interests:</strong>

                    <?= e(implode(', ', $interests)) ?>

                </p>

                <a href="/pages/student_profile_form.php?id=<?= $profileId ?>"
                   class="btn btn-sm btn-outline-primary">
                    Edit Profile
                </a>

            </div>

        </section>

        <section aria-labelledby="matchHeading">

            <h2 id="matchHeading" class="h4 mb-3">
                <?= count($matches) ?>
                Matching Scholarship<?= count($matches) === 1 ? '' : 's' ?>
            </h2>

            <p class="small text-muted">
                Results are sorted by nearest application deadline.
                Expired scholarships are excluded.
            </p>

            <?php if (!$matches): ?>

                <div class="alert alert-info">

                    <h3 class="h5">No matching scholarships yet</h3>

                    <p>
                        No current scholarships match all three
                        eligibility criteria for this profile.
                    </p>

                    <p class="mb-0">
                        You can update the profile's interests or
                        browse the complete scholarship directory.
                    </p>

                </div>

                <a href="/pages/scholarships.php"
                   class="btn btn-outline-primary">
                    Browse Scholarships
                </a>

            <?php else: ?>

                <div class="row g-3">

                    <?php foreach ($matches as $scholarship): ?>

                        <div class="col-12 col-md-6 col-xl-4">

                            <article class="card shadow-sm h-100">

                                <div class="card-body d-flex flex-column">

                                    <h3 class="h5">
                                        <?= e($scholarship['scholarship_name']) ?>
                                    </h3>

                                    <p class="text-muted">
                                        <?= e($scholarship['provider_name']) ?>
                                    </p>

                                    <p class="mb-1">

                                        <strong>Location:</strong>

                                        <?= e(
                                            $scholarship['national_or_state_local']
                                                === 'National'
                                            ? 'National'
                                            : $scholarship['state_name']
                                        ) ?>

                                    </p>

                                    <p class="mb-1">

                                        <strong>Award:</strong>

                                        <?= e(familyAwardLabel($scholarship)) ?>

                                    </p>

                                    <p class="mb-3">

                                        <strong>Deadline:</strong>

                                        <?= e(familyDeadlineLabel($scholarship)) ?>

                                    </p>

                                    <div class="mt-auto">

                                        <a class="btn btn-outline-primary"
                                           href="/pages/scholarship_detail.php?id=<?= (int) $scholarship['scholarship_id'] ?>">
                                            View Details
                                        </a>

                                        <div class="mt-2">
                                            <?php renderBookmark(
                                                $bookmarkData,
                                                (int) $scholarship['scholarship_id'],
                                                $profileId
                                            ); ?>
                                        </div>

                                    </div>

                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="/assets/js/scholarship_bookmarks.js"></script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

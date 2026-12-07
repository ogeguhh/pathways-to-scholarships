<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Personalized Scholarship Matches
 */

require_once dirname(__DIR__) . '/includes/matching_service.php';

$user = requireFamilyUser();

$pdo = getDBConnection();

$userId = (int) $user['user_id'];

$isParent = $user['role_name'] === 'Parent';

$profiles = familyProfiles($pdo, $userId);

$profileId = null;
$selectedProfile = null;
$matches = [];
$interests = [];

// Validate requested profile IDs before loading data.

if (isset($_GET['profile_id'])) {

    $profileId = familyPositiveId($_GET['profile_id']);

    if (!$profileId ||
        !ownedProfile($pdo, $profileId, $userId)) {

        http_response_code(404);
        exit('Profile not found.');
    }

} elseif ($profiles) {

    // Select the first owned profile by default.

    $profileId = (int) $profiles[0]['profile_id'];
}

// Load the selected profile and scholarship matches.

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

    // Retrieve academic interests for the owned profile.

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

    // Preserve the existing scholarship matching algorithm.

    $matches = findProfileMatches(
        $pdo,
        $profileId,
        $userId
    );
}

// Preserve existing scholarship bookmark functionality.

require_once dirname(__DIR__) . '/includes/saved_service.php';

$bookmarkData = bookmarkContext($pdo);

// Prepare display statistics.

$matchCount = count($matches);

$nationalCount = 0;
$stateCount = 0;

foreach ($matches as $scholarship) {

    if ($scholarship['national_or_state_local'] === 'National') {

        $nationalCount++;

    } elseif (
        $scholarship['national_or_state_local'] === 'State/Local'
    ) {

        $stateCount++;
    }
}

$pageTitle = 'My Matches | Pathways to Scholarships';

require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Page hero -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">

                        Personalized Opportunities &bull; Scholarship Matching

                    </div>

                    <h1 class="mb-3">

                        My Matches

                    </h1>

                    <p class="mb-4">

                        Discover scholarship opportunities
                        based on your selected academic
                        profile, state, grade level and
                        fields of interest.

                    </p>

                    <div class="d-flex flex-wrap gap-3">

                        <a href="/pages/student_profiles.php"
                           class="btn btn-light">

                            <i class="bi bi-person-vcard me-2"
                               aria-hidden="true"></i>

                            Manage Profiles

                        </a>

                        <a href="/pages/saved_scholarships.php"
                           class="btn btn-outline-light">

                            <i class="bi bi-bookmark me-2"
                               aria-hidden="true"></i>

                            Saved Scholarships

                        </a>

                    </div>

                </div>

                <div class="col-lg-3 text-center
                            d-none d-lg-block">

                    <i class="bi bi-stars"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>


    <div class="container py-5">

        <?php if (!$profiles): ?>

            <!-- No academic profile available -->

            <div class="card">

                <div class="card-body text-center p-5">

                    <div class="stat-icon mx-auto mb-4"
                         style="width: 80px; height: 80px;">

                        <i class="bi bi-person-plus fs-1"
                           aria-hidden="true"></i>

                    </div>

                    <h2 class="h3 mb-3">

                        Create a Profile to Get Started

                    </h2>

                    <p class="text-muted mb-4">

                        <?= $isParent
                            ? 'Create a child profile to discover scholarship opportunities based on their academic information and interests.'
                            : 'Create your student profile to discover scholarship opportunities personalized to your academic information and interests.' ?>

                    </p>

                    <div class="d-flex flex-column
                                flex-sm-row
                                justify-content-center gap-3">

                        <a href="/pages/student_profile_form.php"
                           class="btn btn-success btn-lg">

                            <i class="bi bi-person-plus me-2"
                               aria-hidden="true"></i>

                            <?= $isParent
                                ? 'Add Child Profile'
                                : 'Create Student Profile' ?>

                        </a>

                        <a href="/pages/scholarships.php"
                           class="btn btn-outline-primary btn-lg">

                            Browse Scholarships

                        </a>

                    </div>

                </div>

            </div>


        <?php else: ?>

            <!-- Parent profile selection -->

            <?php if ($isParent): ?>

                <section class="card mb-4"
                         aria-labelledby="profile-selection-heading">

                    <div class="card-body p-4">

                        <div class="d-flex align-items-center
                                    gap-3 mb-4">

                            <div class="stat-icon flex-shrink-0">

                                <i class="bi bi-people fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <div>

                                <h2 id="profile-selection-heading"
                                    class="h4 mb-1">

                                    Select a Child Profile

                                </h2>

                                <p class="text-muted mb-0">

                                    View personalized scholarship
                                    matches for each child.

                                </p>

                            </div>

                        </div>

                        <form method="GET"
                              action="/pages/my_matches.php"
                              class="row g-3 align-items-end">

                            <div class="col-12 col-md-8">

                                <label for="profile_id"
                                       class="form-label fw-semibold">

                                    Child Profile

                                </label>

                                <select
                                    name="profile_id"
                                    id="profile_id"
                                    class="form-select"
                                >

                                    <?php foreach ($profiles as $profile): ?>

                                        <option
                                            value="<?= (int) $profile['profile_id'] ?>"
                                            <?= (int) $profile['profile_id'] === $profileId
                                                ? 'selected' : '' ?>
                                        >

                                            <?= e($profile['student_name']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="col-12 col-md-4">

                                <button type="submit"
                                        class="btn btn-success w-100">

                                    <i class="bi bi-search me-2"
                                       aria-hidden="true"></i>

                                    View Matches

                                </button>

                            </div>

                        </form>

                    </div>

                </section>

            <?php endif; ?>


            <!-- Scholarship matching overview -->

            <section class="mb-5"
                     aria-labelledby="overview-heading">

                <h2 id="overview-heading"
                    class="h3 mb-3">

                    Matching Overview

                </h2>

                <div class="row g-4">

                    <!-- Total matches -->

                    <div class="col-12 col-md-4">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-stars fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <p class="stat-label mb-2">

                                Total Matches

                            </p>

                            <p class="stat-number mb-2">

                                <?= number_format($matchCount) ?>

                            </p>

                            <p class="small text-muted mb-0">

                                Scholarships matching the
                                selected academic profile.

                            </p>

                        </div>

                    </div>


                    <!-- National matches -->

                    <div class="col-12 col-md-4">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-globe-americas fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <p class="stat-label mb-2">

                                National Opportunities

                            </p>

                            <p class="stat-number mb-2">

                                <?= number_format($nationalCount) ?>

                            </p>

                            <p class="small text-muted mb-0">

                                Matching scholarships
                                classified as national.

                            </p>

                        </div>

                    </div>


                    <!-- State and local matches -->

                    <div class="col-12 col-md-4">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi bi-geo-alt fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <p class="stat-label mb-2">

                                State and Local Opportunities

                            </p>

                            <p class="stat-number mb-2">

                                <?= number_format($stateCount) ?>

                            </p>

                            <p class="small text-muted mb-0">

                                Matching scholarships
                                classified as state or local.

                            </p>

                        </div>

                    </div>

                </div>

            </section>


            <!-- Selected academic profile -->

            <section class="card mb-5"
                     aria-labelledby="selected-profile-heading">

                <div class="card-body p-4">

                    <div class="d-flex flex-wrap
                                justify-content-between
                                align-items-center gap-3 mb-4">

                        <div class="d-flex align-items-center
                                    gap-3">

                            <div class="stat-icon flex-shrink-0"
                                 style="width: 60px; height: 60px;">

                                <i class="bi bi-mortarboard fs-3"
                                   aria-hidden="true"></i>

                            </div>

                            <div>

                                <p class="small text-muted mb-1">

                                    Selected Academic Profile

                                </p>

                                <h2 id="selected-profile-heading"
                                    class="h4 text-break mb-0">

                                    <?= e(
                                        $selectedProfile['student_name']
                                        ?: $user['full_name']
                                    ) ?>

                                </h2>

                            </div>

                        </div>

                        <a href="/pages/student_profile_form.php?id=<?= $profileId ?>"
                           class="btn btn-outline-primary">

                            <i class="bi bi-pencil-square me-2"
                               aria-hidden="true"></i>

                            Edit Profile

                        </a>

                    </div>

                    <hr>

                    <div class="row g-4">

                        <!-- Profile state -->

                        <div class="col-12 col-md-3">

                            <div class="bg-light border
                                        rounded-3 p-3 h-100">

                                <i class="bi bi-geo-alt
                                          text-success fs-5"
                                   aria-hidden="true"></i>

                                <p class="small text-muted
                                          mt-2 mb-1">

                                    State

                                </p>

                                <p class="fw-semibold
                                          text-break mb-0">

                                    <?= e($selectedProfile['state_name']) ?>

                                </p>

                            </div>

                        </div>


                        <!-- Profile grade -->

                        <div class="col-12 col-md-3">

                            <div class="bg-light border
                                        rounded-3 p-3 h-100">

                                <i class="bi bi-book
                                          text-success fs-5"
                                   aria-hidden="true"></i>

                                <p class="small text-muted
                                          mt-2 mb-1">

                                    Grade Level

                                </p>

                                <p class="fw-semibold mb-0">

                                    Grade <?= (int) $selectedProfile['grade_number'] ?>

                                </p>

                            </div>

                        </div>


                        <!-- Profile interests -->

                        <div class="col-12 col-md-6">

                            <div class="bg-light border
                                        rounded-3 p-3 h-100">

                                <i class="bi bi-stars
                                          text-success fs-5"
                                   aria-hidden="true"></i>

                                <p class="small text-muted
                                          mt-2 mb-2">

                                    Fields of Interest

                                </p>

                                <?php if ($interests): ?>

                                    <div class="d-flex flex-wrap gap-2">

                                        <?php foreach ($interests as $interest): ?>

                                            <span class="badge bg-white
                                                         text-dark border
                                                         text-wrap px-3 py-2">

                                                <?= e($interest) ?>

                                            </span>

                                        <?php endforeach; ?>

                                    </div>

                                <?php else: ?>

                                    <p class="small text-muted mb-0">

                                        No academic interests selected.

                                    </p>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </div>

            </section>


            <!-- Matching scholarship results -->

            <section aria-labelledby="matchHeading">

                <div class="d-flex flex-wrap
                            justify-content-between
                            align-items-center gap-3 mb-3">

                    <div>

                        <h2 id="matchHeading"
                            class="h3 mb-2">

                            <?= number_format($matchCount) ?>

                            Matching Scholarship<?= $matchCount === 1
                                ? '' : 's' ?>

                        </h2>

                        <p class="text-muted mb-0">

                            Explore scholarship opportunities
                            relevant to the selected profile.

                        </p>

                    </div>

                    <a href="/pages/scholarships.php"
                       class="btn btn-outline-primary">

                        <i class="bi bi-search me-2"
                           aria-hidden="true"></i>

                        Browse All Scholarships

                    </a>

                </div>


                <!-- Matching information -->

                <div class="alert alert-info mb-4">

                    <div class="d-flex align-items-start gap-3">

                        <i class="bi bi-info-circle fs-5"
                           aria-hidden="true"></i>

                        <div>

                            <p class="fw-semibold mb-1">

                                About Your Results

                            </p>

                            <p class="small mb-0">

                                Results are sorted by nearest
                                application deadline. Expired
                                scholarships are excluded.

                                Matching results do not guarantee
                                eligibility or funding.

                            </p>

                        </div>

                    </div>

                </div>


                <?php if (!$matches): ?>

                    <!-- Empty matching results -->

                    <div class="card">

                        <div class="card-body text-center p-5">

                            <div class="stat-icon mx-auto mb-4"
                                 style="width: 80px; height: 80px;">

                                <i class="bi bi-search fs-1"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h4 mb-3">

                                No Matching Scholarships Yet

                            </h3>

                            <p class="text-muted">

                                No current scholarships match
                                all three eligibility criteria
                                for this profile.

                            </p>

                            <p class="text-muted mb-4">

                                You can update the profile's
                                academic interests or explore
                                the complete scholarship directory.

                            </p>

                            <div class="d-flex flex-column
                                        flex-sm-row
                                        justify-content-center gap-3">

                                <a href="/pages/student_profile_form.php?id=<?= $profileId ?>"
                                   class="btn btn-success">

                                    <i class="bi bi-pencil-square me-2"
                                       aria-hidden="true"></i>

                                    Update Profile

                                </a>

                                <a href="/pages/scholarships.php"
                                   class="btn btn-outline-primary">

                                    Browse Scholarships

                                </a>

                            </div>

                        </div>

                    </div>


                <?php else: ?>

                    <div class="row g-4">

                        <?php foreach ($matches as $scholarship): ?>

                            <?php

                            $scholarshipId =
                                (int) $scholarship['scholarship_id'];

                            $isNational =
                                $scholarship['national_or_state_local']
                                === 'National';

                            $location = $isNational
                                ? 'National'
                                : $scholarship['state_name'];

                            ?>

                            <div class="col-12 col-md-6 col-xl-4">

                                <article class="card scholarship-card
                                                h-100"
                                         aria-labelledby="match-name-<?= $scholarshipId ?>">

                                    <div class="card-body
                                                d-flex flex-column p-4">

                                        <!-- Scholarship classification -->

                                        <div class="d-flex flex-wrap
                                                    align-items-center
                                                    gap-2 mb-3">

                                            <span class="badge
                                                <?= $isNational
                                                    ? 'bg-primary'
                                                    : 'bg-success' ?>">

                                                <i class="bi <?= $isNational
                                                    ? 'bi-globe-americas'
                                                    : 'bi-geo-alt' ?> me-1"
                                                   aria-hidden="true"></i>

                                                <?= e(
                                                    $isNational
                                                        ? 'National'
                                                        : 'State / Local'
                                                ) ?>

                                            </span>

                                        </div>


                                        <!-- Scholarship identity -->

                                        <h3 id="match-name-<?= $scholarshipId ?>"
                                            class="h5 text-break mb-2">

                                            <a href="/pages/scholarship_detail.php?id=<?= $scholarshipId ?>"
                                               class="text-decoration-none">

                                                <?= e($scholarship['scholarship_name']) ?>

                                            </a>

                                        </h3>

                                        <p class="small text-muted
                                                  text-break mb-4">

                                            <i class="bi bi-building me-1"
                                               aria-hidden="true"></i>

                                            <?= e($scholarship['provider_name']) ?>

                                        </p>


                                        <!-- Award information -->

                                        <div class="bg-light border
                                                    rounded-3 p-3 mb-4">

                                            <p class="small text-muted mb-1">

                                                Scholarship Award

                                            </p>

                                            <p class="scholarship-amount
                                                      fw-bold text-break mb-0">

                                                <?= e(
                                                    familyAwardLabel(
                                                        $scholarship
                                                    )
                                                ) ?>

                                            </p>

                                        </div>


                                        <!-- Scholarship metadata -->

                                        <div class="mb-4">

                                            <div class="d-flex
                                                        align-items-start
                                                        gap-3 mb-3">

                                                <i class="bi bi-geo-alt
                                                          text-success fs-5"
                                                   aria-hidden="true"></i>

                                                <div>

                                                    <p class="small
                                                              text-muted mb-1">

                                                        Location

                                                    </p>

                                                    <p class="fw-semibold
                                                              text-break mb-0">

                                                        <?= e($location) ?>

                                                    </p>

                                                </div>

                                            </div>

                                            <div class="d-flex
                                                        align-items-start
                                                        gap-3">

                                                <i class="bi bi-calendar-event
                                                          text-success fs-5"
                                                   aria-hidden="true"></i>

                                                <div>

                                                    <p class="small
                                                              text-muted mb-1">

                                                        Application Deadline

                                                    </p>

                                                    <p class="fw-semibold
                                                              mb-0">

                                                        <?= e(
                                                            familyDeadlineLabel(
                                                                $scholarship
                                                            )
                                                        ) ?>

                                                    </p>

                                                </div>

                                            </div>

                                        </div>


                                        <!-- Scholarship actions -->

                                        <div class="mt-auto">

                                            <div class="d-grid">

                                                <a href="/pages/scholarship_detail.php?id=<?= $scholarshipId ?>"
                                                   class="btn btn-success">

                                                    View Details

                                                    <i class="bi bi-arrow-right
                                                              ms-2"
                                                       aria-hidden="true"></i>

                                                </a>

                                            </div>

                                            <div class="mt-3">

                                                <?php renderBookmark(
                                                    $bookmarkData,
                                                    $scholarshipId,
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


            <!-- Additional resources -->

            <section class="card mt-5"
                     aria-labelledby="resources-heading">

                <div class="card-body p-4">

                    <div class="row align-items-center g-4">

                        <div class="col-lg-7">

                            <div class="d-flex align-items-start
                                        gap-3">

                                <div class="stat-icon flex-shrink-0">

                                    <i class="bi bi-lightbulb fs-4"
                                       aria-hidden="true"></i>

                                </div>

                                <div>

                                    <h2 id="resources-heading"
                                        class="h4 mb-2">

                                        Make the Most of Your Matches

                                    </h2>

                                    <p class="text-muted mb-0">

                                        Save interesting scholarships,
                                        review upcoming deadlines and
                                        verify all application requirements
                                        directly with the official
                                        scholarship provider.

                                    </p>

                                </div>

                            </div>

                        </div>

                        <div class="col-lg-5">

                            <div class="d-grid gap-2">

                                <a href="/pages/saved_scholarships.php"
                                   class="btn btn-outline-primary">

                                    <i class="bi bi-bookmark me-2"
                                       aria-hidden="true"></i>

                                    Saved Scholarships

                                </a>

                                <a href="/pages/upcoming_deadlines.php"
                                   class="btn btn-outline-primary">

                                    <i class="bi bi-calendar-event me-2"
                                       aria-hidden="true"></i>

                                    Upcoming Deadlines

                                </a>

                            </div>

                        </div>

                    </div>

                </div>

            </section>

        <?php endif; ?>

    </div>

</main>

<!-- Preserve existing scholarship bookmark scripts -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="/assets/js/scholarship_bookmarks.js"></script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

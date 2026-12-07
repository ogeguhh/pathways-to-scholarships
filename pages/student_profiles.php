<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Student and Child Profile Management
 */

require_once dirname(__DIR__) . '/includes/profile_service.php';

$user = requireFamilyUser();

$pdo = getDBConnection();

$userId = (int) $user['user_id'];

$isParent = $user['role_name'] === 'Parent';

// Retrieve profiles belonging to the authenticated account.

$profiles = familyProfiles($pdo, $userId);

$profileCount = count($profiles);

$success = $_SESSION['family_success'] ?? '';
$error = $_SESSION['family_error'] ?? '';

unset($_SESSION['family_success'], $_SESSION['family_error']);

$pageTitle = $isParent ? 'Child Profiles' : 'Student Profile';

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

                        <?= $isParent
                            ? 'Parent Account &bull; Profile Management'
                            : 'Student Account &bull; Personalized Opportunities' ?>

                    </div>

                    <h1 class="mb-3">

                        <?= e($pageTitle) ?>

                    </h1>

                    <p class="mb-0">

                        <?= $isParent
                            ? 'Manage your children’s academic profiles and discover scholarship opportunities that match their educational interests.'
                            : 'Manage your academic information and discover scholarship opportunities personalized to your grade level, state and interests.' ?>

                    </p>

                    <?php if ($isParent || !$profiles): ?>

                        <a href="/pages/student_profile_form.php"
                           class="btn btn-light btn-lg mt-4">

                            <i class="bi bi-person-plus me-2"
                               aria-hidden="true"></i>

                            <?= $isParent
                                ? 'Add Child Profile'
                                : 'Create Student Profile' ?>

                        </a>

                    <?php endif; ?>

                </div>

                <div class="col-lg-3 text-center
                            d-none d-lg-block">

                    <i class="bi <?= $isParent
                        ? 'bi-people'
                        : 'bi-mortarboard' ?>"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>


    <div class="container py-5">

        <!-- Success notification -->

        <?php if ($success !== ''): ?>

            <div class="alert alert-success mb-4"
                 role="status">

                <i class="bi bi-check-circle-fill me-2"
                   aria-hidden="true"></i>

                <?= e($success) ?>

            </div>

        <?php endif; ?>


        <!-- Error notification -->

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger mb-4"
                 role="alert">

                <i class="bi bi-exclamation-circle me-2"
                   aria-hidden="true"></i>

                <?= e($error) ?>

            </div>

        <?php endif; ?>


        <!-- Profile overview -->

        <section class="mb-5"
                 aria-labelledby="overview-heading">

            <h2 id="overview-heading"
                class="h3 mb-3">

                Profile Overview

            </h2>

            <div class="row g-4">

                <!-- Profile count -->

                <div class="col-12 col-md-4">

                    <div class="stat-card h-100">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-person-vcard fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <p class="stat-label mb-2">

                            <?= $isParent
                                ? 'Child Profiles'
                                : 'Student Profiles' ?>

                        </p>

                        <p class="stat-number mb-2">

                            <?= number_format($profileCount) ?>

                        </p>

                        <p class="small text-muted mb-0">

                            Profiles associated with your account.

                        </p>

                    </div>

                </div>


                <!-- Account type -->

                <div class="col-12 col-md-4">

                    <div class="stat-card h-100">

                        <div class="stat-icon mb-3">

                            <i class="bi <?= $isParent
                                ? 'bi-people'
                                : 'bi-mortarboard' ?> fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <p class="stat-label mb-2">
                            Account Type
                        </p>

                        <p class="fs-3 fw-bold mb-2"
                           style="color: #142d4e;">

                            <?= e($user['role_name']) ?>

                        </p>

                        <p class="small text-muted mb-0">

                            <?= $isParent
                                ? 'Manage profiles for your children.'
                                : 'Manage your personal academic profile.' ?>

                        </p>

                    </div>

                </div>


                <!-- Profile availability -->

                <div class="col-12 col-md-4">

                    <div class="stat-card h-100">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-search fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <p class="stat-label mb-2">
                            Scholarship Matching
                        </p>

                        <p class="fs-3 fw-bold mb-2"
                           style="color: #142d4e;">

                            <?= $profiles
                                ? 'Available'
                                : 'Get Started' ?>

                        </p>

                        <p class="small text-muted mb-0">

                            <?= $profiles
                                ? 'Explore matches using your profiles.'
                                : 'Create a profile to explore personalized matches.' ?>

                        </p>

                    </div>

                </div>

            </div>

        </section>


        <div class="row g-4">

            <!-- Main profile management section -->

            <div class="col-lg-8">

                <section aria-labelledby="profiles-heading">

                    <div class="d-flex flex-wrap
                                justify-content-between
                                align-items-center
                                gap-3 mb-4">

                        <div>

                            <h2 id="profiles-heading"
                                class="h3 mb-1">

                                <?= $isParent
                                    ? 'Your Child Profiles'
                                    : 'Your Student Profile' ?>

                            </h2>

                            <p class="text-muted mb-0">

                                View and manage academic information.

                            </p>

                        </div>

                        <?php if ($isParent || !$profiles): ?>

                            <a href="/pages/student_profile_form.php"
                               class="btn btn-success">

                                <i class="bi bi-plus-circle me-2"
                                   aria-hidden="true"></i>

                                <?= $isParent
                                    ? 'Add Profile'
                                    : 'Create Profile' ?>

                            </a>

                        <?php endif; ?>

                    </div>


                    <?php if (!$profiles): ?>

                        <!-- Empty profile state -->

                        <div class="card">

                            <div class="card-body
                                        text-center p-5">

                                <div class="stat-icon mx-auto mb-4"
                                     style="width: 80px;
                                            height: 80px;">

                                    <i class="bi bi-person-plus fs-1"
                                       aria-hidden="true"></i>

                                </div>

                                <h3 class="h4 mb-3">

                                    <?= $isParent
                                        ? 'No Child Profiles Yet'
                                        : 'Create Your Student Profile' ?>

                                </h3>

                                <p class="text-muted mb-4">

                                    <?= $isParent
                                        ? 'Add your first child profile to explore scholarship opportunities based on their academic information and interests.'
                                        : 'Complete your student profile to discover scholarship opportunities that match your academic information and interests.' ?>

                                </p>

                                <a href="/pages/student_profile_form.php"
                                   class="btn btn-success btn-lg">

                                    <i class="bi bi-plus-circle me-2"
                                       aria-hidden="true"></i>

                                    <?= $isParent
                                        ? 'Add Child Profile'
                                        : 'Create Student Profile' ?>

                                </a>

                            </div>

                        </div>


                    <?php else: ?>

                        <div class="row g-4">

                            <?php foreach ($profiles as $profile): ?>

                                <?php

                                $profileId = (int) $profile['profile_id'];

                                // Retrieve the profile's academic interests.

                                $stmt = $pdo->prepare("
                                    SELECT f.field_name
                                    FROM profile_interests pi
                                    JOIN fields_of_study f
                                        ON f.field_id = pi.field_id
                                    WHERE pi.profile_id = ?
                                    ORDER BY f.field_name
                                ");

                                $stmt->execute([$profileId]);

                                $interests = $stmt->fetchAll(
                                    PDO::FETCH_COLUMN
                                );

                                $studentName = $profile['student_name']
                                    ?: $user['full_name'];

                                ?>

                                <div class="col-12
                                    <?= $isParent ? 'col-xl-6' : '' ?>">

                                    <article class="card h-100"
                                             aria-labelledby="profile-name-<?= $profileId ?>">

                                        <div class="card-body p-4">

                                            <!-- Profile identity -->

                                            <div class="d-flex
                                                        align-items-center
                                                        gap-3 mb-4">

                                                <div class="stat-icon
                                                            flex-shrink-0"
                                                     style="width: 60px;
                                                            height: 60px;">

                                                    <i class="bi bi-mortarboard
                                                              fs-3"
                                                       aria-hidden="true"></i>

                                                </div>

                                                <div class="flex-grow-1">

                                                    <h3 id="profile-name-<?= $profileId ?>"
                                                        class="h5 text-break mb-1">

                                                        <?= e($studentName) ?>

                                                    </h3>

                                                    <p class="small
                                                              text-muted mb-0">

                                                        <?= $isParent
                                                            ? 'Child Profile'
                                                            : 'Student Profile' ?>

                                                    </p>

                                                </div>

                                            </div>

                                            <hr>


                                            <!-- Academic information -->

                                            <div class="row g-3 mb-4">

                                                <div class="col-6">

                                                    <div class="bg-light
                                                                border
                                                                rounded-3
                                                                p-3 h-100">

                                                        <i class="bi bi-geo-alt
                                                                  text-success
                                                                  fs-5"
                                                           aria-hidden="true"></i>

                                                        <p class="small
                                                                  text-muted
                                                                  mt-2 mb-1">

                                                            State

                                                        </p>

                                                        <p class="fw-semibold
                                                                  text-break
                                                                  mb-0">

                                                            <?= e($profile['state_name']) ?>

                                                        </p>

                                                    </div>

                                                </div>

                                                <div class="col-6">

                                                    <div class="bg-light
                                                                border
                                                                rounded-3
                                                                p-3 h-100">

                                                        <i class="bi bi-book
                                                                  text-success
                                                                  fs-5"
                                                           aria-hidden="true"></i>

                                                        <p class="small
                                                                  text-muted
                                                                  mt-2 mb-1">

                                                            Grade Level

                                                        </p>

                                                        <p class="fw-semibold
                                                                  mb-0">

                                                            Grade <?= (int) $profile['grade_number'] ?>

                                                        </p>

                                                    </div>

                                                </div>

                                            </div>


                                            <!-- Fields of interest -->

                                            <div class="mb-4">

                                                <h4 class="h6 mb-3">

                                                    <i class="bi bi-stars me-2
                                                              text-success"
                                                       aria-hidden="true"></i>

                                                    Fields of Interest

                                                </h4>

                                                <?php if ($interests): ?>

                                                    <div class="d-flex
                                                                flex-wrap
                                                                gap-2">

                                                        <?php foreach ($interests as $interest): ?>

                                                            <span class="badge
                                                                         text-bg-light
                                                                         border
                                                                         text-wrap
                                                                         px-3 py-2">

                                                                <?= e($interest) ?>

                                                            </span>

                                                        <?php endforeach; ?>

                                                    </div>

                                                <?php else: ?>

                                                    <p class="small
                                                              text-muted mb-0">

                                                        No interests selected.

                                                        Edit this profile to
                                                        add academic interests.

                                                    </p>

                                                <?php endif; ?>

                                            </div>

                                        </div>


                                        <!-- Profile actions -->

                                        <div class="card-footer
                                                    bg-white
                                                    border-top
                                                    p-4">

                                            <div class="d-grid gap-2">

                                                <a href="/pages/my_matches.php?profile_id=<?= $profileId ?>"
                                                   class="btn btn-success">

                                                    <i class="bi bi-search me-2"
                                                       aria-hidden="true"></i>

                                                    View Matches

                                                </a>

                                                <a href="/pages/student_profile_form.php?id=<?= $profileId ?>"
                                                   class="btn btn-outline-primary">

                                                    <i class="bi bi-pencil-square
                                                              me-2"
                                                       aria-hidden="true"></i>

                                                    Edit Profile

                                                </a>


                                                <!-- Parent-only removal -->

                                                <?php if ($isParent): ?>

                                                    <form method="POST"
                                                          action="/pages/student_profile_delete.php"
                                                          onsubmit="return confirm('Remove this child profile and its saved scholarships?');">

                                                        <input
                                                            type="hidden"
                                                            name="csrf_token"
                                                            value="<?= e(csrf_token()) ?>"
                                                        >

                                                        <input
                                                            type="hidden"
                                                            name="profile_id"
                                                            value="<?= $profileId ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            class="btn btn-outline-danger
                                                                   w-100"
                                                        >

                                                            <i class="bi bi-trash
                                                                      me-2"
                                                               aria-hidden="true"></i>

                                                            Remove Profile

                                                        </button>

                                                    </form>

                                                <?php endif; ?>

                                            </div>

                                        </div>

                                    </article>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </section>

            </div>


            <!-- Profile guidance sidebar -->

            <aside class="col-lg-4"
                   aria-label="Profile guidance and resources">


                <!-- Matching explanation -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-lightbulb fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">
                            How Matching Works
                        </h2>

                        <p class="small text-muted">

                            Academic profile information helps
                            identify relevant scholarship opportunities.

                        </p>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <i class="bi bi-geo-alt text-success"
                               aria-hidden="true"></i>

                            <div>

                                <h3 class="h6 mb-1">
                                    State
                                </h3>

                                <p class="small text-muted mb-0">

                                    Explore opportunities relevant
                                    to your location.

                                </p>

                            </div>

                        </div>

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <i class="bi bi-book text-success"
                               aria-hidden="true"></i>

                            <div>

                                <h3 class="h6 mb-1">
                                    Grade Level
                                </h3>

                                <p class="small text-muted mb-0">

                                    Identify scholarships relevant
                                    to your current education level.

                                </p>

                            </div>

                        </div>

                        <div class="d-flex align-items-start gap-3">

                            <i class="bi bi-stars text-success"
                               aria-hidden="true"></i>

                            <div>

                                <h3 class="h6 mb-1">
                                    Academic Interests
                                </h3>

                                <p class="small text-muted mb-0">

                                    Discover opportunities related
                                    to your preferred fields of study.

                                </p>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- Quick links -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-grid fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">
                            Quick Links
                        </h2>

                        <div class="d-grid gap-2">

                            <a href="/pages/scholarships.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-search me-2"
                                   aria-hidden="true"></i>

                                Browse Scholarships

                            </a>

                            <a href="/pages/saved_scholarships.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-bookmark me-2"
                                   aria-hidden="true"></i>

                                Saved Scholarships

                            </a>

                            <a href="/pages/upcoming_deadlines.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-calendar-event me-2"
                                   aria-hidden="true"></i>

                                Upcoming Deadlines

                            </a>

                            <?php if ($isParent): ?>

                                <a href="/pages/parent_dashboard.php"
                                   class="btn btn-outline-primary text-start">

                                    <i class="bi bi-speedometer2 me-2"
                                       aria-hidden="true"></i>

                                    Parent Dashboard

                                </a>

                            <?php endif; ?>

                            <a href="/pages/profile.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-person-circle me-2"
                                   aria-hidden="true"></i>

                                Account Settings

                            </a>

                        </div>

                    </div>

                </div>


                <!-- Important information -->

                <div class="card">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-info-circle fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5">
                            Keep Your Profile Updated
                        </h2>

                        <p class="small text-muted mb-0">

                            Review your academic information
                            regularly, especially when your grade
                            level, location or interests change.

                            Scholarship matches are informational
                            and do not guarantee eligibility.
                            Always verify requirements with the
                            official scholarship provider.

                        </p>

                    </div>

                </div>

            </aside>

        </div>

    </div>

</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

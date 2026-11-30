<?php
declare(strict_types=1);

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/family.php';

require_role(['Student', 'Parent']);

$pdo = getDBConnection();
$userId = current_user_id();
$roleName = current_user_role();
$profiles = getUserProfiles($pdo, $userId);

$pageTitle = 'My Profiles | Pathways to Scholarships';
require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content" class="container py-5" tabindex="-1">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="mb-1">
                <?= $roleName === 'Parent' ? 'Child Profiles' : 'My Student Profile' ?>
            </h1>
            <p class="text-muted mb-0">
                Save a profile to get scholarship matches and track deadlines.
            </p>
        </div>

        <?php if ($roleName === 'Parent' || $profiles === []): ?>
            <a class="btn btn-primary" href="/pages/profile.php">
                <?= $roleName === 'Parent' ? 'Add Child Profile' : 'Create Profile' ?>
            </a>
        <?php endif; ?>
    </div>

    <?php if ($profiles === []): ?>
        <div class="alert alert-info">
            No profiles yet. Create one to start finding scholarships.
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($profiles as $profile): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="card h-100">
                        <div class="card-body">
                            <h2 class="h5">
                                <?= e($profile['student_name'] ?: 'Student') ?>
                            </h2>
                            <p class="mb-1">
                                Grade <?= (int) $profile['grade_number'] ?>
                            </p>
                            <p class="mb-3"><?= e($profile['state_name']) ?></p>
                            <a class="btn btn-outline-primary"
                               href="/pages/profile.php?profile_id=<?= (int) $profile['profile_id'] ?>">
                                Edit Profile
                            </a>
                            <a class="btn btn-primary"
                               href="/pages/my_matches.php?profile_id=<?= (int) $profile['profile_id'] ?>">
                                My Matches
                            </a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once $projectRoot . '/includes/footer.php'; ?>

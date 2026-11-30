<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/profile_service.php';

$user = requireFamilyUser();
$pdo = getDBConnection();
$userId = (int) $user['user_id'];
$isParent = $user['role_name'] === 'Parent';

$profiles = familyProfiles($pdo, $userId);

$success = $_SESSION['family_success'] ?? '';
$error = $_SESSION['family_error'] ?? '';

unset($_SESSION['family_success'], $_SESSION['family_error']);

$pageTitle = $isParent ? 'Child Profiles' : 'Student Profile';

require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/nav.php';
?>

<main class="container py-4">

    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>
            <h1><?= e($pageTitle) ?></h1>

            <p class="text-muted mb-0">
                <?= $isParent
                    ? 'Manage scholarship eligibility profiles for your children.'
                    : 'Manage your grade level, state and scholarship interests.' ?>
            </p>
        </div>

        <?php if ($isParent || !$profiles): ?>
            <a href="/pages/student_profile_form.php"
               class="btn btn-primary">
                <?= $isParent ? 'Add Child Profile' : 'Create Student Profile' ?>
            </a>
        <?php endif; ?>

    </div>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success" role="status">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if (!$profiles): ?>

        <div class="alert alert-info">
            <?= $isParent
                ? 'You have not added any child profiles yet.'
                : 'Create your student profile to personalize scholarship matching.' ?>
        </div>

    <?php else: ?>

        <div class="row g-3">

            <?php foreach ($profiles as $profile): ?>

                <?php
                $profileId = (int) $profile['profile_id'];

                $stmt = $pdo->prepare("
                    SELECT f.field_name
                    FROM profile_interests pi
                    JOIN fields_of_study f
                        ON f.field_id = pi.field_id
                    WHERE pi.profile_id = ?
                    ORDER BY f.field_name
                ");

                $stmt->execute([$profileId]);

                $interests = $stmt->fetchAll(PDO::FETCH_COLUMN);
                ?>

                <div class="col-12 col-md-6">

                    <div class="card shadow-sm h-100">

                        <div class="card-body">

                            <h2 class="h5">
                                <?= e($profile['student_name']
                                    ?: $user['full_name']) ?>
                            </h2>

                            <p class="mb-1">
                                <strong>State:</strong>
                                <?= e($profile['state_name']) ?>
                            </p>

                            <p class="mb-2">
                                <strong>Grade:</strong>
                                <?= (int) $profile['grade_number'] ?>
                            </p>

                            <p class="mb-1">
                                <strong>Fields of interest:</strong>
                            </p>

                            <?php if ($interests): ?>

                                <?php foreach ($interests as $interest): ?>
                                    <span class="badge text-bg-light
                                                 border text-wrap mb-1">
                                        <?= e($interest) ?>
                                    </span>
                                <?php endforeach; ?>

                            <?php else: ?>
                                <p class="text-muted">
                                    No interests selected.
                                </p>
                            <?php endif; ?>

                            <div class="d-flex flex-wrap gap-2 mt-3">

                                <a class="btn btn-outline-primary"
                                   href="/pages/student_profile_form.php?id=<?= $profileId ?>">
                                    Edit Profile
                                </a>

                                <a class="btn btn-primary"
                                   href="/pages/my_matches.php?profile_id=<?= $profileId ?>">
                                    View Matches
                                </a>

                                <?php if ($isParent): ?>

                                    <form method="POST"
                                          action="/pages/student_profile_delete.php"
                                          onsubmit="return confirm('Remove this child profile and its saved scholarships?');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e(csrf_token()) ?>">

                                        <input type="hidden"
                                               name="profile_id"
                                               value="<?= $profileId ?>">

                                        <button type="submit"
                                                class="btn btn-outline-danger">
                                            Remove Profile
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

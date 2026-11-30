<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/profile_service.php';

$user = requireFamilyUser();
$pdo = getDBConnection();
$userId = (int) $user['user_id'];
$isParent = $user['role_name'] === 'Parent';

$profile = null;
$profileId = null;

if (isset($_GET['id'])) {

    $profileId = familyPositiveId($_GET['id']);

    if (!$profileId ||
        !($profile = ownedProfile($pdo, $profileId, $userId))) {

        http_response_code(404);
        exit('Profile not found.');
    }

} elseif (!$isParent) {

    // Students maintain one personal eligibility profile.
    $existing = familyProfiles($pdo, $userId);

    if ($existing) {
        header('Location: /pages/student_profile_form.php?id='
            . (int) $existing[0]['profile_id']);
        exit;
    }
}

$states = familyStates($pdo);

$grades = $pdo->query("
    SELECT grade_id, grade_number
    FROM grade_levels
    WHERE grade_number BETWEEN 6 AND 12
    ORDER BY grade_number
")->fetchAll(PDO::FETCH_ASSOC);

$fields = $pdo->query("
    SELECT field_id, field_name
    FROM fields_of_study
    ORDER BY field_name
")->fetchAll(PDO::FETCH_ASSOC);

$selected = $profileId
    ? profileInterestIds($pdo, $profileId)
    : [];

$error = $_SESSION['family_error'] ?? '';
unset($_SESSION['family_error']);

$pageTitle = $profile ? 'Edit Profile' : 'Create Profile';

require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/nav.php';
?>

<main class="container py-4">

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <h1 class="mb-3"><?= e($pageTitle) ?></h1>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">

                <div class="card-body p-4">

                    <form method="POST"
                          action="/pages/student_profile_save.php">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e(csrf_token()) ?>">

                        <input type="hidden"
                               name="profile_id"
                               value="<?= $profileId ?? '' ?>">

                        <?php if ($isParent): ?>

                            <div class="mb-3">

                                <label for="student_name"
                                       class="form-label">
                                    Child Name
                                </label>

                                <input type="text"
                                       id="student_name"
                                       name="student_name"
                                       class="form-control"
                                       maxlength="150"
                                       value="<?= e($profile['student_name'] ?? '') ?>"
                                       required>

                            </div>

                        <?php else: ?>

                            <p>
                                <strong>Student:</strong>
                                <?= e($user['full_name']) ?>
                            </p>

                        <?php endif; ?>

                        <div class="mb-3">

                            <label for="state_id" class="form-label">
                                State
                            </label>

                            <select id="state_id"
                                    name="state_id"
                                    class="form-select"
                                    required>

                                <option value="">Select your state</option>

                                <?php foreach ($states as $state): ?>

                                    <option value="<?= (int) $state['state_id'] ?>"
                                        <?= (int) ($profile['state_id'] ?? 0)
                                            === (int) $state['state_id']
                                            ? 'selected' : '' ?>>

                                        <?= e($state['state_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="mb-4">

                            <label for="grade_id" class="form-label">
                                Grade Level
                            </label>

                            <select id="grade_id"
                                    name="grade_id"
                                    class="form-select"
                                    required>

                                <option value="">Select grade</option>

                                <?php foreach ($grades as $grade): ?>

                                    <option value="<?= (int) $grade['grade_id'] ?>"
                                        <?= (int) ($profile['grade_id'] ?? 0)
                                            === (int) $grade['grade_id']
                                            ? 'selected' : '' ?>>

                                        Grade <?= (int) $grade['grade_number'] ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <fieldset class="mb-4">

                            <legend class="h5">Fields of Interest</legend>

                            <p class="text-muted">
                                Select one or more fields of study.
                            </p>

                            <div class="row g-2">

                                <?php foreach ($fields as $field): ?>

                                    <?php $fid = (int) $field['field_id']; ?>

                                    <div class="col-md-6">

                                        <div class="form-check">

                                            <input type="checkbox"
                                                   class="form-check-input"
                                                   id="field_<?= $fid ?>"
                                                   name="fields[]"
                                                   value="<?= $fid ?>"
                                                   <?= in_array($fid, $selected, true)
                                                       ? 'checked' : '' ?>>

                                            <label class="form-check-label"
                                                   for="field_<?= $fid ?>">
                                                <?= e($field['field_name']) ?>
                                            </label>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </fieldset>

                        <button type="submit" class="btn btn-primary">
                            Save Profile
                        </button>

                        <a href="/pages/student_profiles.php"
                           class="btn btn-outline-secondary">
                            Cancel
                        </a>

                    </form>

                </div>

            </div>

        </div>

    </div>

</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

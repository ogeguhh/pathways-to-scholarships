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
$profileParameter = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ($_POST['profile_id'] ?? null)
    : ($_GET['profile_id'] ?? null);

if ($profileParameter !== null && $profileParameter !== '') {
    $profileId = filter_var($profileParameter, FILTER_VALIDATE_INT);

    if ($profileId === false || $profileId < 1) {
        http_response_code(400);
        exit('Invalid profile ID.');
    }
} else {
    $profileId = null;
}

$profiles = getUserProfiles($pdo, $userId);
$profile = $profileId === null
    ? null
    : requireOwnedProfile($pdo, $userId, $profileId);

$states = $pdo->query(
    "SELECT state_id, state_name
     FROM states
     WHERE state_code <> 'NA'
     ORDER BY state_name"
)->fetchAll();
$grades = $pdo->query(
    'SELECT grade_id, grade_number FROM grade_levels ORDER BY grade_number'
)->fetchAll();
$fields = $pdo->query(
    'SELECT field_id, field_name FROM fields_of_study ORDER BY field_name'
)->fetchAll();

$errors = [];
$saved = ($_GET['saved'] ?? '') === '1';
$values = [
    'student_name' => $profile['student_name'] ?? '',
    'state_id' => $profile['state_id'] ?? '',
    'grade_id' => $profile['grade_id'] ?? '',
];
$interestIds = $profile === null
    ? []
    : getProfileInterestIds($pdo, $profileId);

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'delete'
) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form expired. Please try again.';
    } elseif ($profile === null) {
        http_response_code(400);
        exit('A profile is required for this action.');
    } else {
        $delete = $pdo->prepare(
            'DELETE FROM student_profiles
             WHERE profile_id = :profile_id
               AND user_id = :user_id'
        );
        $delete->execute([
            ':profile_id' => $profileId,
            ':user_id' => $userId,
        ]);

        if ($delete->rowCount() !== 1) {
            http_response_code(404);
            exit('Profile not found.');
        }

        header('Location: /pages/profiles.php', true, 303);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'delete') {
    $values['student_name'] = trim(
        (string) ($_POST['student_name'] ?? '')
    );
    $values['state_id'] = filter_var(
        $_POST['state_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $values['grade_id'] = filter_var(
        $_POST['grade_id'] ?? null,
        FILTER_VALIDATE_INT
    );
    $rawInterestIds = $_POST['interests'] ?? [];

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form expired. Please try again.';
    }

    if (
        $values['student_name'] === '' ||
        mb_strlen($values['student_name']) > 150
    ) {
        $errors[] = 'Enter a student name of 1 to 150 characters.';
    }

    $validStateIds = array_map(
        'intval',
        array_column($states, 'state_id')
    );
    $validGradeIds = array_map(
        'intval',
        array_column($grades, 'grade_id')
    );

    if (
        !is_int($values['state_id']) ||
        !in_array($values['state_id'], $validStateIds, true)
    ) {
        $errors[] = 'Choose a valid state.';
    }

    if (
        !is_int($values['grade_id']) ||
        !in_array($values['grade_id'], $validGradeIds, true)
    ) {
        $errors[] = 'Choose a valid grade level.';
    }

    if (!is_array($rawInterestIds)) {
        $rawInterestIds = [];
        $errors[] = 'Choose valid fields of interest.';
    }

    $interestIds = [];
    foreach ($rawInterestIds as $rawInterestId) {
        $fieldId = filter_var($rawInterestId, FILTER_VALIDATE_INT);

        if ($fieldId === false || $fieldId < 1) {
            $errors[] = 'Choose valid fields of interest.';
            break;
        }

        $interestIds[] = $fieldId;
    }

    $interestIds = array_values(array_unique($interestIds));
    $validFieldIds = array_map('intval', array_column($fields, 'field_id'));

    if (array_diff($interestIds, $validFieldIds) !== []) {
        $errors[] = 'One or more selected interests are unavailable.';
    }

    if (
        $roleName === 'Student' &&
        $profile === null &&
        $profiles !== []
    ) {
        $errors[] = 'Student accounts can have only one profile.';
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();

            if ($profile === null) {
                $insert = $pdo->prepare(
                    'INSERT INTO student_profiles
                        (user_id, student_name, state_id, grade_id)
                     VALUES
                        (:user_id, :student_name, :state_id, :grade_id)'
                );
                $insert->execute([
                    ':user_id' => $userId,
                    ':student_name' => $values['student_name'],
                    ':state_id' => $values['state_id'],
                    ':grade_id' => $values['grade_id'],
                ]);
                $profileId = (int) $pdo->lastInsertId();
            } else {
                $update = $pdo->prepare(
                    'UPDATE student_profiles
                     SET student_name = :student_name,
                         state_id = :state_id,
                         grade_id = :grade_id
                     WHERE profile_id = :profile_id
                       AND user_id = :user_id'
                );
                $update->execute([
                    ':student_name' => $values['student_name'],
                    ':state_id' => $values['state_id'],
                    ':grade_id' => $values['grade_id'],
                    ':profile_id' => $profileId,
                    ':user_id' => $userId,
                ]);
            }

            $removeInterests = $pdo->prepare(
                'DELETE FROM profile_interests
                 WHERE profile_id = :profile_id'
            );
            $removeInterests->execute([':profile_id' => $profileId]);

            $addInterest = $pdo->prepare(
                'INSERT INTO profile_interests (profile_id, field_id)
                 VALUES (:profile_id, :field_id)'
            );
            foreach ($interestIds as $fieldId) {
                $addInterest->execute([
                    ':profile_id' => $profileId,
                    ':field_id' => $fieldId,
                ]);
            }

            $pdo->commit();
            header(
                'Location: /pages/profile.php?profile_id=' .
                $profileId . '&saved=1',
                true,
                303
            );
            exit;
        } catch (PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Student profile save failed: ' . $error->getMessage());
            $errors[] = 'The profile could not be saved. Please try again.';
        }
    }
}

$pageTitle = $profile === null
    ? 'Create Profile | Pathways to Scholarships'
    : 'Edit Profile | Pathways to Scholarships';
require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content" class="container py-5" style="max-width: 760px;" tabindex="-1">
    <h1 class="mb-4">
        <?= $profile === null ? 'Create Student Profile' : 'Edit Student Profile' ?>
    </h1>

    <?php if ($saved): ?>
        <div class="alert alert-success">Profile saved.</div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="card card-body">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php if ($profileId !== null): ?>
            <input type="hidden" name="profile_id" value="<?= $profileId ?>">
        <?php endif; ?>

        <label for="student_name" class="form-label">Student name</label>
        <input id="student_name" name="student_name" class="form-control mb-3"
               maxlength="150" required value="<?= e($values['student_name']) ?>">

        <label for="state_id" class="form-label">State</label>
        <select id="state_id" name="state_id" class="form-select mb-3" required>
            <option value="">Select a state</option>
            <?php foreach ($states as $state): ?>
                <option value="<?= (int) $state['state_id'] ?>"
                    <?= (int) $values['state_id'] === (int) $state['state_id']
                        ? 'selected' : '' ?>>
                    <?= e($state['state_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="grade_id" class="form-label">Grade</label>
        <select id="grade_id" name="grade_id" class="form-select mb-3" required>
            <option value="">Select a grade</option>
            <?php foreach ($grades as $grade): ?>
                <option value="<?= (int) $grade['grade_id'] ?>"
                    <?= (int) $values['grade_id'] === (int) $grade['grade_id']
                        ? 'selected' : '' ?>>
                    Grade <?= (int) $grade['grade_number'] ?>
                </option>
            <?php endforeach; ?>
        </select>

        <fieldset class="mb-4">
            <legend class="h6">Fields of interest</legend>
            <div class="row">
                <?php foreach ($fields as $field): ?>
                    <div class="col-sm-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox"
                                   name="interests[]"
                                   id="interest-<?= (int) $field['field_id'] ?>"
                                   value="<?= (int) $field['field_id'] ?>"
                                <?= in_array(
                                    (int) $field['field_id'],
                                    $interestIds,
                                    true
                                ) ? 'checked' : '' ?>>
                            <label class="form-check-label"
                                   for="interest-<?= (int) $field['field_id'] ?>">
                                <?= e($field['field_name']) ?>
                            </label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Save Profile</button>
            <a class="btn btn-outline-secondary" href="/pages/profiles.php">
                Cancel
            </a>
        </div>
    </form>

    <?php if ($profile !== null): ?>
        <form method="post" class="mt-3"
              onsubmit="return confirm('Delete this profile and its saved scholarships?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="profile_id" value="<?= $profileId ?>">
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="btn btn-outline-danger">
                Delete Profile
            </button>
        </form>
    <?php endif; ?>
</main>

<?php require_once $projectRoot . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

// Pathways to Scholarships
// Iteration 8: Student Scholarship Profile

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/profile_interests.php';

// Only students can access this page.
require_role('Student');

$pdo = getDBConnection();
$user = current_user();
$userId = (int) $user['user_id'];

$pageTitle = 'My Scholarship Profile';

$error = '';
$success = $_SESSION['student_profile_success'] ?? '';

unset($_SESSION['student_profile_success']);

// Load available grade levels.
$grades = $pdo->query("
    SELECT grade_id, grade_number
    FROM grade_levels
    ORDER BY grade_number
")->fetchAll(PDO::FETCH_ASSOC);

// Load states, excluding National.
$states = $pdo->query("
    SELECT state_id, state_name
    FROM states
    WHERE state_name <> 'National'
    ORDER BY state_name
")->fetchAll(PDO::FETCH_ASSOC);

// Load available fields of interest.
$fields = $pdo->query("
    SELECT field_id, field_name
    FROM fields_of_study
    ORDER BY field_name
")->fetchAll(PDO::FETCH_ASSOC);

// Load the student's existing scholarship profile.
$stmt = $pdo->prepare("
    SELECT profile_id, student_name, grade_id, state_id
    FROM student_profiles
    WHERE user_id = ?
    ORDER BY profile_id
    LIMIT 1
");

$stmt->execute([$userId]);

$profile = $stmt->fetch(PDO::FETCH_ASSOC);

$studentName = $profile['student_name'] ?? $user['full_name'];
$gradeId = (int) ($profile['grade_id'] ?? 0);
$stateId = (int) ($profile['state_id'] ?? 0);

$selectedInterests = [];

// Load previously selected interests.
if ($profile) {
    $stmt = $pdo->prepare("
        SELECT field_id
        FROM profile_interests
        WHERE profile_id = ?
    ");

    $stmt->execute([
        (int) $profile['profile_id']
    ]);

    $selectedInterests = array_map(
        'intval',
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    );
}

// Process profile creation or updates.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $submittedName = $_POST['student_name'] ?? '';

    $studentName = is_string($submittedName)
        ? trim($submittedName)
        : '';

    $gradeId = (int) filter_var(
        $_POST['grade_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $stateId = (int) filter_var(
        $_POST['state_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $submittedInterests = $_POST['interests'] ?? [];

    $selectedInterests = [];
    $invalidInterests = !is_array($submittedInterests);

    if (is_array($submittedInterests)) {
        foreach ($submittedInterests as $interest) {

            $id = filter_var(
                $interest,
                FILTER_VALIDATE_INT
            );

            if ($id === false || $id < 1) {
                $invalidInterests = true;
                continue;
            }

            $selectedInterests[] = $id;
        }
    }

    $selectedInterests = array_values(
        array_unique($selectedInterests)
    );

    // Validate against existing reference data.
    $validGradeIds = array_map(
        'intval',
        array_column($grades, 'grade_id')
    );

    $validStateIds = array_map(
        'intval',
        array_column($states, 'state_id')
    );

    $validFieldIds = array_map(
        'intval',
        array_column($fields, 'field_id')
    );

    if ($studentName === '' || mb_strlen($studentName) > 150) {

        $error = 'Enter a valid student name.';

    } elseif (!in_array($gradeId, $validGradeIds, true)) {

        $error = 'Please select a valid grade level.';

    } elseif (!in_array($stateId, $validStateIds, true)) {

        $error = 'Please select a valid state.';

    } elseif (
        $invalidInterests ||
        array_diff($selectedInterests, $validFieldIds)
    ) {

        $error = 'One or more selected interests are invalid.';

    } else {

        try {

            $pdo->beginTransaction();

            // Lock the user record to prevent duplicate profiles.
            $stmt = $pdo->prepare("
                SELECT user_id
                FROM users
                WHERE user_id = ?
                  AND account_status = 'active'
                  AND must_change_password = 0
                FOR UPDATE
            ");

            $stmt->execute([$userId]);

            if (!$stmt->fetchColumn()) {
                throw new RuntimeException(
                    'Account unavailable.'
                );
            }

            // Check for an existing profile inside the transaction.
            $stmt = $pdo->prepare("
                SELECT profile_id
                FROM student_profiles
                WHERE user_id = ?
                ORDER BY profile_id
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([$userId]);

            $existingProfileId = $stmt->fetchColumn();

            if ($existingProfileId !== false) {

                $profileId = (int) $existingProfileId;

                // Update the existing student profile.
                $stmt = $pdo->prepare("
                    UPDATE student_profiles
                    SET student_name = ?,
                        grade_id = ?,
                        state_id = ?
                    WHERE profile_id = ?
                      AND user_id = ?
                ");

                $stmt->execute([
                    $studentName,
                    $gradeId,
                    $stateId,
                    $profileId,
                    $userId
                ]);

            } else {

                // Create the student's first profile.
                $stmt = $pdo->prepare("
                    INSERT INTO student_profiles (
                        user_id,
                        student_name,
                        grade_id,
                        state_id
                    )
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $userId,
                    $studentName,
                    $gradeId,
                    $stateId
                ]);

                $profileId = (int) $pdo->lastInsertId();
            }

            // Replace the previous interest selections.
            $stmt = $pdo->prepare("
                DELETE FROM profile_interests
                WHERE profile_id = ?
            ");

            $stmt->execute([$profileId]);

            // Save the selected interests.
            $stmt = $pdo->prepare("
                INSERT INTO profile_interests (
                    profile_id,
                    field_id
                )
                VALUES (?, ?)
            ");

            foreach ($selectedInterests as $fieldId) {
                $stmt->execute([
                    $profileId,
                    $fieldId
                ]);
            }

            $pdo->commit();

            $_SESSION['student_profile_success'] =
                'Your scholarship profile has been saved successfully.';

            header(
                'Location: /pages/student_profile.php',
                true,
                303
            );

            exit;

        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'Student profile error: ' .
                $exception->getMessage()
            );

            $error = 'Unable to save your profile. Please try again.';
        }
    }
}

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';

?>

<main class="container py-5">

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <div class="mb-4">

                <h1 class="fw-bold">
                    My Scholarship Profile
                </h1>

                <p class="text-muted">
                    Personalize your scholarship experience by
                    selecting your grade level, state, and
                    fields of interest.
                </p>

            </div>

            <?php if ($success !== ''): ?>

                <div class="alert alert-success" role="alert">
                    <?= e($success) ?>
                </div>

            <?php endif; ?>

            <?php if ($error !== ''): ?>

                <div class="alert alert-danger" role="alert">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <div class="card shadow-sm">

                <div class="card-header bg-white">
                    <strong>Student Information</strong>
                </div>

                <div class="card-body p-4">

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e(csrf_token()) ?>"
                        >

                        <div class="mb-3">

                            <label
                                for="student_name"
                                class="form-label"
                            >
                                Student Name
                            </label>

                            <input
                                type="text"
                                id="student_name"
                                name="student_name"
                                class="form-control"
                                maxlength="150"
                                value="<?= e($studentName) ?>"
                                required
                            >

                        </div>

                        <div class="row">

                            <div class="col-md-6 mb-3">

                                <label
                                    for="grade_id"
                                    class="form-label"
                                >
                                    Grade Level
                                </label>

                                <select
                                    id="grade_id"
                                    name="grade_id"
                                    class="form-select"
                                    required
                                >

                                    <option value="">
                                        Select your grade
                                    </option>

                                    <?php foreach ($grades as $grade): ?>

                                        <option
                                            value="<?= (int) $grade['grade_id'] ?>"
                                            <?= $gradeId === (int) $grade['grade_id']
                                                ? 'selected' : '' ?>
                                        >
                                            Grade <?= (int) $grade['grade_number'] ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="col-md-6 mb-3">

                                <label
                                    for="state_id"
                                    class="form-label"
                                >
                                    State
                                </label>

                                <select
                                    id="state_id"
                                    name="state_id"
                                    class="form-select"
                                    required
                                >

                                    <option value="">
                                        Select your state
                                    </option>

                                    <?php foreach ($states as $state): ?>

                                        <option
                                            value="<?= (int) $state['state_id'] ?>"
                                            <?= $stateId === (int) $state['state_id']
                                                ? 'selected' : '' ?>
                                        >
                                            <?= e($state['state_name']) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                        </div>

                        <!-- Reusable fields of interest selector -->
                        <div class="mb-4">

                            <?php
                            renderProfileInterests(
                                $fields,
                                $selectedInterests
                            );
                            ?>

                        </div>

                        <div class="d-flex flex-wrap gap-2">

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >
                                Save Profile
                            </button>

                            <a
                                href="/pages/my_matches.php"
                                class="btn btn-outline-primary"
                            >
                                View My Matches
                            </a>

                            <a
                                href="/pages/profile.php"
                                class="btn btn-outline-secondary"
                            >
                                Account Settings
                            </a>

                        </div>

                    </form>

                </div>

            </div>

            <div class="alert alert-info mt-4">

                Your scholarship profile will help us recommend
                opportunities based on your grade level, state,
                and interests.

            </div>

        </div>

    </div>

</main>

<?php

require_once $projectRoot . '/includes/footer.php';

?>
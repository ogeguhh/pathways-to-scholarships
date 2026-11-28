<?php

declare(strict_types=1);

// Pathways to Scholarships
// Iteration 8: Parent Child Profile Management

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/profile_interests.php';

require_role('Parent');

$pdo = getDBConnection();
$user = current_user();
$userId = (int) $user['user_id'];

$pageTitle = 'Manage Child Profiles';

$error = '';
$success = $_SESSION['parent_profile_success'] ?? '';

unset($_SESSION['parent_profile_success']);

// Load reference data.
$grades = $pdo->query("
    SELECT grade_id, grade_number
    FROM grade_levels
    ORDER BY grade_number
")->fetchAll(PDO::FETCH_ASSOC);

$states = $pdo->query("
    SELECT state_id, state_name
    FROM states
    WHERE state_name <> 'National'
    ORDER BY state_name
")->fetchAll(PDO::FETCH_ASSOC);

$fields = $pdo->query("
    SELECT field_id, field_name
    FROM fields_of_study
    ORDER BY field_name
")->fetchAll(PDO::FETCH_ASSOC);

// Default form values.
$profileId = 0;
$studentName = '';
$gradeId = 0;
$stateId = 0;
$selectedInterests = [];

// Load a child profile for editing.
if (isset($_GET['edit'])) {

    $editId = filter_var(
        $_GET['edit'],
        FILTER_VALIDATE_INT
    );

    $stmt = $pdo->prepare("
        SELECT profile_id, student_name, grade_id, state_id
        FROM student_profiles
        WHERE profile_id = ?
          AND user_id = ?
    ");

    $stmt->execute([$editId, $userId]);

    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        http_response_code(404);
        exit('Child profile not found.');
    }

    $profileId = (int) $profile['profile_id'];
    $studentName = $profile['student_name'] ?? '';
    $gradeId = (int) $profile['grade_id'];
    $stateId = (int) $profile['state_id'];

    $stmt = $pdo->prepare("
        SELECT field_id
        FROM profile_interests
        WHERE profile_id = ?
    ");

    $stmt->execute([$profileId]);

    $selectedInterests = array_map(
        'intval',
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    );
}

// Handle form submissions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    $action = $_POST['action'] ?? '';

    $submittedId = filter_var(
        $_POST['profile_id'] ?? 0,
        FILTER_VALIDATE_INT
    );

    if ($submittedId === false || $submittedId < 0) {
        http_response_code(400);
        exit('Invalid profile ID.');
    }

    $profileId = $submittedId;

    // Delete an existing child profile.
    if ($action === 'delete') {

        if ($profileId < 1) {
            http_response_code(400);
            exit('Invalid profile ID.');
        }

        try {

            $stmt = $pdo->prepare("
                DELETE FROM student_profiles
                WHERE profile_id = ?
                  AND user_id = ?
            ");

            $stmt->execute([$profileId, $userId]);

            if ($stmt->rowCount() !== 1) {
                http_response_code(404);
                exit('Child profile not found.');
            }

            $_SESSION['parent_profile_success'] =
                'Child profile deleted successfully.';

            header(
                'Location: /pages/parent_profiles.php',
                true,
                303
            );

            exit;

        } catch (Throwable $exception) {

            error_log(
                'Child profile deletion error: ' .
                $exception->getMessage()
            );

            $error = 'Unable to delete the child profile.';
        }

    } elseif ($action === 'save') {

        // Read submitted profile information.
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

        // Validate submitted reference IDs.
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

        if (
            $studentName === '' ||
            mb_strlen($studentName) > 150
        ) {

            $error = 'Please enter a valid child name.';

        } elseif (
            !in_array($gradeId, $validGradeIds, true)
        ) {

            $error = 'Please select a valid grade level.';

        } elseif (
            !in_array($stateId, $validStateIds, true)
        ) {

            $error = 'Please select a valid state.';

        } elseif (
            $invalidInterests ||
            array_diff($selectedInterests, $validFieldIds)
        ) {

            $error = 'One or more selected interests are invalid.';

        } else {

            try {

                $pdo->beginTransaction();

                // Verify the parent account remains active.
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

                if ($profileId > 0) {

                    // Verify ownership before updating.
                    $stmt = $pdo->prepare("
                        SELECT profile_id
                        FROM student_profiles
                        WHERE profile_id = ?
                          AND user_id = ?
                        FOR UPDATE
                    ");

                    $stmt->execute([$profileId, $userId]);

                    if (!$stmt->fetchColumn()) {

                        $pdo->rollBack();

                        http_response_code(404);
                        exit('Child profile not found.');
                    }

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

                    $message =
                        'Child profile updated successfully.';

                } else {

                    // Create an additional child profile.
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

                    $message =
                        'Child profile created successfully.';
                }

                // Replace previous interest selections.
                $stmt = $pdo->prepare("
                    DELETE FROM profile_interests
                    WHERE profile_id = ?
                ");

                $stmt->execute([$profileId]);

                // Save current interests.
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

                $_SESSION['parent_profile_success'] = $message;

                header(
                    'Location: /pages/parent_profiles.php',
                    true,
                    303
                );

                exit;

            } catch (Throwable $exception) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log(
                    'Child profile save error: ' .
                    $exception->getMessage()
                );

                $error = 'Unable to save the child profile.';

                // Restore the original form mode if an insert failed.
                $profileId = $submittedId;
            }
        }

    } else {

        http_response_code(400);
        exit('Invalid action.');
    }
}

// Load only profiles owned by the current parent.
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

$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Load interests belonging to the parent's child profiles.
$stmt = $pdo->prepare("
    SELECT
        pi.profile_id,
        fs.field_name
    FROM profile_interests pi
    JOIN fields_of_study fs
        ON pi.field_id = fs.field_id
    JOIN student_profiles sp
        ON pi.profile_id = sp.profile_id
    WHERE sp.user_id = ?
    ORDER BY fs.field_name
");

$stmt->execute([$userId]);

$childInterests = [];

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $interest) {

    $childInterests[(int) $interest['profile_id']][] =
        $interest['field_name'];
}

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';

?>

<main class="container py-5">

    <div class="mb-4">

        <h1 class="fw-bold">Manage Child Profiles</h1>

        <p class="text-muted">
            Create and manage individual scholarship profiles
            for each of your children.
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

    <div class="row g-4">

        <!-- Existing child profiles -->
        <div class="col-lg-6">

            <div class="d-flex justify-content-between
                        align-items-center mb-3">

                <h2 class="h4 mb-0">Your Children</h2>

                <span class="badge bg-secondary">
                    <?= count($children) ?> Profiles
                </span>

            </div>

            <?php if (empty($children)): ?>

                <div class="alert alert-info">

                    You have not created any child profiles yet.
                    Use the form to add your first child.

                </div>

            <?php endif; ?>

            <?php foreach ($children as $child): ?>

                <?php

                $childId = (int) $child['profile_id'];

                $interests = $childInterests[$childId] ?? [];

                ?>

                <div class="card shadow-sm mb-3">

                    <div class="card-body">

                        <h3 class="h5 fw-bold">

                            <?= e(
                                $child['student_name']
                                ?? 'Child Profile'
                            ) ?>

                        </h3>

                        <p class="mb-1">

                            <strong>Grade:</strong>

                            <?= (int) $child['grade_number'] ?>

                        </p>

                        <p class="mb-3">

                            <strong>State:</strong>

                            <?= e($child['state_name']) ?>

                        </p>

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

                                <span class="badge bg-light
                                             text-dark border">

                                    <?= e($interest) ?>

                                </span>

                            <?php endforeach; ?>

                        </div>

                        <div class="d-flex flex-wrap gap-2">

                            <a
                                href="/pages/my_matches.php?profile_id=<?= $childId ?>"
                                class="btn btn-primary btn-sm"
                            >
                                View Matches
                            </a>

                            <a
                                href="/pages/parent_profiles.php?edit=<?= $childId ?>"
                                class="btn btn-outline-primary btn-sm"
                            >
                                Edit Profile
                            </a>

                            <form
                                method="POST"
                                onsubmit="return confirm(
                                    'Delete this child profile and its associated data?'
                                );"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e(csrf_token()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete"
                                >

                                <input
                                    type="hidden"
                                    name="profile_id"
                                    value="<?= $childId ?>"
                                >

                                <button
                                    type="submit"
                                    class="btn btn-outline-danger btn-sm"
                                >
                                    Delete
                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

        <!-- Create or edit child profile -->
        <div class="col-lg-6">

            <div class="card shadow-sm">

                <div class="card-header bg-white">

                    <strong>

                        <?= $profileId > 0
                            ? 'Edit Child Profile'
                            : 'Add Child Profile' ?>

                    </strong>

                </div>

                <div class="card-body p-4">

                    <form method="POST"
                          action="/pages/parent_profiles.php">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e(csrf_token()) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="save"
                        >

                        <input
                            type="hidden"
                            name="profile_id"
                            value="<?= $profileId ?>"
                        >

                        <div class="mb-3">

                            <label
                                for="student_name"
                                class="form-label"
                            >
                                Child Name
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
                                        Select grade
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
                                        Select state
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

                                <?= $profileId > 0
                                    ? 'Update Profile'
                                    : 'Add Child Profile' ?>

                            </button>

                            <?php if ($profileId > 0): ?>

                                <a
                                    href="/pages/parent_profiles.php"
                                    class="btn btn-outline-secondary"
                                >
                                    Cancel
                                </a>

                            <?php endif; ?>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

    <div class="alert alert-info mt-4">

        Each child profile will receive personalized scholarship
        recommendations based on their grade level, state,
        and interests.

    </div>

</main>

<?php

require_once $projectRoot . '/includes/footer.php';

?>
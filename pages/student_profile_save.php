<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/profile_service.php';

$user = requireFamilyUser();
$pdo = getDBConnection();
$userId = (int) $user['user_id'];
$isParent = $user['role_name'] === 'Parent';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid security token.');
}

$rawId = $_POST['profile_id'] ?? '';
$profileId = $rawId === '' ? null : familyPositiveId($rawId);

if ($rawId !== '' && !$profileId) {
    http_response_code(400);
    exit('Invalid profile ID.');
}

// Reject unauthorized edits before processing submitted fields.
if ($profileId && !ownedProfile($pdo, $profileId, $userId)) {
    http_response_code(404);
    exit('Profile not found.');
}

try {

    $name = $isParent
        ? ($_POST['student_name'] ?? '')
        : $user['full_name'];

    if (!is_string($name)) {
        throw new RuntimeException('Invalid student name.');
    }

    $name = trim($name);

    if ($name === '' || mb_strlen($name) > 150) {
        throw new RuntimeException('Enter a valid student name.');
    }

    $stateId = familyPositiveId($_POST['state_id'] ?? null);
    $gradeId = familyPositiveId($_POST['grade_id'] ?? null);

    $allowedStates = array_map(
        'intval',
        array_column(familyStates($pdo), 'state_id')
    );

    if (!$stateId || !in_array($stateId, $allowedStates, true)) {
        throw new RuntimeException('Select a valid state.');
    }

    if (!$gradeId ||
        !familyReferenceExists($pdo, 'grade', $gradeId)) {
        throw new RuntimeException('Select a valid grade level.');
    }

    $submittedFields = $_POST['fields'] ?? [];

    if (!is_array($submittedFields) || !$submittedFields) {
        throw new RuntimeException('Select at least one field of interest.');
    }

    $fields = [];

    foreach ($submittedFields as $value) {

        $fieldId = familyPositiveId($value);

        if (!$fieldId ||
            !familyReferenceExists($pdo, 'field', $fieldId)) {
            throw new RuntimeException('Invalid field of interest.');
        }

        $fields[] = $fieldId;
    }

    $fields = array_unique($fields);

    $pdo->beginTransaction();

    lockFamilyAccount($pdo, $user);

    if ($profileId) {

        // Recheck ownership inside the transaction.
        if (!ownedProfile($pdo, $profileId, $userId, true)) {
            $pdo->rollBack();
            http_response_code(404);
            exit('Profile not found.');
        }

        $stmt = $pdo->prepare("
            UPDATE student_profiles
            SET student_name = ?, state_id = ?, grade_id = ?
            WHERE profile_id = ? AND user_id = ?
        ");

        $stmt->execute([
            $name, $stateId, $gradeId, $profileId, $userId
        ]);

    } else {

        // Prevent students from creating multiple personal profiles.
        if (!$isParent && familyProfiles($pdo, $userId)) {
            throw new RuntimeException(
                'You already have a student profile.'
            );
        }

        $stmt = $pdo->prepare("
            INSERT INTO student_profiles
                (user_id, student_name, state_id, grade_id)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([$userId, $name, $stateId, $gradeId]);

        $profileId = (int) $pdo->lastInsertId();
    }

    // Replace interests atomically with the profile changes.
    $stmt = $pdo->prepare("
        DELETE FROM profile_interests WHERE profile_id = ?
    ");

    $stmt->execute([$profileId]);

    $stmt = $pdo->prepare("
        INSERT INTO profile_interests (profile_id, field_id)
        VALUES (?, ?)
    ");

    foreach ($fields as $fieldId) {
        $stmt->execute([$profileId, $fieldId]);
    }

    $pdo->commit();

    $_SESSION['family_success'] = 'Profile saved successfully.';

    header('Location: /pages/student_profiles.php');
    exit;

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($error instanceof PDOException) {
        error_log($error->getMessage());
        $_SESSION['family_error'] = 'Unable to save profile.';
    } elseif ($error instanceof RuntimeException) {
        $_SESSION['family_error'] = $error->getMessage();
    } else {
        error_log($error->getMessage());
        $_SESSION['family_error'] = 'Unable to save profile.';
    }

    $destination = '/pages/student_profile_form.php';

    if ($rawId !== '' && $profileId) {
        $destination .= '?id=' . $profileId;
    }

    header('Location: ' . $destination);
    exit;
}

<?php
declare(strict_types=1);

/*
 * Iteration 8 — Application Status Tracking
 * Requirement: FR-USER-05
 */

require_once dirname(__DIR__) . '/includes/saved_service.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function statusResponse(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
}

// Only POST requests can modify application status.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    statusResponse(405, [
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
}

$user = current_user();

if (!$user) {
    statusResponse(401, [
        'success' => false,
        'message' => 'Please log in again.'
    ]);
}

if ($user['must_change_password'] ||
    !in_array($user['role_name'], ['Student', 'Parent'], true)) {

    statusResponse(403, [
        'success' => false,
        'message' => 'Access denied.'
    ]);
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    statusResponse(403, [
        'success' => false,
        'message' => 'Invalid security token.'
    ]);
}

$profileId = familyPositiveId($_POST['profile_id'] ?? null);
$scholarshipId = familyPositiveId($_POST['scholarship_id'] ?? null);
$status = $_POST['application_status'] ?? '';

$allowedStatuses = [
    'Interested',
    'In Progress',
    'Submitted',
    'Awarded',
    'Not Awarded'
];

// Reject values outside the official application status list.
if (!$profileId || !$scholarshipId ||
    !in_array($status, $allowedStatuses, true)) {

    statusResponse(400, [
        'success' => false,
        'message' => 'Invalid application status request.'
    ]);
}

$pdo = getDBConnection();
$userId = (int) $user['user_id'];

try {

    $pdo->beginTransaction();

    lockFamilyAccount($pdo, $user);

    // A user may update only scholarships saved to owned profiles.
    if (!ownedProfile($pdo, $profileId, $userId, true)) {

        $pdo->rollBack();

        statusResponse(404, [
            'success' => false,
            'message' => 'Profile not found.'
        ]);
    }

    $stmt = $pdo->prepare("
        SELECT application_status
        FROM saved_scholarships
        WHERE profile_id = ?
          AND scholarship_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$profileId, $scholarshipId]);

    $previousStatus = $stmt->fetchColumn();

    if ($previousStatus === false) {

        $pdo->rollBack();

        statusResponse(404, [
            'success' => false,
            'message' => 'Saved scholarship not found.'
        ]);
    }

    // Update the existing bookmark without changing its saved date.
    $stmt = $pdo->prepare("
        UPDATE saved_scholarships
        SET application_status = ?
        WHERE profile_id = ?
          AND scholarship_id = ?
    ");

    $stmt->execute([
        $status,
        $profileId,
        $scholarshipId
    ]);

    $pdo->commit();

    statusResponse(200, [
        'success' => true,
        'application_status' => $status,
        'message' => 'Application status updated.'
    ]);

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($error->getMessage());

    statusResponse(500, [
        'success' => false,
        'message' => 'Unable to update application status.'
    ]);
}

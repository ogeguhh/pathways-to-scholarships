<?php
declare(strict_types=1);

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/family.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
ensure_session();
require_secure_auth_transport();

function applicationStatusResponse(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    applicationStatusResponse(
        405,
        ['ok' => false, 'message' => 'Use POST for this action.']
    );
}

$userId = current_user_id();

if (
    $userId === null ||
    !in_array(current_user_role(), ['Student', 'Parent'], true)
) {
    applicationStatusResponse(
        401,
        ['ok' => false, 'message' => 'Sign in to update application status.']
    );
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    applicationStatusResponse(
        403,
        ['ok' => false, 'message' => 'Your form expired. Refresh and try again.']
    );
}

$profileId = filter_var($_POST['profile_id'] ?? null, FILTER_VALIDATE_INT);
$scholarshipId = filter_var(
    $_POST['scholarship_id'] ?? null,
    FILTER_VALIDATE_INT
);
$applicationStatus = $_POST['application_status'] ?? null;
$allowedStatuses = [
    'Interested',
    'In Progress',
    'Submitted',
    'Awarded',
    'Not Awarded',
];

if (
    $profileId === false || $profileId < 1 ||
    $scholarshipId === false || $scholarshipId < 1 ||
    !is_string($applicationStatus) ||
    !in_array($applicationStatus, $allowedStatuses, true)
) {
    applicationStatusResponse(
        400,
        ['ok' => false, 'message' => 'Invalid application status request.']
    );
}

$pdo = getDBConnection();

if (getOwnedProfile($pdo, $userId, $profileId) === null) {
    applicationStatusResponse(
        404,
        ['ok' => false, 'message' => 'Profile not found.']
    );
}

$saved = $pdo->prepare(
    'SELECT 1
     FROM saved_scholarships
     WHERE profile_id = :profile_id
       AND scholarship_id = :scholarship_id'
);
$saved->execute([
    ':profile_id' => $profileId,
    ':scholarship_id' => $scholarshipId,
]);

if ($saved->fetchColumn() === false) {
    applicationStatusResponse(
        404,
        ['ok' => false, 'message' => 'Saved scholarship not found.']
    );
}

try {
    $update = $pdo->prepare(
        'UPDATE saved_scholarships
         SET application_status = :application_status
         WHERE profile_id = :profile_id
           AND scholarship_id = :scholarship_id'
    );
    $update->execute([
        ':application_status' => $applicationStatus,
        ':profile_id' => $profileId,
        ':scholarship_id' => $scholarshipId,
    ]);
} catch (PDOException $error) {
    error_log('Application status update failed: ' . $error->getMessage());
    applicationStatusResponse(
        500,
        ['ok' => false, 'message' => 'Status could not be updated. Try again.']
    );
}

applicationStatusResponse(
    200,
    ['ok' => true, 'message' => 'Application status updated.']
);

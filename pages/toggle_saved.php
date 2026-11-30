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

function savedResponse(int $status, array $payload): never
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
    savedResponse(405, ['ok' => false, 'message' => 'Use POST for this action.']);
}

$userId = current_user_id();

if (
    $userId === null ||
    !in_array(current_user_role(), ['Student', 'Parent'], true)
) {
    savedResponse(401, ['ok' => false, 'message' => 'Sign in to save scholarships.']);
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    savedResponse(403, ['ok' => false, 'message' => 'Your form expired. Refresh and try again.']);
}

$profileId = filter_var($_POST['profile_id'] ?? null, FILTER_VALIDATE_INT);
$scholarshipId = filter_var(
    $_POST['scholarship_id'] ?? null,
    FILTER_VALIDATE_INT
);
$action = $_POST['action'] ?? null;

if (
    $profileId === false || $profileId < 1 ||
    $scholarshipId === false || $scholarshipId < 1 ||
    !in_array($action, ['save', 'unsave'], true)
) {
    savedResponse(400, ['ok' => false, 'message' => 'Invalid save request.']);
}

$pdo = getDBConnection();

if (getOwnedProfile($pdo, $userId, $profileId) === null) {
    savedResponse(404, ['ok' => false, 'message' => 'Profile not found.']);
}

$scholarshipStmt = $pdo->prepare(
    "SELECT scholarship_id
     FROM scholarships
     WHERE scholarship_id = :scholarship_id
       AND status = 'active'"
);
$scholarshipStmt->execute([':scholarship_id' => $scholarshipId]);

if ($scholarshipStmt->fetchColumn() === false) {
    savedResponse(404, ['ok' => false, 'message' => 'Scholarship not found.']);
}

try {
    if ($action === 'save') {
        $stmt = $pdo->prepare(
            "INSERT INTO saved_scholarships
                (profile_id, scholarship_id, application_status)
             VALUES
                (:profile_id, :scholarship_id, 'Interested')
             ON DUPLICATE KEY UPDATE saved_at = saved_at"
        );
        $stmt->execute([
            ':profile_id' => $profileId,
            ':scholarship_id' => $scholarshipId,
        ]);
    } else {
        $stmt = $pdo->prepare(
            'DELETE FROM saved_scholarships
             WHERE profile_id = :profile_id
               AND scholarship_id = :scholarship_id'
        );
        $stmt->execute([
            ':profile_id' => $profileId,
            ':scholarship_id' => $scholarshipId,
        ]);
    }
} catch (PDOException $error) {
    error_log('Scholarship save toggle failed: ' . $error->getMessage());
    savedResponse(500, [
        'ok' => false,
        'message' => 'The scholarship could not be updated. Please try again.',
    ]);
}

savedResponse(200, [
    'ok' => true,
    'saved' => $action === 'save',
    'message' => $action === 'save'
        ? 'Scholarship saved.'
        : 'Scholarship removed from saved items.',
]);

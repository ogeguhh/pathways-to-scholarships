<?php
declare(strict_types=1);

/*
 * AJAX endpoint for saving and removing scholarships.
 */

require_once dirname(__DIR__) . '/includes/saved_service.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function bookmarkResponse(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    bookmarkResponse(405, [
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
}

$user = current_user();

if (!$user) {
    bookmarkResponse(401, [
        'success' => false,
        'message' => 'Please log in again.'
    ]);
}

if ($user['must_change_password'] ||
    !in_array($user['role_name'], ['Student', 'Parent'], true)) {

    bookmarkResponse(403, [
        'success' => false,
        'message' => 'Access denied.'
    ]);
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    bookmarkResponse(403, [
        'success' => false,
        'message' => 'Invalid security token.'
    ]);
}

$profileId = familyPositiveId($_POST['profile_id'] ?? null);
$scholarshipId = familyPositiveId($_POST['scholarship_id'] ?? null);
$action = $_POST['action'] ?? '';

if (!$profileId || !$scholarshipId ||
    !in_array($action, ['save', 'unsave'], true)) {

    bookmarkResponse(400, [
        'success' => false,
        'message' => 'Invalid bookmark request.'
    ]);
}

$pdo = getDBConnection();
$userId = (int) $user['user_id'];

try {

    $pdo->beginTransaction();

    lockFamilyAccount($pdo, $user);

    // Never allow users to save items for another account's profile.
    if (!ownedProfile($pdo, $profileId, $userId, true)) {

        $pdo->rollBack();

        bookmarkResponse(404, [
            'success' => false,
            'message' => 'Profile not found.'
        ]);
    }

    if ($action === 'save') {

        // Only active scholarships can be newly saved.
        $stmt = $pdo->prepare("
            SELECT scholarship_id
            FROM scholarships
            WHERE scholarship_id = ?
              AND status = 'active'
            FOR UPDATE
        ");

        $stmt->execute([$scholarshipId]);

        if (!$stmt->fetchColumn()) {

            $pdo->rollBack();

            bookmarkResponse(404, [
                'success' => false,
                'message' => 'Scholarship not available.'
            ]);
        }

        // Repeated save requests must not reset application status.
        $stmt = $pdo->prepare("
            SELECT scholarship_id
            FROM saved_scholarships
            WHERE profile_id = ?
              AND scholarship_id = ?
        ");

        $stmt->execute([$profileId, $scholarshipId]);

        if (!$stmt->fetchColumn()) {

            $stmt = $pdo->prepare("
                INSERT INTO saved_scholarships
                    (profile_id, scholarship_id, application_status)
                VALUES (?, ?, 'Interested')
            ");

            $stmt->execute([$profileId, $scholarshipId]);
        }

    } else {

        // Unsave only the selected profile's bookmark.
        $stmt = $pdo->prepare("
            DELETE FROM saved_scholarships
            WHERE profile_id = ?
              AND scholarship_id = ?
        ");

        $stmt->execute([$profileId, $scholarshipId]);
    }

    $pdo->commit();

    bookmarkResponse(200, [
        'success' => true,
        'saved' => $action === 'save',
        'profile_id' => $profileId,
        'scholarship_id' => $scholarshipId,
        'message' => $action === 'save'
            ? 'Scholarship saved.'
            : 'Scholarship removed.'
    ]);

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($error->getMessage());

    bookmarkResponse(500, [
        'success' => false,
        'message' => 'Unable to update saved scholarships.'
    ]);
}

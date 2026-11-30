<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/profile_service.php';

$user = requireFamilyUser();

if ($user['role_name'] !== 'Parent') {
    http_response_code(403);
    exit('Only parents can remove child profiles.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid security token.');
}

$profileId = familyPositiveId($_POST['profile_id'] ?? null);
$userId = (int) $user['user_id'];

if (!$profileId) {
    http_response_code(400);
    exit('Invalid profile ID.');
}

$pdo = getDBConnection();

try {

    $pdo->beginTransaction();

    lockFamilyAccount($pdo, $user);

    if (!ownedProfile($pdo, $profileId, $userId, true)) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Profile not found.');
    }

    // Foreign-key cascades remove interests and saved scholarships.
    $stmt = $pdo->prepare("
        DELETE FROM student_profiles
        WHERE profile_id = ? AND user_id = ?
    ");

    $stmt->execute([$profileId, $userId]);

    $pdo->commit();

    $_SESSION['family_success'] = 'Child profile removed.';

} catch (Throwable $error) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($error->getMessage());

    $_SESSION['family_error'] = 'Unable to remove child profile.';
}

header('Location: /pages/student_profiles.php');
exit;

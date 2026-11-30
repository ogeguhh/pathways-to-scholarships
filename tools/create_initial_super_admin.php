<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/includes/db.php';

$fullName = trim((string) getenv('PATHWAYS_INITIAL_ADMIN_NAME'));
$email = strtolower(trim((string) getenv('PATHWAYS_INITIAL_ADMIN_EMAIL')));
$password = (string) getenv('PATHWAYS_INITIAL_ADMIN_PASSWORD');

if (
    $fullName === '' ||
    mb_strlen($fullName) > 150 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($password) < 12
) {
    fwrite(
        STDERR,
        "Set a valid name, email, and password (at least 12 characters) "
        . "in PATHWAYS_INITIAL_ADMIN_NAME, PATHWAYS_INITIAL_ADMIN_EMAIL, "
        . "and PATHWAYS_INITIAL_ADMIN_PASSWORD.\n"
    );
    exit(1);
}

$pdo = getDBConnection();
$pdo->beginTransaction();

try {
    $roleStmt = $pdo->prepare(
        "SELECT role_id
         FROM roles
         WHERE role_name = 'Super-admin'
         FOR UPDATE"
    );
    $roleStmt->execute();
    $roleId = $roleStmt->fetchColumn();

    if ($roleId === false) {
        throw new RuntimeException('The Super-admin role is not seeded.');
    }

    $existingStmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM users u
         JOIN roles r ON r.role_id = u.role_id
         WHERE r.role_name = 'Super-admin'
           AND u.account_status = 'active'"
    );
    $existingStmt->execute();

    if ((int) $existingStmt->fetchColumn() > 0) {
        throw new RuntimeException(
            'An active Super-admin already exists; no account was created.'
        );
    }

    $insert = $pdo->prepare(
        'INSERT INTO users
            (role_id, full_name, email, password_hash)
         VALUES
            (:role_id, :full_name, :email, :password_hash)'
    );
    $insert->execute([
        ':role_id' => (int) $roleId,
        ':full_name' => $fullName,
        ':email' => $email,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);

    $pdo->commit();
    fwrite(STDOUT, "Initial Super-admin account created.\n");
} catch (PDOException|RuntimeException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}

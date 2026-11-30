<?php
declare(strict_types=1);

/*
 * Iteration 8 — Shared Profile Service
 * Centralizes authorization and profile ownership checks.
 */

require_once __DIR__ . '/security.php';

// Only authenticated Student and Parent accounts can use personalization.
function requireFamilyUser(): array
{
    require_login();

    $user = current_user();

    if (!$user || !in_array(
        $user['role_name'], ['Student', 'Parent'], true
    )) {
        http_response_code(403);
        exit('Access denied.');
    }

    return $user;
}

// Retrieve profiles belonging only to the authenticated account.
function familyProfiles(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare("
        SELECT sp.*, st.state_name, gl.grade_number
        FROM student_profiles sp
        JOIN states st ON st.state_id = sp.state_id
        JOIN grade_levels gl ON gl.grade_id = sp.grade_id
        WHERE sp.user_id = ?
        ORDER BY sp.student_name, sp.profile_id
    ");

    $stmt->execute([$userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Never trust a profile ID without checking its owner.
function ownedProfile(
    PDO $pdo,
    int $profileId,
    int $userId,
    bool $lock = false
): ?array {
    $sql = "
        SELECT *
        FROM student_profiles
        WHERE profile_id = ? AND user_id = ?
    ";

    if ($lock) {
        $sql .= ' FOR UPDATE';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$profileId, $userId]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

// Retrieve the selected fields of interest for a profile.
function profileInterestIds(PDO $pdo, int $profileId): array
{
    $stmt = $pdo->prepare("
        SELECT field_id
        FROM profile_interests
        WHERE profile_id = ?
    ");

    $stmt->execute([$profileId]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

// Return only real state choices, excluding national placeholders.
function familyStates(PDO $pdo): array
{
    return $pdo->query("
        SELECT state_id, state_name
        FROM states
        WHERE UPPER(state_code) NOT IN ('NA', 'NATIONAL', 'US')
          AND LOWER(state_name) NOT IN (
              'national', 'not applicable', 'n/a'
          )
        ORDER BY state_name
    ")->fetchAll(PDO::FETCH_ASSOC);
}

// Validate positive integer IDs submitted by forms.
function familyPositiveId($value): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }

    $id = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    return $id === false ? null : $id;
}

// Lock the account to serialize profile changes and recheck its role.
function lockFamilyAccount(PDO $pdo, array $user): void
{
    $stmt = $pdo->prepare("
        SELECT u.account_status, u.must_change_password,
               r.role_name
        FROM users u
        JOIN roles r ON r.role_id = u.role_id
        WHERE u.user_id = ?
        FOR UPDATE
    ");

    $stmt->execute([(int) $user['user_id']]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account ||
        $account['account_status'] !== 'active' ||
        $account['must_change_password'] ||
        $account['role_name'] !== $user['role_name']) {
        throw new RuntimeException('Account access has changed.');
    }
}

// Validate a database reference against a fixed allowlist.
function familyReferenceExists(
    PDO $pdo,
    string $reference,
    int $id
): bool {
    $queries = [
        'grade' => '
            SELECT grade_id FROM grade_levels
            WHERE grade_id = ? AND grade_number BETWEEN 6 AND 12',
        'field' => '
            SELECT field_id FROM fields_of_study
            WHERE field_id = ?'
    ];

    if (!isset($queries[$reference])) {
        return false;
    }

    $stmt = $pdo->prepare($queries[$reference]);
    $stmt->execute([$id]);

    return $stmt->fetchColumn() !== false;
}

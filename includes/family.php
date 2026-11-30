<?php
declare(strict_types=1);

function getUserProfiles(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT
            p.profile_id,
            p.user_id,
            p.student_name,
            p.state_id,
            p.grade_id,
            s.state_name,
            g.grade_number
         FROM student_profiles p
         JOIN states s ON s.state_id = p.state_id
         JOIN grade_levels g ON g.grade_id = p.grade_id
         WHERE p.user_id = :user_id
         ORDER BY p.student_name, p.profile_id'
    );
    $stmt->execute([':user_id' => $userId]);

    return $stmt->fetchAll();
}

function getOwnedProfile(PDO $pdo, int $userId, int $profileId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT
            p.profile_id,
            p.user_id,
            p.student_name,
            p.state_id,
            p.grade_id,
            s.state_name,
            g.grade_number
         FROM student_profiles p
         JOIN states s ON s.state_id = p.state_id
         JOIN grade_levels g ON g.grade_id = p.grade_id
         WHERE p.profile_id = :profile_id
           AND p.user_id = :user_id'
    );
    $stmt->execute([
        ':profile_id' => $profileId,
        ':user_id' => $userId,
    ]);

    $profile = $stmt->fetch();

    return $profile === false ? null : $profile;
}

function getProfileInterestIds(PDO $pdo, int $profileId): array
{
    $stmt = $pdo->prepare(
        'SELECT field_id
         FROM profile_interests
         WHERE profile_id = :profile_id
         ORDER BY field_id'
    );
    $stmt->execute([':profile_id' => $profileId]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function requireOwnedProfile(
    PDO $pdo,
    int $userId,
    int $profileId
): array {
    $profile = getOwnedProfile($pdo, $userId, $profileId);

    if ($profile === null) {
        http_response_code(404);
        exit('Profile not found.');
    }

    return $profile;
}

function renderScholarshipSaveControl(
    int $scholarshipId,
    int $profileId,
    bool $isSaved,
    string $csrfToken
): void {
    ?>
    <div class="save-control">
        <button type="button"
                class="btn btn-outline-success"
                data-saved-toggle
                data-scholarship-id="<?= $scholarshipId ?>"
                data-profile-id="<?= $profileId ?>"
                data-csrf-token="<?= e($csrfToken) ?>"
                data-saved="<?= $isSaved ? 'true' : 'false' ?>"
                aria-pressed="<?= $isSaved ? 'true' : 'false' ?>">
            <?= $isSaved ? 'Unsave' : 'Save' ?>
        </button>
        <span class="small ms-2" role="status" data-save-status></span>
    </div>
    <?php
}

<?php
declare(strict_types=1);

/*
 * Iteration 8 — Saved Scholarship Service
 * FR-USER-04
 */

require_once __DIR__ . '/profile_service.php';

// Load bookmark controls only for eligible authenticated users.
function bookmarkContext(PDO $pdo): ?array
{
    $user = current_user();

    if (!$user ||
        $user['must_change_password'] ||
        !in_array($user['role_name'], ['Student', 'Parent'], true)) {
        return null;
    }

    $userId = (int) $user['user_id'];
    $profiles = familyProfiles($pdo, $userId);

    // Load all bookmarks belonging to this account in one query.
    $stmt = $pdo->prepare("
        SELECT ss.profile_id, ss.scholarship_id
        FROM saved_scholarships ss
        JOIN student_profiles sp
            ON sp.profile_id = ss.profile_id
        WHERE sp.user_id = ?
    ");

    $stmt->execute([$userId]);

    $saved = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $saved[(int) $row['profile_id']]
              [(int) $row['scholarship_id']] = true;
    }

    return [
        'profiles' => $profiles,
        'saved' => $saved,
        'role' => $user['role_name']
    ];
}

// Render reusable bookmark controls for a scholarship.
function renderBookmark(
    ?array $context,
    int $scholarshipId,
    ?int $preferredProfile = null
): void {

    if ($context === null) {
        return;
    }

    if (!$context['profiles']) {
        ?>
        <a href="/pages/student_profiles.php"
           class="btn btn-sm btn-outline-secondary">
            Create Profile to Save
        </a>
        <?php
        return;
    }

    $profiles = $context['profiles'];
    $selected = (int) $profiles[0]['profile_id'];

    foreach ($profiles as $profile) {
        if ((int) $profile['profile_id'] === $preferredProfile) {
            $selected = $preferredProfile;
            break;
        }
    }

    $saved = isset(
        $context['saved'][$selected][$scholarshipId]
    );
    ?>

    <div class="scholarship-bookmark d-flex flex-column gap-2"
         data-scholarship-id="<?= $scholarshipId ?>"
         data-csrf="<?= e(csrf_token()) ?>">

        <?php if ($context['role'] === 'Parent'): ?>

            <label class="small">
                Save for:

                <select class="form-select form-select-sm bookmark-profile">

                    <?php foreach ($profiles as $profile): ?>

                        <?php
                        $pid = (int) $profile['profile_id'];
                        $isSaved = isset(
                            $context['saved'][$pid][$scholarshipId]
                        );
                        ?>

                        <option value="<?= $pid ?>"
                                data-saved="<?= $isSaved ? '1' : '0' ?>"
                                <?= $pid === $selected ? 'selected' : '' ?>>
                            <?= e($profile['student_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </label>

        <?php else: ?>

            <input type="hidden"
                   class="bookmark-profile"
                   value="<?= $selected ?>"
                   data-saved="<?= $saved ? '1' : '0' ?>">

        <?php endif; ?>

        <button type="button"
                class="btn btn-sm bookmark-toggle
                    <?= $saved ? 'btn-success' : 'btn-outline-primary' ?>"
                aria-pressed="<?= $saved ? 'true' : 'false' ?>">

            <?= $saved ? 'Unsave Scholarship' : 'Save Scholarship' ?>

        </button>

        <span class="bookmark-message small"
              role="status"
              aria-live="polite"></span>

    </div>

    <?php
}

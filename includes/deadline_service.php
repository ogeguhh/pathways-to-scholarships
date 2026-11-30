<?php
declare(strict_types=1);

/*
 * Iteration 8 — Upcoming Deadlines and Family Dashboard
 * FR-USER-06
 */

require_once __DIR__ . '/matching_service.php';

// Retrieve saved scholarships belonging only to the authenticated user.
function familySavedItems(
    PDO $pdo,
    int $userId,
    ?int $profileId = null,
    ?int $days = null
): array {

    $sql = "
        SELECT
            sp.profile_id,
            sp.student_name,
            s.scholarship_id,
            s.scholarship_name,
            s.application_deadline,
            s.rolling_deadline,
            s.award_amount_min,
            s.award_amount_max,
            s.status,
            p.provider_name,
            ss.application_status,
            ss.saved_at,
            DATEDIFF(
                s.application_deadline,
                CURRENT_DATE()
            ) AS days_remaining
        FROM saved_scholarships ss
        JOIN student_profiles sp
            ON sp.profile_id = ss.profile_id
        JOIN scholarships s
            ON s.scholarship_id = ss.scholarship_id
        JOIN providers p
            ON p.provider_id = s.provider_id
        WHERE sp.user_id = ?
    ";

    $params = [$userId];

    if ($profileId !== null) {
        $sql .= " AND sp.profile_id = ?";
        $params[] = $profileId;
    }

    // Upcoming deadlines must be active and have a known future date.
    if ($days !== null) {

        if (!in_array($days, [30, 60, 90], true)) {
            throw new InvalidArgumentException(
                'Invalid deadline range.'
            );
        }

        $sql .= "
            AND s.status = 'active'
            AND s.application_deadline IS NOT NULL
            AND DATEDIFF(
                s.application_deadline,
                CURRENT_DATE()
            ) BETWEEN 0 AND ?
        ";

        $params[] = $days;
    }

    $sql .= "
        ORDER BY
            s.application_deadline IS NULL,
            s.application_deadline ASC,
            sp.profile_id ASC,
            s.scholarship_id ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Highlight deadlines occurring within seven calendar days.
function renderDeadlineIndicator(array $item): void
{
    if ($item['status'] !== 'active') {
        echo '<span class="badge text-bg-secondary">Archived</span>';
        return;
    }

    if ($item['days_remaining'] === null) {
        echo '<span class="text-muted">No fixed deadline</span>';
        return;
    }

    $days = (int) $item['days_remaining'];

    if ($days < 0) {

        echo '<span class="badge text-bg-secondary">Expired</span>';

    } elseif ($days === 0) {

        echo '<span class="badge text-bg-danger">Due today</span>';

    } elseif ($days <= 7) {

        echo '<span class="badge text-bg-warning">Due soon: '
            . $days . ' day' . ($days === 1 ? '' : 's')
            . '</span>';

    } else {

        echo '<span class="text-muted">'
            . $days . ' days remaining</span>';
    }
}

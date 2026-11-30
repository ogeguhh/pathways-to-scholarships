<?php
declare(strict_types=1);

/*
 * Iteration 8 — Personalized Scholarship Matching
 * Requirement: FR-USER-03
 */

require_once __DIR__ . '/profile_service.php';

// Match scholarships against an authenticated user's owned profile.
function findProfileMatches(
    PDO $pdo,
    int $profileId,
    int $userId
): array {

    // All three eligibility dimensions must match.
    // EXISTS prevents duplicate results when several interests overlap.
    $stmt = $pdo->prepare("
        SELECT
            s.scholarship_id,
            s.scholarship_name,
            s.national_or_state_local,
            s.award_amount_min,
            s.award_amount_max,
            s.application_deadline,
            s.rolling_deadline,
            p.provider_name,
            st.state_name
        FROM student_profiles sp
        JOIN scholarships s
            ON (
                s.state_id = sp.state_id
                OR s.national_or_state_local = 'National'
            )
        JOIN providers p
            ON p.provider_id = s.provider_id
        LEFT JOIN states st
            ON st.state_id = s.state_id
        WHERE sp.profile_id = ?
          AND sp.user_id = ?
          AND s.status = 'active'
          AND (
              s.application_deadline IS NULL
              OR s.application_deadline >= CURRENT_DATE()
          )
          AND EXISTS (
              SELECT 1
              FROM scholarship_grades sg
              WHERE sg.scholarship_id = s.scholarship_id
                AND sg.grade_id = sp.grade_id
          )
          AND EXISTS (
              SELECT 1
              FROM scholarship_fields sf
              JOIN profile_interests pi
                  ON pi.field_id = sf.field_id
              WHERE sf.scholarship_id = s.scholarship_id
                AND pi.profile_id = sp.profile_id
          )
        ORDER BY
            s.application_deadline IS NULL,
            s.application_deadline ASC,
            s.scholarship_id ASC
    ");

    $stmt->execute([$profileId, $userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Format known award amounts without treating missing values as zero.
function familyAwardLabel(array $scholarship): string
{
    $min = $scholarship['award_amount_min'];
    $max = $scholarship['award_amount_max'];

    if ($min === null && $max === null) {
        return 'Not specified';
    }

    if ($min !== null && $max !== null &&
        (float) $min !== (float) $max) {

        return '$' . number_format((float) $min, 2)
            . ' – $' . number_format((float) $max, 2);
    }

    return '$' . number_format((float) ($min ?? $max), 2);
}

// Display known deadlines and distinguish rolling applications.
function familyDeadlineLabel(array $scholarship): string
{
    if ($scholarship['application_deadline'] !== null) {
        return date(
            'M j, Y',
            strtotime($scholarship['application_deadline'])
        );
    }

    return (int) $scholarship['rolling_deadline'] === 1
        ? 'Rolling deadline'
        : 'Not specified';
}

<?php
declare(strict_types=1);

/*
 * Shared scholarship statistics.
 * Both dashboards use the same read-only queries.
 * Archived scholarships are excluded.
 */

function loadScholarshipStatistics(PDO $pdo): array
{
    // Use the minimum listed award when an award range exists.
    // Unknown amounts remain unknown rather than becoming zero.
    $summary = $pdo->query("
        SELECT
            COUNT(*) AS total_active,
            COUNT(CASE WHEN national_or_state_local = 'National'
                THEN 1 END) AS national_count,
            COUNT(CASE WHEN national_or_state_local = 'State/Local'
                THEN 1 END) AS state_count,
            COALESCE(SUM(COALESCE(
                award_amount_min, award_amount_max
            )), 0) AS total_award_dollars,
            COUNT(COALESCE(
                award_amount_min, award_amount_max
            )) AS known_awards,
            COUNT(DISTINCT CASE
                WHEN national_or_state_local = 'State/Local'
                THEN state_id END) AS states_covered,
            COUNT(CASE WHEN school_level IN (
                'Middle School', 'Both'
            ) THEN 1 END) AS middle_school_count
        FROM scholarships
        WHERE status = 'active'
    ")->fetch();

    // Convert SQL result rows into chart labels and counts.
    $chart = static function (array $rows): array {
        return [
            'labels' => array_column($rows, 'label'),
            'counts' => array_map(
                'intval',
                array_column($rows, 'total')
            )
        ];
    };

    $states = $pdo->query("
        SELECT st.state_name AS label,
               COUNT(s.scholarship_id) AS total
        FROM states st
        LEFT JOIN scholarships s
            ON s.state_id = st.state_id
            AND s.status = 'active'
            AND s.national_or_state_local = 'State/Local'
        WHERE st.state_code <> 'NA'
        GROUP BY st.state_id, st.state_name
        ORDER BY total DESC, st.state_name
    ")->fetchAll();

    $themes = $pdo->query("
        SELECT COALESCE(nt.theme_name, 'Unassigned') AS label,
               COUNT(*) AS total
        FROM scholarships s
        LEFT JOIN national_themes nt
            ON nt.theme_id = s.theme_id
        WHERE s.status = 'active'
          AND s.national_or_state_local = 'National'
        GROUP BY nt.theme_id, nt.theme_name
        ORDER BY total DESC, label
    ")->fetchAll();

    // Award buckets use non-overlapping numeric ranges.
    $awards = $pdo->query("
        SELECT
            COUNT(CASE WHEN amount < 1000 THEN 1 END) AS low,
            COUNT(CASE WHEN amount >= 1000 AND amount < 5000
                THEN 1 END) AS medium,
            COUNT(CASE WHEN amount >= 5000 AND amount < 10000
                THEN 1 END) AS high,
            COUNT(CASE WHEN amount >= 10000 THEN 1 END) AS highest,
            COUNT(CASE WHEN amount IS NULL THEN 1 END) AS unknown
        FROM (
            SELECT COALESCE(
                award_amount_min, award_amount_max
            ) AS amount
            FROM scholarships
            WHERE status = 'active'
        ) AS amounts
    ")->fetch();

    $deadlineRows = $pdo->query("
        SELECT MONTH(application_deadline) AS month_number,
               COUNT(*) AS total
        FROM scholarships
        WHERE status = 'active'
          AND application_deadline IS NOT NULL
        GROUP BY MONTH(application_deadline)
    ")->fetchAll();

    // Initialize all months, including months with no deadlines.
    $deadlineCounts = array_fill(0, 12, 0);

    foreach ($deadlineRows as $row) {
        $month = (int) $row['month_number'];

        if ($month >= 1 && $month <= 12) {
            $deadlineCounts[$month - 1] = (int) $row['total'];
        }
    }

    $categories = $pdo->query("
        SELECT c.category_name AS label,
               COUNT(DISTINCT s.scholarship_id) AS total
        FROM categories c
        JOIN scholarship_categories sc
            ON sc.category_id = c.category_id
        JOIN scholarships s
            ON s.scholarship_id = sc.scholarship_id
        WHERE s.status = 'active'
        GROUP BY c.category_id, c.category_name
        ORDER BY total DESC, label
    ")->fetchAll();

    $fields = $pdo->query("
        SELECT f.field_name AS label,
               COUNT(DISTINCT s.scholarship_id) AS total
        FROM fields_of_study f
        JOIN scholarship_fields sf
            ON sf.field_id = f.field_id
        JOIN scholarships s
            ON s.scholarship_id = sf.scholarship_id
        WHERE s.status = 'active'
        GROUP BY f.field_id, f.field_name
        ORDER BY total DESC, label
    ")->fetchAll();

    $levels = $pdo->query("
        SELECT
            COUNT(CASE WHEN school_level = 'Middle School'
                THEN 1 END) AS middle_only,
            COUNT(CASE WHEN school_level = 'High School'
                THEN 1 END) AS high_only,
            COUNT(CASE WHEN school_level = 'Both'
                THEN 1 END) AS both_levels,
            COUNT(CASE WHEN school_level IS NULL
                THEN 1 END) AS unknown
        FROM scholarships
        WHERE status = 'active'
    ")->fetch();

    return [
        'summary' => $summary,

        'charts' => [
            'states' => $chart($states),
            'themes' => $chart($themes),

            'awards' => [
                'labels' => [
                    'Under $1,000',
                    '$1,000–$4,999',
                    '$5,000–$9,999',
                    '$10,000 or more',
                    'Not specified'
                ],
                'counts' => array_map('intval', [
                    $awards['low'],
                    $awards['medium'],
                    $awards['high'],
                    $awards['highest'],
                    $awards['unknown']
                ])
            ],

            'deadlines' => [
                'labels' => [
                    'Jan', 'Feb', 'Mar', 'Apr',
                    'May', 'Jun', 'Jul', 'Aug',
                    'Sep', 'Oct', 'Nov', 'Dec'
                ],
                'counts' => $deadlineCounts
            ],

            'categories' => $chart($categories),
            'fields' => $chart($fields),

            'levels' => [
                'labels' => [
                    'Middle School',
                    'High School',
                    'Both',
                    'Not specified'
                ],
                'counts' => array_map('intval', [
                    $levels['middle_only'],
                    $levels['high_only'],
                    $levels['both_levels'],
                    $levels['unknown']
                ])
            ]
        ]
    ];
}

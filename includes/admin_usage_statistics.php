<?php
declare(strict_types=1);

// Fixed, read-only queries; no personal information is returned.
function adminUsageQueries(): array
{
    return [
        'Users by role' => 'SELECT r.role_name AS label, COUNT(u.user_id) AS total
            FROM roles r LEFT JOIN users u ON u.role_id = r.role_id
            GROUP BY r.role_id, r.role_name ORDER BY total DESC, label',
        'Most-saved scholarships' => 'SELECT s.scholarship_name AS label, COUNT(*) AS total
            FROM saved_scholarships b JOIN scholarships s ON s.scholarship_id = b.scholarship_id
            GROUP BY s.scholarship_id, s.scholarship_name ORDER BY total DESC, label, s.scholarship_id LIMIT 10',
        'Most-searched states' => 'SELECT s.state_name AS label, COUNT(*) AS total
            FROM search_log l JOIN states s ON CAST(l.state_filter AS BINARY) = CAST(s.state_id AS BINARY)
            GROUP BY s.state_id, s.state_name ORDER BY total DESC, label LIMIT 10',
        'Most-searched fields' => 'SELECT f.field_name AS label, COUNT(*) AS total
            FROM search_log l JOIN fields_of_study f ON CAST(l.field_filter AS BINARY) = CAST(f.field_id AS BINARY)
            GROUP BY f.field_id, f.field_name ORDER BY total DESC, label LIMIT 10',
    ];
}

function loadAdminUsageStatistics(PDO $pdo): array
{
    $results = [];
    foreach (adminUsageQueries() as $label => $sql) {
        $results[$label] = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    return $results;
}

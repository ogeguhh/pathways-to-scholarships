<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 6 — Data Quality Dashboard
 *
 * Reports data quality issues without changing scholarship records.
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/config.php';

// Keep the same development-only access restriction as
// the existing admin scholarship management page.
require_role('Administrator');

ensure_session();

$pdo = getDBConnection();

// Verification dates become stale after six calendar months.

// Each query is read-only and returns records needing review.
$qualityChecks = [
    'Expired Deadlines' => [
        'description' => 'Scholarships with application deadlines in the past.',
        'sql' => "
            SELECT scholarship_id, scholarship_name,
                   application_deadline AS issue_value
            FROM scholarships
            WHERE status = 'active'
              AND application_deadline < CURRENT_DATE()
            ORDER BY application_deadline ASC
        "
    ],
    'Stale Verification Dates' => [
        'description' => 'Scholarships verified more than six months ago. Missing dates are reported under Missing Key Fields.',
        'sql' => "
            SELECT scholarship_id, scholarship_name,
                   verification_date AS issue_value
            FROM scholarships
            WHERE status = 'active'
              AND verification_date IS NOT NULL
              AND verification_date < DATE_SUB(
                  CURRENT_DATE(), INTERVAL 6 MONTH
              )
            ORDER BY verification_date ASC
        "
    ],
    'Missing Key Fields' => [
        'description' => 'Scholarships with missing important information.',
        'sql' => "
            SELECT scholarship_id, scholarship_name,
                   CONCAT_WS(', ',
                       IF(TRIM(scholarship_name) = '',
                          'Name', NULL),
                       IF(official_url IS NULL
                          OR TRIM(official_url) = '',
                          'Official URL', NULL),
                       IF(application_deadline IS NULL
                          AND rolling_deadline = 0,
                          'Deadline', NULL),
                       IF(verification_date IS NULL,
                          'Verification Date', NULL)
                   ) AS issue_value
            FROM scholarships
            WHERE status = 'active'
              AND (
                  scholarship_name IS NULL
                  OR TRIM(scholarship_name) = ''
                  OR official_url IS NULL
                  OR TRIM(official_url) = ''
                  OR (
                      application_deadline IS NULL
                      AND rolling_deadline = 0
                  )
                  OR verification_date IS NULL
              )
            ORDER BY scholarship_name
        "
    ],
    'Possible Duplicates' => [
        'description' => 'Scholarships from the same provider with similar names and different official URLs. These are candidates for manual review.',
        'sql' => "
            SELECT
                s.scholarship_id,
                s.scholarship_name,
                s.official_url,
                other.scholarship_id AS other_id,
                other.scholarship_name AS other_name,
                other.official_url AS other_url
            FROM scholarships s
            JOIN scholarships other
              ON other.provider_id = s.provider_id
             AND other.scholarship_id > s.scholarship_id
            WHERE s.status = 'active'
              AND other.status = 'active'
              AND s.normalized_url IS NOT NULL
              AND other.normalized_url IS NOT NULL
              AND BINARY s.normalized_url <>
                  BINARY other.normalized_url
            ORDER BY s.scholarship_name
        "
    ]
];

function normalizeDuplicateName(string $name): string
{
    $name = mb_strtolower(trim($name), 'UTF-8');
    $name = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name);

    return trim($name ?? '');
}

// Similarity is a review aid, not an automatic duplicate rule.
function scholarshipNamesAreSimilar(string $first, string $second): bool
{
    $first = normalizeDuplicateName($first);
    $second = normalizeDuplicateName($second);

    if ($first === '' || $second === '') {
        return false;
    }

    if ($first === $second) {
        return true;
    }

    similar_text($first, $second, $percentage);

    return $percentage >= 85;
}

$results = [];

foreach ($qualityChecks as $name => $check) {
    $stmt = $pdo->query($check['sql']);

    $records = $stmt->fetchAll();

    if ($name === 'Possible Duplicates') {
        $flagged = [];

        foreach ($records as $pair) {
            if (!scholarshipNamesAreSimilar(
                $pair['scholarship_name'],
                $pair['other_name']
            )) {
                continue;
            }

            $id = (int) $pair['scholarship_id'];
            $otherId = (int) $pair['other_id'];

            foreach ([
                [$id, $pair['scholarship_name'],
                    $pair['official_url'], $otherId,
                    $pair['other_name'], $pair['other_url']],
                [$otherId, $pair['other_name'],
                    $pair['other_url'], $id,
                    $pair['scholarship_name'], $pair['official_url']]
            ] as $match) {
                [$recordId, $recordName, $url,
                    $matchingId, $matchingName, $matchingUrl] = $match;

                if (!isset($flagged[$recordId])) {
                    $flagged[$recordId] = [
                        'scholarship_id' => $recordId,
                        'scholarship_name' => $recordName,
                        'issue_value' => $url
                    ];
                }

                $flagged[$recordId]['issue_value'] .=
                    ' | Possible match #' . $matchingId .
                    ': ' . $matchingName . ' (' . $matchingUrl . ')';
            }
        }

        $records = array_values($flagged);
    }

    $results[$name] = [
        'description' => $check['description'],
        'records' => $records
    ];
}

$pageTitle = 'Data Quality Dashboard | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main class="container py-5">
    <h1 class="mb-3">Data Quality Dashboard</h1>

    <p class="lead">
        Review scholarship data quality issues before exporting
        or sharing the dataset.
    </p>

    <div class="row g-3 mb-5">
        <?php foreach ($results as $name => $result): ?>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h2 class="h6"><?= e($name) ?></h2>

                        <p class="display-6 mb-0">
                            <?= count($result['records']) ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php foreach ($results as $name => $result): ?>
        <section class="mb-5">
            <h2 class="h4"><?= e($name) ?></h2>

            <p class="text-muted">
                <?= e($result['description']) ?>
            </p>

            <?php if ($result['records'] === []): ?>
                <div class="alert alert-success">
                    No matching issues found.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>Scholarship ID</th>
                                <th>Scholarship Name</th>
                                <th>Issue Details</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($result['records'] as $record): ?>
                                <tr>
                                    <td>
                                        <?= (int) $record['scholarship_id'] ?>
                                    </td>

                                    <td>
                                        <?= e($record['scholarship_name']) ?>
                                    </td>

                                    <td>
                                        <?= e(
                                            (string) (
                                                $record['issue_value']
                                                ?? 'Not specified'
                                            )
                                        ) ?>
                                    </td>

                                    <td>
                                        <a
                                            href="/admin/scholarship_view.php?id=<?= (int) $record['scholarship_id'] ?>"
                                            class="btn btn-sm btn-outline-primary">
                                            Review
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</main>

<?php
require_once $projectRoot . '/includes/footer.php';
?>

<?php
declare(strict_types=1);

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/scholarship_statistics.php';

$pdo = getDBConnection();
$statistics = loadScholarshipStatistics($pdo);

$pageTitle = 'Scholarship Facts | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main class="container py-5">
    <h1 class="mb-3">Scholarship Facts</h1>

    <p class="lead">
        Explore scholarship opportunities in our current dataset.
        These statistics update as scholarship records change.
    </p>

    <?php require $projectRoot . '/includes/scholarship_summary_cards.php'; ?>
    <?php require $projectRoot . '/includes/scholarship_charts.php'; ?>
</main>

<?php
require_once $projectRoot . '/includes/footer.php';
?>

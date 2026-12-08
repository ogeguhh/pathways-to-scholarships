<?php
// This partial is included only by the authorized administrative dashboard.
require_once __DIR__ . '/security.php';
require_role('Administrator');
require_once __DIR__ . '/admin_usage_statistics.php';
try {
    $usageStatistics = loadAdminUsageStatistics($pdo);
} catch (PDOException $error) {
    error_log('Admin usage statistics query failed.');
    $usageStatistics = null;
}
?>
<section class="mb-5" aria-labelledby="usage-heading">
    <h2 id="usage-heading" class="h3 mb-2">Admin Usage Statistics</h2>
    <p class="text-muted">All recorded activity. User counts include inactive accounts;
        saves reflect current bookmarks. Search counts include recorded filter selections only,
        excluding unfiltered searches and repeated identical searches suppressed by the existing logger.</p>
    <?php if ($usageStatistics === null): ?>
        <p role="status">Usage statistics are temporarily unavailable.</p>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($usageStatistics as $heading => $rows): ?>
                <div class="col-12 col-lg-6">
                    <div class="card h-100"><div class="card-body">
                        <h3 class="h5"><?= e($heading) ?></h3>
                        <?php if (!$rows): ?>
                            <p class="text-muted mb-0">No activity recorded yet.</p>
                        <?php else: ?>
                            <div class="table-responsive" tabindex="0" role="region" aria-label="<?= e($heading) ?>">
                                <table class="table table-sm mb-0">
                                    <caption class="visually-hidden"><?= e($heading) ?></caption>
                                    <thead><tr><th scope="col">Name</th><th scope="col" class="text-end">Count</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($rows as $row): ?>
                                        <tr><th scope="row" class="text-break"><?= e($row['label']) ?></th>
                                            <td class="text-end"><?= number_format((int) $row['total']) ?></td></tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Administrative Import Validation Report
 *
 * Displays staged scholarship records and validation results.
 * Supports administrative review, commitment and rollback.
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/config.php';

require_role('Administrator');

// Validate the requested import batch.

$batchId = filter_input(
    INPUT_GET,
    'batch_id',
    FILTER_VALIDATE_INT
);

if (
    $batchId === false ||
    $batchId === null ||
    $batchId < 1
) {
    http_response_code(400);
    exit('A valid import batch ID is required.');
}

$pdo = getDBConnection();

// Retrieve the import batch.

$batchStmt = $pdo->prepare(
    'SELECT *
     FROM import_batches
     WHERE import_batch_id = :batch_id'
);

$batchStmt->execute([
    ':batch_id' => $batchId
]);

$batch = $batchStmt->fetch();

if (!$batch) {
    http_response_code(404);
    exit('Import batch not found.');
}

// Retrieve staged scholarship records.

$rowStmt = $pdo->prepare(
    'SELECT
        `row_number`,
        raw_data,
        validation_status,
        validation_message
     FROM import_staging_rows
     WHERE import_batch_id = :batch_id
     ORDER BY `row_number`'
);

$rowStmt->execute([
    ':batch_id' => $batchId
]);

$rows = $rowStmt->fetchAll();

// Prepare batch summary.

$totalRows = (int) $batch['total_rows'];
$readyRows = (int) $batch['ready_rows'];
$warningRows = (int) $batch['warning_rows'];
$duplicateRows = (int) $batch['duplicate_rows'];
$errorRows = (int) $batch['error_rows'];

$eligibleRows = $readyRows + $warningRows;

$batchStatus = (string) $batch['batch_status'];

$isValidated = $batchStatus === 'validated';
$isCommitted = $batchStatus === 'committed';
$isRolledBack = $batchStatus === 'rolled_back';

$canCommit = $isValidated && $eligibleRows > 0;

$statusLabel = match ($batchStatus) {
    'validated' => 'Validated',
    'committed' => 'Committed',
    'rolled_back' => 'Rolled Back',
    default => ucfirst(
        str_replace('_', ' ', $batchStatus)
    ),
};

$statusColor = match ($batchStatus) {
    'validated' => 'primary',
    'committed' => 'success',
    'rolled_back' => 'secondary',
    default => 'secondary',
};

$summary = [
    [
        'label' => 'Total Rows',
        'count' => $totalRows,
        'icon' => 'bi-file-earmark-spreadsheet',
        'color' => 'primary',
        'description' => 'Records in this uploaded file'
    ],
    [
        'label' => 'Ready',
        'count' => $readyRows,
        'icon' => 'bi-check-circle',
        'color' => 'success',
        'description' => 'Passed validation'
    ],
    [
        'label' => 'Warning',
        'count' => $warningRows,
        'icon' => 'bi-exclamation-triangle',
        'color' => 'warning',
        'description' => 'Eligible for import after review'
    ],
    [
        'label' => 'Duplicate',
        'count' => $duplicateRows,
        'icon' => 'bi-files',
        'color' => 'secondary',
        'description' => 'Excluded duplicate records'
    ],
    [
        'label' => 'Error',
        'count' => $errorRows,
        'icon' => 'bi-x-circle',
        'color' => 'danger',
        'description' => 'Blocking validation problems'
    ],
];

$pageTitle =
    'Import Validation | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Page header -->

    <section class="hero-section">

        <div class="container">

            <div class="hero-eyebrow mb-3">
                Administration &bull; Data Validation
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3">

                <span class="badge bg-light text-dark">

                    Batch #<?= (int) $batchId ?>

                </span>

                <span class="badge bg-<?= e($statusColor) ?>">

                    <?= e($statusLabel) ?>

                </span>

            </div>

            <h1 class="mb-3">
                Import Validation Report
            </h1>

            <p class="mb-4">

                Review scholarship data, identify validation
                issues and manage records before they enter
                the master scholarship database.

            </p>

            <div class="d-flex flex-wrap gap-2">

                <a href="/admin/import.php"
                   class="btn btn-light">

                    <i class="bi bi-cloud-arrow-up me-2"
                       aria-hidden="true"></i>

                    Import Scholarships

                </a>

                <a href="/admin/import_history.php"
                   class="btn btn-outline-light">

                    <i class="bi bi-clock-history me-2"
                       aria-hidden="true"></i>

                    Import History

                </a>

                <a href="/admin/dashboard.php"
                   class="btn btn-outline-light">

                    Admin Dashboard

                </a>

            </div>

        </div>

    </section>

    <div class="container py-5">

        <!-- Batch information -->

        <section class="card mb-4"
                 aria-labelledby="batch-heading">

            <div class="card-body p-4">

                <div class="d-flex flex-wrap
                            justify-content-between
                            align-items-center gap-3 mb-4">

                    <div>

                        <h2 id="batch-heading"
                            class="h4 mb-1">

                            <i class="bi bi-folder2-open me-2"
                               aria-hidden="true"></i>

                            Import Batch #<?= (int) $batchId ?>

                        </h2>

                        <p class="small text-muted mb-0">

                            Uploaded file and processing information

                        </p>

                    </div>

                    <span class="badge bg-<?= e($statusColor) ?> fs-6">

                        <?= e($statusLabel) ?>

                    </span>

                </div>

                <dl class="row g-4 mb-0">

                    <div class="col-12 col-md-6">

                        <dt class="small text-muted mb-1">
                            Uploaded File
                        </dt>

                        <dd class="fw-semibold text-break mb-0">

                            <i class="bi bi-file-earmark-spreadsheet me-2"
                               aria-hidden="true"></i>

                            <?= e($batch['file_name']) ?>

                        </dd>

                    </div>

                    <div class="col-12 col-md-6">

                        <dt class="small text-muted mb-1">
                            Contributing Student
                        </dt>

                        <dd class="fw-semibold mb-0">

                            <?= e(
                                $batch['contributing_student']
                                ?: 'Not identified'
                            ) ?>

                        </dd>

                    </div>

                    <div class="col-12 col-md-4">

                        <dt class="small text-muted mb-1">
                            Uploaded At
                        </dt>

                        <dd class="mb-0">

                            <?= e(
                                $batch['imported_at']
                                ?? 'Not available'
                            ) ?>

                        </dd>

                    </div>

                    <div class="col-12 col-md-4">

                        <dt class="small text-muted mb-1">
                            Committed At
                        </dt>

                        <dd class="mb-0">

                            <?= e(
                                $batch['committed_at']
                                ?? 'Not committed'
                            ) ?>

                        </dd>

                    </div>

                    <div class="col-12 col-md-4">

                        <dt class="small text-muted mb-1">
                            Rolled Back At
                        </dt>

                        <dd class="mb-0">

                            <?= e(
                                $batch['rolled_back_at']
                                ?? 'Not rolled back'
                            ) ?>

                        </dd>

                    </div>

                </dl>

            </div>

        </section>

        <!-- Validation summary -->

        <section class="mb-4"
                 aria-labelledby="summary-heading">

            <h2 id="summary-heading"
                class="section-heading mb-3">

                Validation Overview

            </h2>

            <div class="row g-3">

                <?php foreach ($summary as $item): ?>

                    <div class="col-12 col-sm-6 col-lg">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi <?= e($item['icon']) ?>
                                          fs-4 text-<?= e(
                                              $item['color'] === 'warning'
                                                  ? 'dark'
                                                  : $item['color']
                                          ) ?>"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="stat-label">

                                <?= e($item['label']) ?>

                            </h3>

                            <div class="stat-number">

                                <?= number_format(
                                    $item['count']
                                ) ?>

                            </div>

                            <p class="small text-muted mb-0 mt-2">

                                <?= e($item['description']) ?>

                            </p>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- Validation distribution -->

        <?php if ($totalRows > 0): ?>

            <section class="card mb-4"
                     aria-labelledby="distribution-heading">

                <div class="card-body p-4">

                    <h2 id="distribution-heading"
                        class="h5 mb-3">

                        Validation Distribution

                    </h2>

                    <?php

                    $distribution = [
                        [
                            'label' => 'Ready',
                            'count' => $readyRows,
                            'color' => 'success'
                        ],
                        [
                            'label' => 'Warning',
                            'count' => $warningRows,
                            'color' => 'warning'
                        ],
                        [
                            'label' => 'Duplicate',
                            'count' => $duplicateRows,
                            'color' => 'secondary'
                        ],
                        [
                            'label' => 'Error',
                            'count' => $errorRows,
                            'color' => 'danger'
                        ],
                    ];

                    ?>

                    <div class="progress mb-4"
                         style="height: 24px;"
                         aria-hidden="true">

                        <?php foreach ($distribution as $item): ?>

                            <?php if ($item['count'] > 0): ?>

                                <?php

                                $percentage =
                                    ($item['count'] / $totalRows)
                                    * 100;

                                ?>

                                <div class="progress-bar bg-<?= e($item['color']) ?>"
                                     style="width: <?= e(
                                         number_format(
                                             $percentage,
                                             4,
                                             '.',
                                             ''
                                         )
                                     ) ?>%;">

                                </div>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    </div>

                    <div class="row g-3">

                        <?php foreach ($distribution as $item): ?>

                            <div class="col-6 col-md-3">

                                <div class="d-flex
                                            align-items-center gap-2">

                                    <span class="rounded bg-<?= e($item['color']) ?>"
                                          style="width: 12px; height: 12px;"
                                          aria-hidden="true">

                                    </span>

                                    <span class="small">

                                        <?= e($item['label']) ?>

                                    </span>

                                </div>

                                <div class="fw-bold mt-1">

                                    <?= number_format(
                                        $item['count']
                                    ) ?>

                                    <span class="small text-muted fw-normal">

                                        (<?= number_format(
                                            ($item['count'] / $totalRows)
                                            * 100,
                                            1
                                        ) ?>%)

                                    </span>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            </section>

        <?php endif; ?>

        <!-- Batch status and management controls -->

        <section class="card mb-5"
                 aria-labelledby="management-heading">

            <div class="card-body p-4">

                <h2 id="management-heading"
                    class="h5 mb-3">

                    <i class="bi bi-database-check me-2"
                       aria-hidden="true"></i>

                    Batch Management

                </h2>

                <?php if ($isCommitted): ?>

                    <div class="alert alert-success">

                        <h3 class="h6">

                            <i class="bi bi-check-circle me-2"
                               aria-hidden="true"></i>

                            Batch Successfully Committed

                        </h3>

                        <p class="mb-0">

                            This batch has been committed to the
                            scholarship database. The original
                            validation results remain available
                            for administrative review.

                        </p>

                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-4">

                        <a href="/admin/scholarships.php"
                           class="btn btn-primary">

                            View Master Scholarship List

                        </a>

                        <a href="/admin/data_quality.php"
                           class="btn btn-outline-secondary">

                            Data Quality Dashboard

                        </a>

                    </div>

                    <hr>

                    <h3 class="h6 text-danger mt-4">

                        Rollback Import

                    </h3>

                    <p class="small text-muted">

                        Rolling back this batch removes the
                        scholarships imported by this batch.
                        Related eligibility information and
                        saved scholarship associations may
                        also be removed. Use this action only
                        when necessary.

                    </p>

                    <form method="post"
                          action="import_rollback.php"
                          onsubmit="return confirm('Roll back this batch and remove its imported scholarships?');">

                        <input type="hidden"
                               name="batch_id"
                               value="<?= (int) $batchId ?>">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e(csrf_token()) ?>">

                        <button type="submit"
                                class="btn btn-outline-danger">

                            <i class="bi bi-arrow-counterclockwise me-2"
                               aria-hidden="true"></i>

                            Rollback Batch

                        </button>

                    </form>

                <?php elseif ($isRolledBack): ?>

                    <div class="alert alert-secondary mb-0">

                        <h3 class="h6">

                            Batch Rolled Back

                        </h3>

                        <p class="mb-0">

                            This batch was rolled back. Its
                            staging records remain available
                            for review and import history.

                        </p>

                    </div>

                <?php elseif ($canCommit): ?>

                    <div class="alert alert-info">

                        <h3 class="h6">

                            <?= number_format($eligibleRows) ?>

                            Records Eligible for Import

                        </h3>

                        <p class="mb-0">

                            Ready and Warning records are
                            eligible for commitment. Duplicate
                            and Error records are excluded.

                        </p>

                    </div>

                    <?php if ($warningRows > 0): ?>

                        <div class="alert alert-warning">

                            <strong>

                                <?= number_format($warningRows) ?>

                                records contain warnings.

                            </strong>

                            Review these records before
                            committing the batch. Do not invent
                            missing scholarship information.

                        </div>

                    <?php endif; ?>

                    <?php if ($errorRows > 0): ?>

                        <div class="alert alert-danger">

                            <?= number_format($errorRows) ?>

                            records contain blocking validation
                            errors and will not be imported.

                        </div>

                    <?php endif; ?>

                    <form method="post"
                          action="import_commit.php"
                          onsubmit="return confirm('Commit the valid scholarships in this batch?');">

                        <input type="hidden"
                               name="batch_id"
                               value="<?= (int) $batchId ?>">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e(csrf_token()) ?>">

                        <button type="submit"
                                class="btn btn-success">

                            <i class="bi bi-database-check me-2"
                               aria-hidden="true"></i>

                            Commit Batch

                        </button>

                    </form>

                <?php elseif ($isValidated): ?>

                    <div class="alert alert-warning mb-0">

                        <strong>
                            No eligible records to commit.
                        </strong>

                        All records in this batch require
                        correction or were identified as
                        duplicates.

                    </div>

                <?php else: ?>

                    <div class="alert alert-secondary mb-0">

                        This batch is not currently available
                        for commitment or rollback.

                    </div>

                <?php endif; ?>

            </div>

        </section>

        <!-- Validation results -->

        <section class="card mb-4"
                 aria-labelledby="results-heading">

            <div class="card-header bg-white p-4">

                <h2 id="results-heading"
                    class="h4 mb-2">

                    <i class="bi bi-list-check me-2"
                       aria-hidden="true"></i>

                    Detailed Validation Results

                </h2>

                <p class="small text-muted mb-0">

                    Search scholarship records or filter by
                    validation status to review individual
                    issues.

                </p>

            </div>

            <div class="card-body p-4">

                <!-- Search and filter controls -->

                <div class="row g-3 mb-4">

                    <div class="col-12 col-md-6">

                        <label for="validationSearch"
                               class="form-label fw-semibold">

                            Search Records

                        </label>

                        <input type="search"
                               id="validationSearch"
                               class="form-control"
                               placeholder="Scholarship, provider or message">

                    </div>

                    <div class="col-12 col-md-4">

                        <label for="validationStatus"
                               class="form-label fw-semibold">

                            Validation Status

                        </label>

                        <select id="validationStatus"
                                class="form-select">

                            <option value="">
                                All Statuses
                            </option>

                            <option value="Ready">

                                Ready (<?= $readyRows ?>)

                            </option>

                            <option value="Warning">

                                Warning (<?= $warningRows ?>)

                            </option>

                            <option value="Duplicate">

                                Duplicate (<?= $duplicateRows ?>)

                            </option>

                            <option value="Error">

                                Error (<?= $errorRows ?>)

                            </option>

                        </select>

                    </div>

                    <div class="col-12 col-md-2
                                d-flex align-items-end">

                        <button type="button"
                                id="resetValidationFilters"
                                class="btn btn-outline-secondary w-100">

                            Reset

                        </button>

                    </div>

                </div>

                <p id="validationResultCount"
                   class="small text-muted mb-3"
                   role="status"
                   aria-live="polite">

                    Showing <?= number_format(count($rows)) ?>

                    records

                </p>

                <!-- Results table -->

                <div class="table-responsive"
                     tabindex="0"
                     role="region"
                     aria-label="Import validation results">

                    <table class="table table-striped
                                  table-hover align-middle mb-0"
                           id="validationTable">

                        <caption class="visually-hidden">

                            Individual scholarship import
                            validation results

                        </caption>

                        <thead class="table-light">

                            <tr>

                                <th scope="col">
                                    CSV Row
                                </th>

                                <th scope="col">
                                    Scholarship Name
                                </th>

                                <th scope="col">
                                    Provider
                                </th>

                                <th scope="col">
                                    Status
                                </th>

                                <th scope="col">
                                    Validation Message
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($rows as $row): ?>

                                <?php

                                $data = json_decode(
                                    (string) $row['raw_data'],
                                    true
                                );

                                if (!is_array($data)) {
                                    $data = [];
                                }

                                $status =
                                    (string) $row['validation_status'];

                                $badgeColor = match ($status) {
                                    'Ready' => 'success',
                                    'Warning' => 'warning',
                                    'Duplicate' => 'secondary',
                                    'Error' => 'danger',
                                    default => 'secondary',
                                };

                                $message =
                                    $row['validation_message']
                                    ?: 'No issues found.';

                                ?>

                                <tr class="validation-row"
                                    data-status="<?= e($status) ?>">

                                    <td class="text-nowrap">

                                        <span class="fw-semibold">

                                            <?= (int) $row['row_number'] ?>

                                        </span>

                                    </td>

                                    <td class="text-break"
                                        style="min-width: 180px;">

                                        <span class="fw-semibold">

                                            <?= e(
                                                $data['Scholarship name']
                                                ?? ''
                                            ) ?>

                                        </span>

                                    </td>

                                    <td class="text-break"
                                        style="min-width: 150px;">

                                        <?= e(
                                            $data['Scholarship provider/organization']
                                            ?? ''
                                        ) ?>

                                    </td>

                                    <td>

                                        <span class="badge bg-<?= e($badgeColor) ?>
                                            <?= $status === 'Warning'
                                                ? 'text-dark'
                                                : '' ?>">

                                            <?= e($status) ?>

                                        </span>

                                    </td>

                                    <td class="small text-break"
                                        style="min-width: 240px;">

                                        <?= e($message) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            <tr id="validationEmptyRow"
                                <?= $rows ? 'hidden' : '' ?>>

                                <td colspan="5"
                                    class="text-center py-5">

                                    <i class="bi bi-search
                                              fs-2 text-muted"
                                       aria-hidden="true"></i>

                                    <p class="fw-semibold mt-3 mb-1">

                                        No matching records found

                                    </p>

                                    <p class="small text-muted mb-0">

                                        Try changing your search
                                        or validation status filter.

                                    </p>

                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

        <!-- Validation guidance -->

        <section class="card mb-4"
                 aria-labelledby="guidance-heading">

            <div class="card-body p-4">

                <h2 id="guidance-heading"
                    class="h5 mb-4">

                    Understanding Validation Results

                </h2>

                <div class="row g-3">

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="border rounded p-3 h-100">

                            <span class="badge bg-success mb-3">

                                Ready

                            </span>

                            <p class="small mb-0">

                                Records that passed validation
                                and can be imported into the
                                scholarship database.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="border rounded p-3 h-100">

                            <span class="badge bg-warning text-dark mb-3">

                                Warning

                            </span>

                            <p class="small mb-0">

                                Records with nonblocking issues,
                                such as missing or descriptive
                                scholarship information.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="border rounded p-3 h-100">

                            <span class="badge bg-secondary mb-3">

                                Duplicate

                            </span>

                            <p class="small mb-0">

                                Records identified as duplicates.
                                Review existing records for
                                possible information updates.

                            </p>

                        </div>

                    </div>

                    <div class="col-12 col-md-6 col-xl-3">

                        <div class="border rounded p-3 h-100">

                            <span class="badge bg-danger mb-3">

                                Error

                            </span>

                            <p class="small mb-0">

                                Records containing blocking
                                validation issues that require
                                correction before import.

                            </p>

                        </div>

                    </div>

                </div>

            </div>

        </section>

        <!-- Administrative navigation -->

        <section class="card">

            <div class="card-body p-4">

                <h2 class="h5 mb-3">

                    Administrative Resources

                </h2>

                <div class="d-flex flex-wrap gap-2">

                    <a href="/admin/import.php"
                       class="btn btn-outline-primary">

                        Import Another File

                    </a>

                    <a href="/admin/import_history.php"
                       class="btn btn-outline-secondary">

                        Import History

                    </a>

                    <a href="/admin/scholarships.php"
                       class="btn btn-outline-secondary">

                        Master Scholarship List

                    </a>

                    <a href="/admin/data_quality.php"
                       class="btn btn-outline-secondary">

                        Data Quality Dashboard

                    </a>

                </div>

            </div>

        </section>

    </div>

</main>

<script>
(function () {

    'use strict';

    const searchInput =
        document.getElementById('validationSearch');

    const statusSelect =
        document.getElementById('validationStatus');

    const resetButton =
        document.getElementById('resetValidationFilters');

    const resultCount =
        document.getElementById('validationResultCount');

    const emptyRow =
        document.getElementById('validationEmptyRow');

    const rows = Array.from(
        document.querySelectorAll(
            '#validationTable .validation-row'
        )
    );

    // Cache searchable row text.

    const records = rows.map(function (row) {

        return {
            element: row,
            status: row.dataset.status,
            text: row.textContent.toLowerCase()
        };

    });

    function filterRecords() {

        const keyword =
            searchInput.value.trim().toLowerCase();

        const selectedStatus =
            statusSelect.value;

        let visibleCount = 0;

        records.forEach(function (record) {

            const matchesKeyword =
                keyword === '' ||
                record.text.includes(keyword);

            const matchesStatus =
                selectedStatus === '' ||
                record.status === selectedStatus;

            const visible =
                matchesKeyword && matchesStatus;

            record.element.hidden = !visible;

            if (visible) {
                visibleCount++;
            }

        });

        resultCount.textContent =
            'Showing ' +
            visibleCount.toLocaleString() +
            ' of ' +
            records.length.toLocaleString() +
            ' records';

        emptyRow.hidden = visibleCount !== 0;
    }

    searchInput.addEventListener(
        'input',
        filterRecords
    );

    statusSelect.addEventListener(
        'change',
        filterRecords
    );

    resetButton.addEventListener(
        'click',
        function () {

            searchInput.value = '';
            statusSelect.value = '';

            filterRecords();

            searchInput.focus();
        }
    );

    filterRecords();

})();
</script>

<?php
require_once $projectRoot . '/includes/footer.php';
?>

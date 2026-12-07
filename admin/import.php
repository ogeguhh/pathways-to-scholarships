<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Administrative Scholarship Import
 *
 * Supports CSV and XLSX uploads.
 * Excel files are converted to CSV in the browser.
 * Server-side validation occurs before staging.
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/config.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/import_service.php';

require_role('Administrator');

$errors = [];
$uploadedBatches = [];

$maxFiles = 5;
$maxFileSize = 5 * 1024 * 1024;
$maxTotalSize = 20 * 1024 * 1024;

// Process uploaded scholarship files.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {

        $errors[] =
            'Invalid form submission. Refresh and try again.';

    } elseif (
        !isset($_FILES['scholarship_files']) ||
        !is_array($_FILES['scholarship_files']['name'] ?? null)
    ) {

        $errors[] = 'Please select at least one file.';

    } else {

        $files = $_FILES['scholarship_files'];
        $fileCount = count($files['name']);

        if ($fileCount < 1 || $fileCount > $maxFiles) {

            $errors[] =
                'Upload between 1 and 5 files at a time.';

        } elseif (
            !is_array($files['size'] ?? null) ||
            !is_array($files['error'] ?? null) ||
            !is_array($files['tmp_name'] ?? null)
        ) {

            $errors[] = 'Invalid upload structure.';

        } else {

            $totalSize = 0;
            $validStructure = true;

            foreach ($files['name'] as $index => $filename) {

                if (
                    !is_string($filename) ||
                    !is_int($files['error'][$index] ?? null) ||
                    !is_int($files['size'][$index] ?? null) ||
                    !is_string($files['tmp_name'][$index] ?? null) ||
                    $files['size'][$index] < 0
                ) {

                    $validStructure = false;
                    break;
                }

                $totalSize += $files['size'][$index];
            }

            if (!$validStructure) {

                $errors[] = 'Invalid upload structure.';

            } elseif ($totalSize > $maxTotalSize) {

                $errors[] =
                    'Combined upload size exceeds 20 MB.';

            } else {

                foreach ($files['name'] as $index => $filename) {

                    $uploadError = $files['error'][$index];
                    $fileSize = $files['size'][$index];
                    $temporaryPath = $files['tmp_name'][$index];

                    if ($uploadError !== UPLOAD_ERR_OK) {

                        $errors[] =
                            $filename . ': Upload failed.';

                        continue;
                    }

                    if (
                        $fileSize <= 0 ||
                        $fileSize > $maxFileSize
                    ) {

                        $errors[] =
                            $filename .
                            ': File must be 5 MB or smaller.';

                        continue;
                    }

                    if (
                        strtolower(
                            pathinfo(
                                $filename,
                                PATHINFO_EXTENSION
                            )
                        ) !== 'csv'
                    ) {

                        $errors[] =
                            $filename .
                            ': Server accepts CSV only.';

                        continue;
                    }

                    if (!is_uploaded_file($temporaryPath)) {

                        $errors[] =
                            $filename .
                            ': Invalid uploaded file.';

                        continue;
                    }

                    // Validate uploaded file content.

                    $handle = fopen($temporaryPath, 'rb');

                    if ($handle === false) {

                        $errors[] =
                            $filename .
                            ': Cannot read uploaded file.';

                        continue;
                    }

                    $sample = stream_get_contents(
                        $handle,
                        $maxFileSize + 1
                    );

                    rewind($handle);

                    $header = fgetcsv(
                        $handle,
                        0,
                        ',',
                        '"',
                        ''
                    );

                    fclose($handle);

                    if (
                        $sample === false ||
                        strlen($sample) > $maxFileSize ||
                        !mb_check_encoding($sample, 'UTF-8') ||
                        preg_match(
                            '/[\x00-\x08\x0B\x0C\x0E-\x1F]/',
                            $sample
                        ) ||
                        str_contains($sample, '<?') ||
                        $header === false ||
                        !in_array(
                            count($header),
                            [29, 30],
                            true
                        )
                    ) {

                        $errors[] =
                            $filename .
                            ': Invalid CSV content or headings.';

                        continue;
                    }

                    try {

                        // Preserve the original filename for attribution.

                        $originalNames =
                            $_POST['original_names'] ?? [];

                        if (!is_array($originalNames)) {

                            throw new RuntimeException(
                                'Invalid original filename metadata.'
                            );
                        }

                        $originalName =
                            $originalNames[$index] ?? $filename;

                        if (
                            !is_string($originalName) ||
                            strlen($originalName) > 255
                        ) {

                            throw new RuntimeException(
                                'Invalid original filename.'
                            );
                        }

                        $batchId = stageScholarshipCSV(
                            $temporaryPath,
                            $originalName
                        );

                        $uploadedBatches[] = [
                            'id' => $batchId,
                            'name' => $originalName,
                        ];

                    } catch (Throwable $error) {

                        error_log(
                            'Scholarship upload failed: ' .
                            $error->getMessage()
                        );

                        $errors[] =
                            $filename .
                            ': Could not process this file. ' .
                            'Check its 29-column template.';
                    }
                }
            }
        }
    }
}

$pageTitle =
    'Import Scholarships | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Page header -->

    <section class="hero-section">

        <div class="container">

            <div class="hero-eyebrow mb-3">
                Administration &bull; Data Management
            </div>

            <h1 class="mb-3">
                Import Scholarships
            </h1>

            <p class="mb-4">

                Upload scholarship datasets for cleaning,
                validation and duplicate detection before
                adding records to the master database.

            </p>

            <div class="d-flex flex-wrap gap-2">

                <a href="/admin/import_template.php"
                   class="btn btn-light">

                    <i class="bi bi-download me-2"
                       aria-hidden="true"></i>

                    Download CSV Template

                </a>

                <a href="/admin/import_history.php"
                   class="btn btn-outline-light">

                    <i class="bi bi-clock-history me-2"
                       aria-hidden="true"></i>

                    Import History

                </a>

                <a href="/admin/dashboard.php"
                   class="btn btn-outline-light">

                    <i class="bi bi-arrow-left me-2"
                       aria-hidden="true"></i>

                    Admin Dashboard

                </a>

            </div>

        </div>

    </section>

    <div class="container py-5">

        <!-- Import process overview -->

        <section class="mb-5"
                 aria-labelledby="process-heading">

            <h2 id="process-heading"
                class="section-heading mb-3">

                Scholarship Import Process

            </h2>

            <div class="row g-3">

                <?php

                $steps = [
                    [
                        'number' => 1,
                        'icon' => 'bi-file-earmark-spreadsheet',
                        'title' => 'Prepare',
                        'description' =>
                            'Use the official 29-column scholarship template.'
                    ],
                    [
                        'number' => 2,
                        'icon' => 'bi-cloud-arrow-up',
                        'title' => 'Upload',
                        'description' =>
                            'Select CSV or Excel scholarship files.'
                    ],
                    [
                        'number' => 3,
                        'icon' => 'bi-shield-check',
                        'title' => 'Validate',
                        'description' =>
                            'Review errors, warnings and detected duplicates.'
                    ],
                    [
                        'number' => 4,
                        'icon' => 'bi-database-check',
                        'title' => 'Commit',
                        'description' =>
                            'Approve eligible records for the master database.'
                    ],
                ];

                foreach ($steps as $step):

                ?>

                    <div class="col-12 col-sm-6 col-lg-3">

                        <div class="stat-card h-100">

                            <div class="d-flex align-items-center
                                        justify-content-between mb-3">

                                <div class="stat-icon">

                                    <i class="bi <?= e($step['icon']) ?> fs-4"
                                       aria-hidden="true"></i>

                                </div>

                                <span class="small text-muted fw-semibold">

                                    Step <?= (int) $step['number'] ?>

                                </span>

                            </div>

                            <h3 class="h5">

                                <?= e($step['title']) ?>

                            </h3>

                            <p class="small text-muted mb-0">

                                <?= e($step['description']) ?>

                            </p>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- Server-side upload errors -->

        <?php if ($errors !== []): ?>

            <div class="alert alert-danger mb-4"
                 role="alert">

                <h2 class="h5">

                    <i class="bi bi-exclamation-triangle me-2"
                       aria-hidden="true"></i>

                    Upload Issues

                </h2>

                <p>

                    Review the following messages before
                    attempting another upload.

                </p>

                <ul class="mb-0">

                    <?php foreach ($errors as $error): ?>

                        <li><?= e($error) ?></li>

                    <?php endforeach; ?>

                </ul>

            </div>

        <?php endif; ?>

        <!-- Successfully staged files -->

        <?php if ($uploadedBatches !== []): ?>

            <section class="card border-success mb-4"
                     aria-labelledby="uploaded-heading">

                <div class="card-body p-4">

                    <div role="status">

                        <h2 id="uploaded-heading"
                            class="h5 text-success">

                            <i class="bi bi-check-circle me-2"
                               aria-hidden="true"></i>

                            Files Staged Successfully

                        </h2>

                        <p class="text-muted">

                            <?= count($uploadedBatches) ?>

                            file(s) successfully staged.
                            Review each validation report before
                            committing records to the database.

                        </p>

                    </div>

                    <?php foreach ($uploadedBatches as $batch): ?>

                        <div class="border rounded p-3 mb-3">

                            <div class="d-flex flex-wrap
                                        align-items-center
                                        justify-content-between gap-3">

                                <div class="text-break">

                                    <div class="fw-semibold">

                                        <i class="bi bi-file-earmark-check me-2"
                                           aria-hidden="true"></i>

                                        <?= e($batch['name']) ?>

                                    </div>

                                    <div class="small text-muted mt-1">

                                        Import Batch
                                        #<?= (int) $batch['id'] ?>

                                    </div>

                                </div>

                                <a href="/admin/import_validation.php?batch_id=<?= (int) $batch['id'] ?>"
                                   class="btn btn-success">

                                    Review Validation Report

                                    <i class="bi bi-arrow-right ms-2"
                                       aria-hidden="true"></i>

                                </a>

                            </div>

                        </div>

                    <?php endforeach; ?>

                    <p class="small text-muted mb-0">

                        Staged records are not yet committed
                        to the master scholarship database.

                    </p>

                </div>

            </section>

        <?php endif; ?>

        <div class="row g-4">

            <!-- Main upload form -->

            <div class="col-12 col-lg-8">

                <section class="card mb-4"
                         aria-labelledby="upload-heading">

                    <div class="card-header bg-white p-4">

                        <h2 id="upload-heading"
                            class="h4 mb-2">

                            <i class="bi bi-cloud-arrow-up me-2"
                               aria-hidden="true"></i>

                            Upload Scholarship Files

                        </h2>

                        <p class="text-muted small mb-0">

                            Select one or more scholarship datasets
                            using the approved import template.

                        </p>

                    </div>

                    <div class="card-body p-4">

                        <form id="scholarshipImportForm"
                              method="post"
                              enctype="multipart/form-data">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e(csrf_token()) ?>">

                            <div class="border rounded bg-light
                                        p-4 mb-4">

                                <div class="text-center mb-4">

                                    <i class="bi bi-cloud-arrow-up
                                              display-4 text-primary"
                                       aria-hidden="true"></i>

                                    <h3 class="h5 mt-3">

                                        Select Your Files

                                    </h3>

                                    <p class="small text-muted mb-0">

                                        Supported formats:
                                        CSV and Excel (.xlsx)

                                    </p>

                                </div>

                                <label for="scholarshipFiles"
                                       class="form-label fw-semibold">

                                    Scholarship Files

                                    <span class="text-danger"
                                          aria-hidden="true">*</span>

                                </label>

                                <input type="file"
                                       class="form-control"
                                       id="scholarshipFiles"
                                       accept=".csv,.xlsx"
                                       multiple
                                       required
                                       aria-describedby="fileHelp">

                                <div id="fileHelp"
                                     class="form-text mt-2">

                                    Maximum 5 files, 5 MB per file
                                    and 20 MB combined. Excel files
                                    are converted to CSV before upload.

                                </div>

                            </div>

                            <!-- Selected file preview -->

                            <section id="selectedFilesSection"
                                     class="mb-4"
                                     hidden
                                     aria-labelledby="selected-heading">

                                <h3 id="selected-heading"
                                    class="h6 mb-3">

                                    Selected Files

                                </h3>

                                <div id="selectedFilesList"
                                     class="list-group mb-3">

                                </div>

                                <p id="selectedFilesSummary"
                                   class="small text-muted mb-0"
                                   aria-live="polite">

                                </p>

                            </section>

                            <!-- Client-side error feedback -->

                            <div id="clientUploadError"
                                 class="alert alert-danger"
                                 role="alert"
                                 hidden>

                            </div>

                            <!-- Upload progress feedback -->

                            <div id="uploadProgress"
                                 class="alert alert-info"
                                 role="status"
                                 aria-live="polite"
                                 hidden>

                                <div class="d-flex
                                            align-items-center gap-3">

                                    <div class="spinner-border
                                                spinner-border-sm"
                                         aria-hidden="true">

                                    </div>

                                    <div>

                                        <strong id="uploadProgressText">

                                            Preparing files...

                                        </strong>

                                        <p class="small mb-0 mt-1">

                                            Please keep this page open
                                            until processing is complete.

                                        </p>

                                    </div>

                                </div>

                            </div>

                            <div class="d-flex flex-wrap gap-2">

                                <button type="submit"
                                        id="uploadButton"
                                        class="btn btn-primary">

                                    <i class="bi bi-cloud-arrow-up me-2"
                                       aria-hidden="true"></i>

                                    Upload and Validate

                                </button>

                                <button type="button"
                                        id="clearFilesButton"
                                        class="btn btn-outline-secondary">

                                    Clear Selection

                                </button>

                            </div>

                            <noscript>

                                <div class="alert alert-warning mt-3">

                                    JavaScript is required to prepare
                                    and upload scholarship files.

                                </div>

                            </noscript>

                        </form>

                    </div>

                </section>

                <!-- Validation explanation -->

                <section class="card"
                         aria-labelledby="validation-heading">

                    <div class="card-body p-4">

                        <h2 id="validation-heading"
                            class="h5 mb-3">

                            Understanding Validation Results

                        </h2>

                        <div class="row g-3">

                            <div class="col-12 col-md-6">

                                <div class="border rounded p-3 h-100">

                                    <span class="badge bg-success mb-2">

                                        Ready

                                    </span>

                                    <p class="small mb-0">

                                        Records that pass validation
                                        and are eligible for import.

                                    </p>

                                </div>

                            </div>

                            <div class="col-12 col-md-6">

                                <div class="border rounded p-3 h-100">

                                    <span class="badge bg-warning text-dark mb-2">

                                        Warning

                                    </span>

                                    <p class="small mb-0">

                                        Records that may be imported
                                        but contain information
                                        requiring review.

                                    </p>

                                </div>

                            </div>

                            <div class="col-12 col-md-6">

                                <div class="border rounded p-3 h-100">

                                    <span class="badge bg-secondary mb-2">

                                        Duplicate

                                    </span>

                                    <p class="small mb-0">

                                        Records identified as duplicates
                                        and excluded from the normal
                                        import process.

                                    </p>

                                </div>

                            </div>

                            <div class="col-12 col-md-6">

                                <div class="border rounded p-3 h-100">

                                    <span class="badge bg-danger mb-2">

                                        Error

                                    </span>

                                    <p class="small mb-0">

                                        Records containing blocking
                                        validation problems that
                                        require correction.

                                    </p>

                                </div>

                            </div>

                        </div>

                        <p class="small text-muted mt-3 mb-0">

                            Warnings do not automatically indicate
                            invalid scholarships. Review the
                            validation report before committing.

                        </p>

                    </div>

                </section>

            </div>

            <!-- Import sidebar -->

            <aside class="col-12 col-lg-4">

                <section class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-file-earmark-spreadsheet fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5">

                            Official Import Template

                        </h2>

                        <p class="small text-muted">

                            Use the approved scholarship data
                            structure to ensure that records
                            can be processed correctly.

                        </p>

                        <div class="border rounded p-3 mb-3">

                            <div class="fs-3 fw-bold">

                                29

                            </div>

                            <div class="small text-muted">

                                Required template columns

                            </div>

                        </div>

                        <p class="small text-muted">

                            An optional Contributing student column
                            is also supported for attribution.

                        </p>

                        <div class="d-grid">

                            <a href="/admin/import_template.php"
                               class="btn btn-outline-primary">

                                <i class="bi bi-download me-2"
                                   aria-hidden="true"></i>

                                Download CSV Template

                            </a>

                        </div>

                    </div>

                </section>

                <section class="card mb-4">

                    <div class="card-body p-4">

                        <h2 class="h5 mb-3">

                            <i class="bi bi-clipboard-check me-2"
                               aria-hidden="true"></i>

                            Upload Requirements

                        </h2>

                        <dl class="small mb-0">

                            <dt>Supported file formats</dt>

                            <dd class="mb-3">

                                CSV and XLSX

                            </dd>

                            <dt>Maximum files per upload</dt>

                            <dd class="mb-3">

                                5 files

                            </dd>

                            <dt>Maximum individual file size</dt>

                            <dd class="mb-3">

                                5 MB

                            </dd>

                            <dt>Maximum combined size</dt>

                            <dd class="mb-3">

                                20 MB

                            </dd>

                            <dt>Required encoding for CSV</dt>

                            <dd class="mb-0">

                                UTF-8

                            </dd>

                        </dl>

                    </div>

                </section>

                <section class="card mb-4">

                    <div class="card-body p-4">

                        <h2 class="h5 mb-3">

                            <i class="bi bi-lightbulb me-2"
                               aria-hidden="true"></i>

                            Data Quality Guidelines

                        </h2>

                        <ul class="small ps-3 mb-0">

                            <li class="mb-2">

                                Preserve the official column headings.

                            </li>

                            <li class="mb-2">

                                Use official scholarship provider URLs.

                            </li>

                            <li class="mb-2">

                                Preserve student attribution
                                when available.

                            </li>

                            <li class="mb-2">

                                Do not invent missing award amounts
                                or application deadlines.

                            </li>

                            <li>

                                Review duplicate records and warnings
                                before committing a batch.

                            </li>

                        </ul>

                    </div>

                </section>

                <section class="card">

                    <div class="card-body p-4">

                        <h2 class="h5 mb-3">

                            Administrative Resources

                        </h2>

                        <div class="d-grid gap-2">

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

                            <a href="/admin/coverage_report.php"
                               class="btn btn-outline-secondary">

                                Coverage Report

                            </a>

                        </div>

                    </div>

                </section>

            </aside>

        </div>

    </div>

</main>

<!-- Excel conversion library -->

<script src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"></script>

<script>
(function () {

    'use strict';

    const form =
        document.getElementById('scholarshipImportForm');

    const input =
        document.getElementById('scholarshipFiles');

    const uploadButton =
        document.getElementById('uploadButton');

    const clearButton =
        document.getElementById('clearFilesButton');

    const selectedSection =
        document.getElementById('selectedFilesSection');

    const selectedList =
        document.getElementById('selectedFilesList');

    const selectedSummary =
        document.getElementById('selectedFilesSummary');

    const errorBox =
        document.getElementById('clientUploadError');

    const progressBox =
        document.getElementById('uploadProgress');

    const progressText =
        document.getElementById('uploadProgressText');

    const maxFiles = 5;
    const maxFileSize = 5 * 1024 * 1024;
    const maxTotalSize = 20 * 1024 * 1024;

    let uploading = false;

    function formatFileSize(bytes) {

        if (bytes < 1024) {

            return bytes + ' B';
        }

        if (bytes < 1024 * 1024) {

            return (bytes / 1024).toFixed(1) + ' KB';
        }

        return (
            bytes / (1024 * 1024)
        ).toFixed(2) + ' MB';
    }

    function showError(message) {

        errorBox.textContent = message;
        errorBox.hidden = false;
    }

    function clearError() {

        errorBox.textContent = '';
        errorBox.hidden = true;
    }

    function setUploading(active) {

        uploading = active;

        uploadButton.disabled = active;
        clearButton.disabled = active;
        input.disabled = active;

        progressBox.hidden = !active;

        form.setAttribute(
            'aria-busy',
            active ? 'true' : 'false'
        );
    }

    function updateFilePreview() {

        clearError();

        selectedList.replaceChildren();

        const files = Array.from(input.files);

        if (files.length === 0) {

            selectedSection.hidden = true;
            selectedSummary.textContent = '';

            return;
        }

        selectedSection.hidden = false;

        let totalSize = 0;

        files.forEach(function (file) {

            totalSize += file.size;

            const item = document.createElement('div');

            item.className =
                'list-group-item d-flex flex-wrap ' +
                'justify-content-between align-items-center gap-2';

            const details = document.createElement('div');

            details.className = 'text-break';

            const name = document.createElement('div');

            name.className = 'fw-semibold';

            // Use textContent for untrusted filenames.

            name.textContent = file.name;

            const type = document.createElement('small');

            type.className = 'text-muted';

            type.textContent =
                file.name.toLowerCase().endsWith('.xlsx')
                    ? 'Excel spreadsheet'
                    : 'CSV file';

            const size = document.createElement('span');

            size.className = 'badge bg-light text-dark border';

            size.textContent = formatFileSize(file.size);

            details.appendChild(name);
            details.appendChild(type);

            item.appendChild(details);
            item.appendChild(size);

            selectedList.appendChild(item);

        });

        selectedSummary.textContent =
            files.length + ' file(s) selected — ' +
            formatFileSize(totalSize) + ' combined.';

        if (files.length > maxFiles) {

            showError(
                'Select no more than 5 files per upload.'
            );

            return;
        }

        if (totalSize > maxTotalSize) {

            showError(
                'Combined upload size exceeds 20 MB.'
            );

            return;
        }

        for (const file of files) {

            if (
                file.size <= 0 ||
                file.size > maxFileSize
            ) {

                showError(
                    file.name +
                    ': File must be 5 MB or smaller.'
                );

                return;
            }

            if (!/\.(csv|xlsx)$/i.test(file.name)) {

                showError(
                    'Unsupported file type: ' + file.name
                );

                return;
            }
        }
    }

    input.addEventListener(
        'change',
        updateFilePreview
    );

    clearButton.addEventListener('click', function () {

        if (uploading) {
            return;
        }

        input.value = '';

        updateFilePreview();

        input.focus();

    });

    form.addEventListener(
        'submit',
        async function (event) {

            event.preventDefault();

            if (uploading) {
                return;
            }

            clearError();

            const files = Array.from(input.files);

            if (
                files.length < 1 ||
                files.length > maxFiles
            ) {

                showError(
                    'Select between 1 and 5 files.'
                );

                return;
            }

            let originalTotalSize = 0;

            for (const file of files) {

                originalTotalSize += file.size;

                if (
                    file.size <= 0 ||
                    file.size > maxFileSize
                ) {

                    showError(
                        file.name +
                        ': File must be 5 MB or smaller.'
                    );

                    return;
                }

                if (!/\.(csv|xlsx)$/i.test(file.name)) {

                    showError(
                        'Unsupported file type: ' +
                        file.name
                    );

                    return;
                }
            }

            if (originalTotalSize > maxTotalSize) {

                showError(
                    'Combined upload size exceeds 20 MB.'
                );

                return;
            }

            const formData = new FormData();

            formData.append(
                'csrf_token',
                form.querySelector(
                    '[name="csrf_token"]'
                ).value
            );

            let totalSize = 0;

            setUploading(true);

            progressText.textContent =
                'Preparing scholarship files...';

            try {

                for (const file of files) {

                    let csvFile;

                    if (
                        file.name.toLowerCase()
                            .endsWith('.xlsx')
                    ) {

                        if (typeof XLSX === 'undefined') {

                            throw new Error(
                                'Excel conversion library is unavailable.'
                            );
                        }

                        progressText.textContent =
                            'Converting ' + file.name + '...';

                        const buffer =
                            await file.arrayBuffer();

                        const workbook = XLSX.read(
                            buffer,
                            { type: 'array' }
                        );

                        // Preserve existing worksheet selection.

                        const worksheetName =
                            workbook.SheetNames.includes('Sheet2')
                                ? 'Sheet2'
                                : workbook.SheetNames[0];

                        const worksheet =
                            workbook.Sheets[worksheetName];

                        if (!worksheet) {

                            throw new Error(
                                file.name +
                                ': No readable worksheet found.'
                            );
                        }

                        const csv =
                            XLSX.utils.sheet_to_csv(
                                worksheet,
                                {
                                    blankrows: false
                                }
                            );

                        csvFile = new File(
                            [csv],
                            file.name.replace(
                                /\.xlsx$/i,
                                '.csv'
                            ),
                            {
                                type: 'text/csv'
                            }
                        );

                    } else {

                        csvFile = file;
                    }

                    // Validate the converted file size.

                    if (
                        csvFile.size <= 0 ||
                        csvFile.size > maxFileSize
                    ) {

                        throw new Error(
                            file.name +
                            ': Converted CSV must be 5 MB or smaller.'
                        );
                    }

                    totalSize += csvFile.size;

                    if (totalSize > maxTotalSize) {

                        throw new Error(
                            'Combined upload size exceeds 20 MB.'
                        );
                    }

                    formData.append(
                        'scholarship_files[]',
                        csvFile
                    );

                    formData.append(
                        'original_names[]',
                        file.name
                    );
                }

                progressText.textContent =
                    'Uploading and validating scholarship records...';

                const response = await fetch(
                    window.location.pathname,
                    {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin'
                    }
                );

                if (!response.ok) {

                    throw new Error(
                        'The server returned HTTP ' +
                        response.status +
                        '. Check Import History before retrying.'
                    );
                }

                const html = await response.text();

                // Preserve the existing server-rendered
                // upload results workflow.

                document.open();
                document.write(html);
                document.close();

            } catch (error) {

                showError(
                    'Upload failed: ' +
                    error.message +
                    ' If processing may have started, ' +
                    'check Import History before retrying.'
                );

                setUploading(false);
            }
        }
    );

})();
</script>

<?php
require_once $projectRoot . '/includes/footer.php';
?>

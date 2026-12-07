<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Master Scholarship List
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/config.php';

require_role('Administrator');

ensure_session();

$pdo = getDBConnection();

// Retrieve the master scholarship dataset.

$stmt = $pdo->prepare(
    'SELECT
        s.scholarship_id,
        s.scholarship_name,
        s.official_url,
        s.national_or_state_local,
        s.contributing_student,
        s.import_batch_id,
        s.application_deadline,
        s.verification_date,
        s.status,
        p.provider_name,
        st.state_name,
        nt.theme_name
     FROM scholarships s
     JOIN providers p
       ON p.provider_id = s.provider_id
     LEFT JOIN states st
       ON st.state_id = s.state_id
     LEFT JOIN national_themes nt
       ON nt.theme_id = s.theme_id
     ORDER BY s.scholarship_id DESC'
);

$stmt->execute();

$scholarships = $stmt->fetchAll();

// Calculate dataset statistics.

$totalRecords = count($scholarships);
$activeRecords = 0;
$archivedRecords = 0;
$unverifiedRecords = 0;

foreach ($scholarships as $scholarship) {

    if ($scholarship['status'] === 'active') {

        $activeRecords++;

        if (empty($scholarship['verification_date'])) {
            $unverifiedRecords++;
        }

    } elseif ($scholarship['status'] === 'archived') {

        $archivedRecords++;
    }
}

// Build filter options directly from database results.

function masterFilterOptions(
    array $records,
    string $field
): array {

    $values = [];

    foreach ($records as $record) {

        $value = trim((string) ($record[$field] ?? ''));

        if ($value !== '') {
            $values[] = $value;
        }
    }

    $values = array_values(array_unique($values));

    natcasesort($values);

    return array_values($values);
}

$stateOptions = masterFilterOptions(
    $scholarships,
    'state_name'
);

$studentOptions = masterFilterOptions(
    $scholarships,
    'contributing_student'
);

$batchOptions = masterFilterOptions(
    $scholarships,
    'import_batch_id'
);

$themeOptions = masterFilterOptions(
    $scholarships,
    'theme_name'
);

$summaryCards = [
    [
        'label' => 'Total Records',
        'value' => $totalRecords,
        'icon' => 'bi-database'
    ],
    [
        'label' => 'Active Scholarships',
        'value' => $activeRecords,
        'icon' => 'bi-check-circle'
    ],
    [
        'label' => 'Archived Scholarships',
        'value' => $archivedRecords,
        'icon' => 'bi-archive'
    ],
    [
        'label' => 'Missing Verification Dates',
        'value' => $unverifiedRecords,
        'icon' => 'bi-exclamation-circle'
    ]
];

$csrfToken = csrf_token();

$pageTitle = 'Master Scholarship List | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Page header -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">
                        Administration &bull; Scholarship Management
                    </div>

                    <h1 class="mb-3">
                        Master Scholarship List
                    </h1>

                    <p class="mb-4">
                        Search, review, verify and manage scholarship
                        records across the complete imported dataset.
                    </p>

                    <div class="d-flex flex-wrap gap-2">

                        <a href="/admin/scholarship_form.php"
                           class="btn btn-light">

                            <i class="bi bi-plus-circle me-2"
                               aria-hidden="true"></i>

                            Create Scholarship

                        </a>

                        <a href="/admin/scholarship_export.php"
                           class="btn btn-outline-light">

                            <i class="bi bi-download me-2"
                               aria-hidden="true"></i>

                            Download CSV

                        </a>

                        <a href="/admin/dashboard.php"
                           class="btn btn-outline-light">

                            Admin Dashboard

                        </a>

                    </div>

                </div>

                <div class="col-lg-3 text-center d-none d-lg-block">

                    <i class="bi bi-collection"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>

    <div class="container-fluid px-3 px-lg-5 py-5">

        <!-- Dataset statistics -->

        <section class="mb-4"
                 aria-labelledby="summary-heading">

            <h2 id="summary-heading" class="h3 mb-3">
                Dataset Overview
            </h2>

            <div class="row g-3">

                <?php foreach ($summaryCards as $stat): ?>

                    <div class="col-12 col-sm-6 col-xl-3">

                        <div class="stat-card h-100">

                            <div class="stat-icon mb-3">

                                <i class="bi <?= e($stat['icon']) ?> fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="stat-label mb-2">
                                <?= e($stat['label']) ?>
                            </h3>

                            <p class="stat-number mb-0">
                                <?= number_format($stat['value']) ?>
                            </p>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </section>

        <!-- Search and filters -->

        <section class="card mb-4"
                 aria-labelledby="filter-heading">

            <div class="card-header bg-white p-3">

                <h2 id="filter-heading" class="h5 mb-1">

                    <i class="bi bi-funnel me-2"
                       aria-hidden="true"></i>

                    Search and Filter Scholarships

                </h2>

                <p class="small text-muted mb-0">
                    Combine filters to locate specific records.
                </p>

            </div>

            <div class="card-body p-4">

                <div class="row g-3">

                    <div class="col-12 col-lg-8">

                        <label for="keywordSearch"
                               class="form-label fw-semibold">
                            Search Scholarships
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">

                                <i class="bi bi-search"
                                   aria-hidden="true"></i>

                            </span>

                            <input type="search"
                                   id="keywordSearch"
                                   class="form-control"
                                   placeholder="Search scholarship, provider, student or ID">

                        </div>

                    </div>

                    <div class="col-12 col-lg-4">

                        <label for="statusFilter"
                               class="form-label fw-semibold">
                            Record Status
                        </label>

                        <select id="statusFilter"
                                class="form-select">

                            <option value="">All statuses</option>
                            <option value="active">Active</option>
                            <option value="archived">Archived</option>

                        </select>

                    </div>

                    <div class="col-12 col-sm-6 col-xl-3">

                        <label for="stateFilter" class="form-label">
                            State
                        </label>

                        <select id="stateFilter" class="form-select">

                            <option value="">All states</option>

                            <?php foreach ($stateOptions as $option): ?>

                                <option value="<?= e($option) ?>">
                                    <?= e($option) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-12 col-sm-6 col-xl-3">

                        <label for="studentFilter" class="form-label">
                            Contributing Student
                        </label>

                        <select id="studentFilter" class="form-select">

                            <option value="">All students</option>

                            <?php foreach ($studentOptions as $option): ?>

                                <option value="<?= e($option) ?>">
                                    <?= e($option) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-12 col-sm-6 col-xl-3">

                        <label for="batchFilter" class="form-label">
                            Import Batch
                        </label>

                        <select id="batchFilter" class="form-select">

                            <option value="">All batches</option>

                            <?php foreach ($batchOptions as $option): ?>

                                <option value="<?= e($option) ?>">
                                    <?= e($option) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-12 col-sm-6 col-xl-3">

                        <label for="themeFilter" class="form-label">
                            National Theme
                        </label>

                        <select id="themeFilter" class="form-select">

                            <option value="">All themes</option>

                            <?php foreach ($themeOptions as $option): ?>

                                <option value="<?= e($option) ?>">
                                    <?= e($option) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-12 col-md-4">

                        <label for="typeFilter" class="form-label">
                            Scholarship Type
                        </label>

                        <select id="typeFilter" class="form-select">

                            <option value="">All types</option>
                            <option value="National">National</option>
                            <option value="State/Local">State/Local</option>

                        </select>

                    </div>

                    <div class="col-12 col-md-4">

                        <label for="sortFilter" class="form-label">
                            Sort By
                        </label>

                        <select id="sortFilter" class="form-select">

                            <option value="id-desc">
                                Newest Records
                            </option>

                            <option value="id-asc">
                                Oldest Records
                            </option>

                            <option value="name-asc">
                                Scholarship Name A–Z
                            </option>

                            <option value="name-desc">
                                Scholarship Name Z–A
                            </option>

                            <option value="provider-asc">
                                Provider A–Z
                            </option>

                            <option value="deadline-asc">
                                Earliest Deadline
                            </option>

                        </select>

                    </div>

                    <div class="col-12 col-md-4 d-flex align-items-end">

                        <button type="button"
                                id="resetFilters"
                                class="btn btn-outline-secondary w-100">

                            <i class="bi bi-arrow-counterclockwise me-2"
                               aria-hidden="true"></i>

                            Reset Filters

                        </button>

                    </div>

                </div>

            </div>

        </section>

        <!-- Bulk actions -->

        <section class="card mb-4"
                 aria-labelledby="bulk-heading">

            <div class="card-body p-3 p-lg-4">

                <h2 id="bulk-heading" class="h5 mb-3">
                    Bulk Record Management
                </h2>

                <form id="bulkActionForm"
                      action="/admin/scholarship_bulk.php"
                      method="post">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($csrfToken) ?>">

                    <div class="row g-3 align-items-end">

                        <div class="col-12 col-lg-4">

                            <label for="bulkAction" class="form-label">
                                Bulk Action
                            </label>

                            <select id="bulkAction"
                                    name="bulk_action"
                                    class="form-select"
                                    required>

                                <option value="">Choose action</option>

                                <option value="verify">
                                    Mark as Verified
                                </option>

                                <option value="archive">
                                    Archive
                                </option>

                            </select>

                        </div>

                        <div class="col-12 col-sm-auto">

                            <button type="submit"
                                    id="applyBulkAction"
                                    class="btn btn-primary">

                                Apply Action

                            </button>

                        </div>

                        <div class="col-12 col-sm-auto">

                            <button type="button"
                                    id="clearSelection"
                                    class="btn btn-outline-secondary">

                                Clear Selection

                            </button>

                        </div>

                        <div class="col-12 col-lg">

                            <p id="selectedCount"
                               class="fw-semibold mb-2"
                               role="status"
                               aria-live="polite">

                                0 scholarships selected

                            </p>

                        </div>

                    </div>

                    <p class="small text-muted mt-3 mb-0">

                        Only active scholarships can be selected.
                        Selections remain active when changing pages.
                        Changing search filters clears the selection.

                    </p>

                </form>

            </div>

        </section>

        <!-- Master scholarship table -->

        <section class="card"
                 aria-labelledby="table-heading">

            <div class="card-header bg-white p-3 p-lg-4">

                <div class="d-flex flex-wrap
                            justify-content-between
                            align-items-center gap-3">

                    <div>

                        <h2 id="table-heading" class="h4 mb-1">
                            Scholarship Records
                        </h2>

                        <p id="resultCount"
                           class="text-muted small mb-0"
                           role="status"
                           aria-live="polite">

                            <?= number_format($totalRecords) ?>
                            scholarship records

                        </p>

                    </div>

                    <div class="d-flex align-items-center gap-2">

                        <label for="pageSize"
                               class="form-label mb-0">
                            Rows per page
                        </label>

                        <select id="pageSize"
                                class="form-select w-auto">

                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>

                        </select>

                    </div>

                </div>

            </div>

            <div class="card-body p-3">

                <noscript>

                    <div class="alert alert-warning">

                        JavaScript is disabled. All scholarship
                        records remain available, but interactive
                        filters, pagination and bulk actions
                        require JavaScript.

                    </div>

                </noscript>

                <p class="small text-muted">

                    Scroll horizontally to view all scholarship
                    fields and available management actions.

                </p>

                <div class="table-responsive"
                     tabindex="0"
                     role="region"
                     aria-label="Master scholarship records table">

                    <table id="scholarshipsTable"
                           class="table table-striped table-hover
                                  align-middle mb-0">

                        <caption class="visually-hidden">
                            Master scholarship records and
                            administrative management actions.
                        </caption>

                        <thead class="table-light">

                            <tr>

                                <th scope="col">

                                    <input type="checkbox"
                                           id="selectAll"
                                           class="form-check-input"
                                           aria-label="Select all active scholarships on this page">

                                </th>

                                <th scope="col">ID</th>
                                <th scope="col">Scholarship</th>
                                <th scope="col">Provider</th>
                                <th scope="col">State</th>
                                <th scope="col">Type</th>
                                <th scope="col">Theme</th>
                                <th scope="col">Student</th>
                                <th scope="col">Batch</th>
                                <th scope="col">Deadline</th>
                                <th scope="col">Verified</th>
                                <th scope="col">Status</th>
                                <th scope="col">Actions</th>

                            </tr>

                        </thead>

                        <tbody id="scholarshipTableBody">

                            <?php foreach ($scholarships as $scholarship): ?>

                                <?php

                                $id = (int)
                                    $scholarship['scholarship_id'];

                                $name = (string) (
                                    $scholarship['scholarship_name']
                                    ?? ''
                                );

                                $provider = (string) (
                                    $scholarship['provider_name']
                                    ?? ''
                                );

                                $state = trim((string) (
                                    $scholarship['state_name']
                                    ?? ''
                                ));

                                $theme = trim((string) (
                                    $scholarship['theme_name']
                                    ?? ''
                                ));

                                $student = trim((string) (
                                    $scholarship['contributing_student']
                                    ?? ''
                                ));

                                $batch = (string) (
                                    $scholarship['import_batch_id']
                                    ?? ''
                                );

                                $type = (string) (
                                    $scholarship['national_or_state_local']
                                    ?? ''
                                );

                                $deadline = (string) (
                                    $scholarship['application_deadline']
                                    ?? ''
                                );

                                $verified = (string) (
                                    $scholarship['verification_date']
                                    ?? ''
                                );

                                $status = (string)
                                    $scholarship['status'];

                                $officialUrl = (string) (
                                    $scholarship['official_url']
                                    ?? ''
                                );

                                $searchText = implode(' ', [
                                    $id,
                                    $name,
                                    $provider,
                                    $state,
                                    $theme,
                                    $student,
                                    $batch,
                                    $type,
                                    $deadline,
                                    $verified,
                                    $status
                                ]);

                                ?>

                                <tr class="scholarship-row"
                                    data-id="<?= $id ?>"
                                    data-name="<?= e($name) ?>"
                                    data-provider="<?= e($provider) ?>"
                                    data-state="<?= e($state) ?>"
                                    data-theme="<?= e($theme) ?>"
                                    data-student="<?= e($student) ?>"
                                    data-batch="<?= e($batch) ?>"
                                    data-type="<?= e($type) ?>"
                                    data-deadline="<?= e($deadline) ?>"
                                    data-status="<?= e($status) ?>"
                                    data-search="<?= e($searchText) ?>">

                                    <td>

                                        <?php if ($status === 'active'): ?>

                                            <input type="checkbox"
                                                   class="form-check-input scholarship-select"
                                                   value="<?= $id ?>"
                                                   aria-label="Select scholarship <?= $id ?>">

                                        <?php endif; ?>

                                    </td>

                                    <td class="text-nowrap">
                                        #<?= $id ?>
                                    </td>

                                    <th scope="row"
                                        class="text-break"
                                        style="min-width: 220px;">

                                        <a href="/admin/scholarship_view.php?id=<?= $id ?>"
                                           class="fw-semibold text-decoration-none">

                                            <?= e($name !== ''
                                                ? $name
                                                : 'Unnamed Scholarship') ?>

                                        </a>

                                        <?php if (isSafeExternalUrl($officialUrl)): ?>

                                            <div class="mt-1">

                                                <a href="<?= e($officialUrl) ?>"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="small">

                                                    Official Website

                                                    <i class="bi bi-box-arrow-up-right"
                                                       aria-hidden="true"></i>

                                                </a>

                                            </div>

                                        <?php endif; ?>

                                    </th>

                                    <td style="min-width: 160px;">

                                        <?= e($provider !== ''
                                            ? $provider
                                            : 'Not specified') ?>

                                    </td>

                                    <td class="text-nowrap">

                                        <?= e($state !== ''
                                            ? $state
                                            : '—') ?>

                                    </td>

                                    <td class="text-nowrap">

                                        <?= e($type) ?>

                                    </td>

                                    <td style="min-width: 130px;">

                                        <?= e($theme !== ''
                                            ? $theme
                                            : '—') ?>

                                    </td>

                                    <td style="min-width: 130px;">

                                        <?= e($student !== ''
                                            ? $student
                                            : '—') ?>

                                    </td>

                                    <td>

                                        <?= e($batch !== ''
                                            ? $batch
                                            : '—') ?>

                                    </td>

                                    <td class="text-nowrap">

                                        <?= e($deadline !== ''
                                            ? $deadline
                                            : '—') ?>

                                    </td>

                                    <td class="text-nowrap">

                                        <?php if ($verified !== ''): ?>

                                            <?= e($verified) ?>

                                        <?php else: ?>

                                            <span class="badge bg-warning text-dark">
                                                Not Verified
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($status === 'active'): ?>

                                            <span class="badge bg-success">
                                                Active
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                <?= e(ucfirst($status)) ?>
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td style="min-width: 170px;">

                                        <div class="d-flex flex-wrap gap-1">

                                            <a href="/admin/scholarship_view.php?id=<?= $id ?>"
                                               class="btn btn-sm btn-outline-primary">

                                                View

                                            </a>

                                            <a href="/admin/scholarship_form.php?id=<?= $id ?>"
                                               class="btn btn-sm btn-outline-secondary">

                                                Edit

                                            </a>

                                            <?php if ($status === 'active'): ?>

                                                <form action="/admin/scholarship_verify.php"
                                                      method="post"
                                                      onsubmit="return confirm('Mark this scholarship as verified?');">

                                                    <input type="hidden"
                                                           name="csrf_token"
                                                           value="<?= e($csrfToken) ?>">

                                                    <input type="hidden"
                                                           name="scholarship_id"
                                                           value="<?= $id ?>">

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-success">

                                                        Verify

                                                    </button>

                                                </form>

                                                <form action="/admin/scholarship_archive.php"
                                                      method="post"
                                                      onsubmit="return confirm('Archive this scholarship?');">

                                                    <input type="hidden"
                                                           name="csrf_token"
                                                           value="<?= e($csrfToken) ?>">

                                                    <input type="hidden"
                                                           name="scholarship_id"
                                                           value="<?= $id ?>">

                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger">

                                                        Archive

                                                    </button>

                                                </form>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <!-- Empty results -->

                <div id="emptyResults"
                     class="text-center py-5"
                     <?= $totalRecords > 0 ? 'hidden' : '' ?>>

                    <i class="bi bi-search text-muted fs-1"
                       aria-hidden="true"></i>

                    <h3 class="h5 mt-3">
                        No Scholarships Found
                    </h3>

                    <p class="text-muted">

                        No records match the current search
                        and filter selections.

                    </p>

                    <button type="button"
                            id="emptyReset"
                            class="btn btn-outline-primary">

                        Clear Filters

                    </button>

                </div>

            </div>

            <!-- Pagination -->

            <div class="card-footer bg-white p-3">

                <div class="d-flex flex-wrap
                            justify-content-between
                            align-items-center gap-3">

                    <span id="pageInformation"
                          class="small text-muted"
                          aria-live="polite">

                        <?= $totalRecords ?> total records

                    </span>

                    <nav aria-label="Scholarship list pagination">

                        <div class="d-flex flex-wrap
                                    align-items-center gap-2">

                            <button type="button"
                                    id="firstPage"
                                    class="btn btn-sm btn-outline-secondary">

                                First

                            </button>

                            <button type="button"
                                    id="previousPage"
                                    class="btn btn-sm btn-outline-primary">

                                Previous

                            </button>

                            <span id="pageIndicator"
                                  class="small fw-semibold px-2">

                                Page 1

                            </span>

                            <button type="button"
                                    id="nextPage"
                                    class="btn btn-sm btn-outline-primary">

                                Next

                            </button>

                            <button type="button"
                                    id="lastPage"
                                    class="btn btn-sm btn-outline-secondary">

                                Last

                            </button>

                        </div>

                    </nav>

                </div>

            </div>

        </section>

        <!-- Administrative resources -->

        <div class="d-flex flex-wrap gap-2 mt-4">

            <a href="/admin/data_quality.php"
               class="btn btn-outline-primary">

                <i class="bi bi-shield-check me-2"
                   aria-hidden="true"></i>

                Data Quality Dashboard

            </a>

            <a href="/admin/coverage_report.php"
               class="btn btn-outline-primary">

                <i class="bi bi-bar-chart me-2"
                   aria-hidden="true"></i>

                Coverage Report

            </a>

        </div>

    </div>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    'use strict';

    const tbody = document.getElementById('scholarshipTableBody');

    const allRows = Array.from(
        tbody.querySelectorAll('.scholarship-row')
    );

    const selectedIds = new Set();

    let filteredRows = [];
    let visibleRows = [];
    let currentPage = 1;

    const keywordSearch = document.getElementById('keywordSearch');
    const sortFilter = document.getElementById('sortFilter');
    const pageSize = document.getElementById('pageSize');
    const selectAll = document.getElementById('selectAll');

    const resultCount = document.getElementById('resultCount');
    const selectedCount = document.getElementById('selectedCount');
    const pageInformation = document.getElementById('pageInformation');
    const pageIndicator = document.getElementById('pageIndicator');

    const firstPage = document.getElementById('firstPage');
    const previousPage = document.getElementById('previousPage');
    const nextPage = document.getElementById('nextPage');
    const lastPage = document.getElementById('lastPage');

    const emptyResults = document.getElementById('emptyResults');

    const filterFields = {
        stateFilter: 'state',
        studentFilter: 'student',
        batchFilter: 'batch',
        themeFilter: 'theme',
        statusFilter: 'status',
        typeFilter: 'type'
    };

    function totalPages() {

        return Math.max(
            1,
            Math.ceil(filteredRows.length / Number(pageSize.value))
        );

    }

    function sortRows(rows) {

        const mode = sortFilter.value;

        rows.sort(function (a, b) {

            switch (mode) {

                case 'id-asc':

                    return Number(a.dataset.id)
                        - Number(b.dataset.id);

                case 'name-asc':

                    return a.dataset.name.localeCompare(
                        b.dataset.name
                    );

                case 'name-desc':

                    return b.dataset.name.localeCompare(
                        a.dataset.name
                    );

                case 'provider-asc':

                    return a.dataset.provider.localeCompare(
                        b.dataset.provider
                    );

                case 'deadline-asc':

                    return (
                        a.dataset.deadline || '9999-12-31'
                    ).localeCompare(
                        b.dataset.deadline || '9999-12-31'
                    );

                default:

                    return Number(b.dataset.id)
                        - Number(a.dataset.id);

            }

        });

    }

    function updateSelection() {

        allRows.forEach(function (row) {

            const checkbox = row.querySelector(
                '.scholarship-select'
            );

            if (checkbox) {

                checkbox.checked = selectedIds.has(
                    checkbox.value
                );

            }

        });

        const visibleCheckboxes = visibleRows
            .map(row => row.querySelector('.scholarship-select'))
            .filter(Boolean);

        const checkedVisible = visibleCheckboxes.filter(
            checkbox => selectedIds.has(checkbox.value)
        ).length;

        selectAll.checked =
            visibleCheckboxes.length > 0 &&
            checkedVisible === visibleCheckboxes.length;

        selectAll.indeterminate =
            checkedVisible > 0 &&
            checkedVisible < visibleCheckboxes.length;

        selectAll.disabled = visibleCheckboxes.length === 0;

        selectedCount.textContent =
            selectedIds.size + ' scholarship' +
            (selectedIds.size === 1 ? '' : 's') +
            ' selected';

        document.getElementById('applyBulkAction').disabled =
            selectedIds.size === 0;

        document.getElementById('clearSelection').disabled =
            selectedIds.size === 0;

    }

    function renderTable() {

        const size = Number(pageSize.value);
        const pages = totalPages();

        currentPage = Math.min(
            Math.max(currentPage, 1),
            pages
        );

        const start = (currentPage - 1) * size;
        const end = Math.min(
            start + size,
            filteredRows.length
        );

        visibleRows = filteredRows.slice(start, end);

        const fragment = document.createDocumentFragment();

        visibleRows.forEach(function (row) {

            fragment.appendChild(row);

        });

        tbody.replaceChildren(fragment);

        emptyResults.hidden = filteredRows.length !== 0;

        resultCount.textContent =
            filteredRows.length.toLocaleString() +
            ' matching records out of ' +
            allRows.length.toLocaleString();

        pageInformation.textContent =
            filteredRows.length === 0
                ? 'Showing 0 records'
                : 'Showing ' + (start + 1) +
                  '–' + end +
                  ' of ' + filteredRows.length + ' records';

        pageIndicator.textContent =
            'Page ' + currentPage + ' of ' + pages;

        firstPage.disabled = currentPage <= 1;
        previousPage.disabled = currentPage <= 1;
        nextPage.disabled = currentPage >= pages;
        lastPage.disabled = currentPage >= pages;

        updateSelection();

    }

    function applyFilters(clearSelection = true) {

        if (clearSelection) {

            selectedIds.clear();

        }

        const keyword = keywordSearch.value
            .trim()
            .toLowerCase();

        filteredRows = allRows.filter(function (row) {

            if (
                keyword !== '' &&
                !row.dataset.search.toLowerCase().includes(keyword)
            ) {

                return false;

            }

            for (const [filterId, field] of Object.entries(filterFields)) {

                const value = document.getElementById(filterId).value;

                if (value !== '' && row.dataset[field] !== value) {

                    return false;

                }

            }

            return true;

        });

        sortRows(filteredRows);

        currentPage = 1;

        renderTable();

    }

    function resetFilters() {

        keywordSearch.value = '';

        Object.keys(filterFields).forEach(function (id) {

            document.getElementById(id).value = '';

        });

        sortFilter.value = 'id-desc';

        applyFilters();

    }

    // Search and filter events.

    keywordSearch.addEventListener('input', function () {

        applyFilters();

    });

    Object.keys(filterFields).forEach(function (id) {

        document.getElementById(id).addEventListener(
            'change',
            function () {

                applyFilters();

            }
        );

    });

    sortFilter.addEventListener('change', function () {

        applyFilters(false);

    });

    pageSize.addEventListener('change', function () {

        currentPage = 1;

        renderTable();

    });

    document.getElementById('resetFilters')
        .addEventListener('click', resetFilters);

    document.getElementById('emptyReset')
        .addEventListener('click', resetFilters);

    // Pagination events.

    firstPage.addEventListener('click', function () {

        currentPage = 1;

        renderTable();

    });

    previousPage.addEventListener('click', function () {

        currentPage--;

        renderTable();

    });

    nextPage.addEventListener('click', function () {

        currentPage++;

        renderTable();

    });

    lastPage.addEventListener('click', function () {

        currentPage = totalPages();

        renderTable();

    });

    // Individual record selection.

    tbody.addEventListener('change', function (event) {

        if (!event.target.matches('.scholarship-select')) {

            return;

        }

        const checkbox = event.target;

        if (checkbox.checked) {

            selectedIds.add(checkbox.value);

        } else {

            selectedIds.delete(checkbox.value);

        }

        updateSelection();

    });

    // Select all active records on the current page.

    selectAll.addEventListener('change', function () {

        const checked = this.checked;

        visibleRows.forEach(function (row) {

            const checkbox = row.querySelector(
                '.scholarship-select'
            );

            if (!checkbox) {

                return;

            }

            if (checked) {

                selectedIds.add(checkbox.value);

            } else {

                selectedIds.delete(checkbox.value);

            }

        });

        updateSelection();

    });

    document.getElementById('clearSelection')
        .addEventListener('click', function () {

            selectedIds.clear();

            updateSelection();

        });

    // Submit selected records to the existing bulk endpoint.

    document.getElementById('bulkActionForm')
        .addEventListener('submit', function (event) {

            const action = document.getElementById('bulkAction').value;

            if (!['verify', 'archive'].includes(action)) {

                event.preventDefault();

                alert('Choose a valid bulk action.');

                return;

            }

            if (selectedIds.size === 0) {

                event.preventDefault();

                alert('Select at least one scholarship.');

                return;

            }

            const actionLabel = action === 'archive'
                ? 'Archive'
                : 'Mark as verified';

            if (!confirm(
                actionLabel + ' ' +
                selectedIds.size +
                ' selected scholarship(s)?'
            )) {

                event.preventDefault();

                return;

            }

            this.querySelectorAll(
                'input[name="scholarship_ids[]"]'
            ).forEach(function (input) {

                input.remove();

            });

            selectedIds.forEach(id => {

                const input = document.createElement('input');

                input.type = 'hidden';
                input.name = 'scholarship_ids[]';
                input.value = id;

                this.appendChild(input);

            });

        });

    // Initialize the master scholarship list.

    applyFilters(false);

});
</script>

<?php require_once $projectRoot . '/includes/footer.php'; ?>


<?php
// Pathways to Scholarships
// Iteration 10 - Professional Role-Based Navigation

require_once __DIR__ . '/security.php';

// Retrieve authenticated user information.
$navUser = current_user();

$navRole = $navUser['role_name'] ?? 'Visitor';

$navLoggedIn = $navUser !== null;

// Administrative permissions.
$navIsAdmin = in_array(
    $navRole,
    ['Administrator', 'Super-admin'],
    true
);

$navIsSuperAdmin = $navRole === 'Super-admin';

$navMustChangePassword =
    (bool) ($navUser['must_change_password'] ?? false);

// Preserve mandatory password-change restrictions.
if ($navMustChangePassword) {
    $navIsAdmin = false;
    $navIsSuperAdmin = false;
}

// Identify the current page.
$currentPath = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
);
?>

<nav class="navbar navbar-expand-xl navbar-dark bg-primary"
     aria-label="Main navigation">

    <div class="container">

        <!-- Website branding -->
        <a class="navbar-brand d-flex align-items-center gap-2"
           href="/">

            <img
                src="/assets/images/favicon.svg"
                alt=""
                width="46"
                height="46"
            >

            <span class="lh-sm">

                <span class="d-block text-white fw-bold">
                    Pathways to
                </span>

                <span class="d-block fw-bold"
                      style="color: #99f6e4;">
                    Scholarships
                </span>

            </span>

        </a>

        <!-- Mobile navigation -->
        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#mainNavigation"
            aria-controls="mainNavigation"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse"
             id="mainNavigation">

            <ul class="navbar-nav ms-auto align-items-xl-center gap-xl-1">

                <!-- PUBLIC NAVIGATION -->

                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPath, ['/', '/index.php'], true) ? 'active' : '' ?>"
                       href="/"
                       <?= in_array($currentPath, ['/', '/index.php'], true) ? 'aria-current="page"' : '' ?>>

                        <i class="bi bi-house-door me-1"
                           aria-hidden="true"></i>
                        Home

                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPath === '/pages/scholarships.php' ? 'active' : '' ?>"
                       href="/pages/scholarships.php"
                       <?= $currentPath === '/pages/scholarships.php' ? 'aria-current="page"' : '' ?>>

                        <i class="bi bi-search me-1"
                           aria-hidden="true"></i>
                        Search Scholarships

                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPath === '/pages/scholarship_facts.php' ? 'active' : '' ?>"
                       href="/pages/scholarship_facts.php"
                       <?= $currentPath === '/pages/scholarship_facts.php' ? 'aria-current="page"' : '' ?>>

                        <i class="bi bi-bar-chart me-1"
                           aria-hidden="true"></i>
                        Scholarship Facts

                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPath === '/pages/about.php' ? 'active' : '' ?>"
                       href="/pages/about.php"
                       <?= $currentPath === '/pages/about.php' ? 'aria-current="page"' : '' ?>>

                        <i class="bi bi-info-circle me-1"
                           aria-hidden="true"></i>
                        About

                    </a>
                </li>

                <!-- STUDENT AND PARENT NAVIGATION -->

                <?php if (
                    in_array($navRole, ['Student', 'Parent'], true)
                    && !$navMustChangePassword
                ): ?>

                    <li class="nav-item dropdown">

                        <a class="nav-link dropdown-toggle"
                           href="#"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">

                            <i class="bi bi-mortarboard me-1"
                               aria-hidden="true"></i>

                            <?= $navRole === 'Parent'
                                ? 'Family Scholarships'
                                : 'My Scholarships' ?>

                        </a>

                        <ul class="dropdown-menu dropdown-menu-end">

                            <li>
                                <h6 class="dropdown-header">
                                    Scholarship Tools
                                </h6>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/pages/student_profiles.php">

                                    <i class="bi bi-person-vcard me-2"
                                       aria-hidden="true"></i>

                                    <?= $navRole === 'Parent'
                                        ? 'Child Profiles'
                                        : 'Student Profile' ?>

                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/pages/my_matches.php">

                                    <i class="bi bi-bullseye me-2"
                                       aria-hidden="true"></i>
                                    My Matches

                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/pages/saved_scholarships.php">

                                    <i class="bi bi-bookmark me-2"
                                       aria-hidden="true"></i>
                                    Saved Scholarships

                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/pages/upcoming_deadlines.php">

                                    <i class="bi bi-calendar-event me-2"
                                       aria-hidden="true"></i>
                                    Upcoming Deadlines

                                </a>
                            </li>

                            <?php if ($navRole === 'Parent'): ?>

                                <li>
                                    <hr class="dropdown-divider">
                                </li>

                                <li>
                                    <a class="dropdown-item"
                                       href="/pages/parent_dashboard.php">

                                        <i class="bi bi-people me-2"
                                           aria-hidden="true"></i>
                                        Parent Dashboard

                                    </a>
                                </li>

                            <?php endif; ?>

                        </ul>

                    </li>

                <?php endif; ?>

                <!-- ADMINISTRATOR NAVIGATION -->

                <?php if ($navIsAdmin): ?>

                    <li class="nav-item dropdown">

                        <a class="nav-link dropdown-toggle"
                           href="#"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">

                            <i class="bi bi-speedometer2 me-1"
                               aria-hidden="true"></i>
                            Administration

                        </a>

                        <ul class="dropdown-menu dropdown-menu-end">

                            <li>
                                <h6 class="dropdown-header">
                                    Administration
                                </h6>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/admin/dashboard.php">

                                    <i class="bi bi-speedometer2 me-2"
                                       aria-hidden="true"></i>
                                    Admin Dashboard

                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/admin/scholarships.php">

                                    <i class="bi bi-mortarboard me-2"
                                       aria-hidden="true"></i>
                                    Manage Scholarships

                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/admin/providers.php">

                                    <i class="bi bi-building me-2"
                                       aria-hidden="true"></i>
                                    Manage Providers

                                </a>
                            </li>

                            <li>
                                <hr class="dropdown-divider">
                            </li>

                            <li>
                                <h6 class="dropdown-header">
                                    Data Management
                                </h6>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/admin/import.php">

                                    <i class="bi bi-cloud-arrow-up me-2"
                                       aria-hidden="true"></i>
                                    Import Data

                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/admin/import_history.php">

                                    <i class="bi bi-clock-history me-2"
                                       aria-hidden="true"></i>
                                    Import History

                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/admin/data_quality.php">

                                    <i class="bi bi-clipboard-check me-2"
                                       aria-hidden="true"></i>
                                    Data Quality

                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/admin/coverage_report.php">

                                    <i class="bi bi-graph-up me-2"
                                       aria-hidden="true"></i>
                                    Coverage Report

                                </a>
                            </li>

                        </ul>

                    </li>

                <?php endif; ?>

                <!-- SUPER-ADMIN NAVIGATION -->

                <?php if ($navIsSuperAdmin): ?>

                    <li class="nav-item dropdown">

                        <a class="nav-link dropdown-toggle"
                           href="#"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">

                            <i class="bi bi-shield-lock me-1"
                               aria-hidden="true"></i>
                            Super-admin

                        </a>

                        <ul class="dropdown-menu dropdown-menu-end">

                            <li>
                                <h6 class="dropdown-header">
                                    System Management
                                </h6>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/admin/users.php">

                                    <i class="bi bi-people me-2"
                                       aria-hidden="true"></i>
                                    User Management

                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/admin/reference_data.php">

                                    <i class="bi bi-database me-2"
                                       aria-hidden="true"></i>
                                    Reference Data Management

                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/admin/audit_log.php">

                                    <i class="bi bi-journal-text me-2"
                                       aria-hidden="true"></i>
                                    Audit Log

                                </a>
                            </li>

                        </ul>

                    </li>

                <?php endif; ?>

                <!-- AUTHENTICATED ACCOUNT NAVIGATION -->

                <?php if ($navLoggedIn): ?>

                    <li class="nav-item dropdown ms-xl-2">

                        <a class="nav-link dropdown-toggle"
                           href="#"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">

                            <i class="bi bi-person-circle me-1"
                               aria-hidden="true"></i>

                            <?= e($navUser['full_name']) ?>

                        </a>

                        <ul class="dropdown-menu dropdown-menu-end">

                            <li>
                                <div class="px-3 py-2">

                                    <div class="fw-bold">
                                        <?= e($navUser['full_name']) ?>
                                    </div>

                                    <small class="text-muted">
                                        <?= e($navRole) ?>
                                    </small>

                                </div>
                            </li>

                            <li>
                                <hr class="dropdown-divider">
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/pages/profile.php">

                                    <i class="bi bi-person me-2"
                                       aria-hidden="true"></i>
                                    My Profile

                                </a>
                            </li>

                            <li>
                                <a class="dropdown-item"
                                   href="/pages/change_password.php">

                                    <i class="bi bi-key me-2"
                                       aria-hidden="true"></i>
                                    Change Password

                                </a>
                            </li>

                            <li>
                                <hr class="dropdown-divider">
                            </li>

                            <li>

                                <!-- Secure POST logout -->
                                <form
                                    method="POST"
                                    action="/pages/logout.php"
                                    class="m-0"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e(csrf_token()) ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="dropdown-item text-danger"
                                    >

                                        <i class="bi bi-box-arrow-right me-2"
                                           aria-hidden="true"></i>
                                        Logout

                                    </button>

                                </form>

                            </li>

                        </ul>

                    </li>

                <?php else: ?>

                    <!-- VISITOR ACCOUNT OPTIONS -->

                    <li class="nav-item ms-xl-2">

                        <a class="nav-link <?= $currentPath === '/pages/login.php' ? 'active' : '' ?>"
                           href="/pages/login.php"
                           <?= $currentPath === '/pages/login.php' ? 'aria-current="page"' : '' ?>>

                            <i class="bi bi-box-arrow-in-right me-1"
                               aria-hidden="true"></i>
                            Login

                        </a>

                    </li>

                    <li class="nav-item ms-xl-1 mt-2 mt-xl-0">

                        <a class="btn btn-success"
                           href="/pages/register.php"
                           <?= $currentPath === '/pages/register.php' ? 'aria-current="page"' : '' ?>>

                            <i class="bi bi-person-plus me-1"
                               aria-hidden="true"></i>
                            Register

                        </a>

                    </li>

                <?php endif; ?>

            </ul>

        </div>

    </div>

</nav>

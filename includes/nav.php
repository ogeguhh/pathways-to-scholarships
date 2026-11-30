<?php
// Pathways to Scholarships
// Shared navigation bar.

require_once __DIR__ . '/security.php';
ensure_session();

// Identify the current page so we can highlight its navigation link.
$currentPage = basename(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$userId = current_user_id();
$userRole = current_user_role();
$isAdminPage = is_string($currentPath)
    && str_starts_with($currentPath, '/admin/');
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">

        <!-- Website name links back to the homepage. -->
        <a class="navbar-brand fw-bold" href="/">
            Pathways to Scholarships
        </a>

        <!-- This button displays the menu on smaller screens. -->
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

        <div class="collapse navbar-collapse" id="mainNavigation">
            <ul class="navbar-nav ms-auto">

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' || $currentPage === '' ? 'active' : '' ?>"
                       href="/">
                        Home
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPath === '/pages/scholarships.php' ? 'active' : '' ?>"
                       href="/pages/scholarships.php">
                        Search Scholarships
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPath === '/pages/scholarship_facts.php' ? 'active' : '' ?>"
                       href="/pages/scholarship_facts.php">
                        Scholarship Facts
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'about.php' ? 'active' : '' ?>"
                       href="/pages/about.php">
                        About
                    </a>
                </li>

                <?php if ($userId !== null): ?>
                    <?php if (in_array($userRole, ['Student', 'Parent'], true)): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'profiles.php' || $currentPage === 'profile.php' ? 'active' : '' ?>"
                               href="/pages/profiles.php">
                                <?= $userRole === 'Parent' ? 'Child Profiles' : 'My Profile' ?>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'my_matches.php' ? 'active' : '' ?>"
                               href="/pages/my_matches.php">
                                My Matches
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'saved_scholarships.php' ? 'active' : '' ?>"
                               href="/pages/saved_scholarships.php">
                                Saved Scholarships
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'upcoming_deadlines.php' ? 'active' : '' ?>"
                               href="/pages/upcoming_deadlines.php">
                                Deadlines
                            </a>
                        </li>

                        <?php if ($userRole === 'Parent'): ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $currentPage === 'parent_dashboard.php' ? 'active' : '' ?>"
                                   href="/pages/parent_dashboard.php">
                                    Parent Dashboard
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php elseif (in_array($userRole, ['Administrator', 'Super-admin'], true)): ?>
                        <li class="nav-item dropdown">
                            <button class="nav-link dropdown-toggle <?= $isAdminPage ? 'active' : '' ?>"
                                    type="button" data-bs-toggle="dropdown"
                                    aria-expanded="false">
                                Administration
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="/admin/dashboard.php">Admin Dashboard</a></li>
                                <li><a class="dropdown-item" href="/admin/scholarships.php">Scholarships</a></li>
                                <li><a class="dropdown-item" href="/admin/providers.php">Providers</a></li>
                                <li><a class="dropdown-item" href="/admin/import.php">Import Data</a></li>
                                <li><a class="dropdown-item" href="/admin/data_quality.php">Data Quality</a></li>
                                <li><a class="dropdown-item" href="/admin/coverage_report.php">Coverage Report</a></li>
                                <?php if ($userRole === 'Super-admin'): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="/admin/audit_log.php">Audit Log</a></li>
                                <?php endif; ?>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item">
                        <form method="post" action="/pages/logout.php" class="d-inline">
                            <input type="hidden" name="csrf_token"
                                   value="<?= e(csrf_token()) ?>">
                            <button class="nav-link btn btn-link" type="submit">
                                Sign Out
                            </button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'login.php' ? 'active' : '' ?>"
                           href="/pages/login.php">
                            Sign In
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'register.php' ? 'active' : '' ?>"
                           href="/pages/register.php">
                            Register
                        </a>
                    </li>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>

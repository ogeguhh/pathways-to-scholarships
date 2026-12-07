<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Professional Homepage
 */

// Load database and security helpers.
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/security.php';

$pdo = getDBConnection();

// Load scholarship search filters.
$states = $pdo->query(
    'SELECT state_id, state_name
     FROM states
     ORDER BY state_name'
)->fetchAll();

$grades = $pdo->query(
    'SELECT grade_id, grade_number
     FROM grade_levels
     ORDER BY grade_number'
)->fetchAll();

$fields = $pdo->query(
    'SELECT field_id, field_name
     FROM fields_of_study
     ORDER BY field_name'
)->fetchAll();

// Retrieve live scholarship statistics.
// Archived scholarships are excluded.
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_scholarships,

        COUNT(
            CASE
                WHEN national_or_state_local = 'National'
                THEN 1
            END
        ) AS national_scholarships,

        COUNT(
            DISTINCT CASE
                WHEN national_or_state_local = 'State/Local'
                THEN state_id
            END
        ) AS states_covered

    FROM scholarships
    WHERE status = 'active'
")->fetch();

$totalScholarships = (int) ($stats['total_scholarships'] ?? 0);

$nationalScholarships = (int) ($stats['national_scholarships'] ?? 0);

$statesCovered = (int) ($stats['states_covered'] ?? 0);

// Set browser title.
$pageTitle = 'Home | Pathways to Scholarships';

// Shared page components.
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>

<main id="main-content">

    <!-- =============================================
         HERO SECTION
         ============================================= -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-5">

                <div class="col-lg-8">

                    <div class="hero-eyebrow mb-3">
                        Education &bull; Access &bull; Opportunity
                    </div>

                    <h1 class="mb-4">
                        Your future starts with an opportunity.
                    </h1>

                    <p class="mb-4">
                        Discover scholarships that match your
                        interests, education, and goals.
                        Take the next step toward your academic future.
                    </p>

                    <div class="d-flex flex-wrap gap-3">

                        <a href="#search"
                           class="btn btn-success btn-lg">

                            <i class="bi bi-search me-2"
                               aria-hidden="true"></i>

                            Find Scholarships

                        </a>

                        <a href="/pages/about.php"
                           class="btn btn-outline-light btn-lg">

                            Learn More

                            <i class="bi bi-arrow-right ms-2"
                               aria-hidden="true"></i>

                        </a>

                    </div>

                </div>

                <!-- Decorative educational illustration -->

                <div class="col-lg-4 d-none d-lg-block text-center"
                     aria-hidden="true">

                    <div class="rounded-circle d-inline-flex
                                align-items-center justify-content-center"
                         style="
                             width: 240px;
                             height: 240px;
                             background: rgba(255,255,255,0.08);
                             border: 1px solid rgba(255,255,255,0.15);
                         ">

                        <i class="bi bi-mortarboard"
                           style="
                               font-size: 8rem;
                               color: #99f6e4;
                           "></i>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =============================================
         SCHOLARSHIP SEARCH
         ============================================= -->

    <section id="search" class="container py-5">

        <div class="search-panel">

            <div class="mb-4">

                <div class="d-flex align-items-center gap-3 mb-2">

                    <div class="stat-icon mb-0">

                        <i class="bi bi-search fs-5"
                           aria-hidden="true"></i>

                    </div>

                    <h2 class="h3 mb-0">
                        Find Your Scholarship
                    </h2>

                </div>

                <p class="text-muted mb-0">
                    Explore scholarship opportunities based on
                    your state, grade level, and field of study.
                </p>

            </div>

            <form action="/pages/scholarships.php"
                  method="get">

                <input type="hidden"
                       name="search"
                       value="1">

                <div class="row g-3">

                    <!-- State filter -->

                    <div class="col-md-4">

                        <label for="state_id"
                               class="form-label">

                            <i class="bi bi-geo-alt me-1"
                               aria-hidden="true"></i>

                            State

                        </label>

                        <select id="state_id"
                                name="state_id"
                                class="form-select">

                            <option value="">
                                All States
                            </option>

                            <?php foreach ($states as $state): ?>

                                <option value="<?= (int) $state['state_id'] ?>">

                                    <?= e($state['state_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Grade level filter -->

                    <div class="col-md-4">

                        <label for="grade_id"
                               class="form-label">

                            <i class="bi bi-mortarboard me-1"
                               aria-hidden="true"></i>

                            Grade Level

                        </label>

                        <select id="grade_id"
                                name="grade_id"
                                class="form-select">

                            <option value="">
                                All Grades
                            </option>

                            <?php foreach ($grades as $grade): ?>

                                <option value="<?= (int) $grade['grade_id'] ?>">

                                    Grade <?= (int) $grade['grade_number'] ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Field of study filter -->

                    <div class="col-md-4">

                        <label for="field_id"
                               class="form-label">

                            <i class="bi bi-book me-1"
                               aria-hidden="true"></i>

                            Field of Study

                        </label>

                        <select id="field_id"
                                name="field_id"
                                class="form-select">

                            <option value="">
                                All Fields
                            </option>

                            <?php foreach ($fields as $field): ?>

                                <option value="<?= (int) $field['field_id'] ?>">

                                    <?= e($field['field_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

                <div class="d-flex flex-wrap
                            align-items-center gap-3 mt-4">

                    <button type="submit"
                            class="btn btn-primary btn-lg">

                        <i class="bi bi-search me-2"
                           aria-hidden="true"></i>

                        Search Scholarships

                    </button>

                    <a href="/pages/scholarships.php"
                       class="btn btn-outline-primary btn-lg">

                        Browse All Scholarships

                    </a>

                </div>

            </form>

        </div>

    </section>


    <!-- =============================================
         LIVE DATABASE STATISTICS
         ============================================= -->

    <section class="container pb-5"
             aria-labelledby="statistics-heading">

        <div class="text-center mb-4">

            <h2 id="statistics-heading">
                Discover the Possibilities
            </h2>

            <p class="text-muted">
                Explore opportunities available through
                our scholarship database.
            </p>

        </div>

        <div class="row g-4">

            <!-- Total active scholarships -->

            <div class="col-md-4">

                <div class="stat-card text-center">

                    <div class="stat-icon">

                        <i class="bi bi-mortarboard fs-4"
                           aria-hidden="true"></i>

                    </div>

                    <div class="stat-number mb-2">

                        <?= number_format($totalScholarships) ?>

                    </div>

                    <div class="stat-label">
                        Active Scholarships
                    </div>

                    <p class="small text-muted mt-2 mb-0">
                        Opportunities in our database
                    </p>

                </div>

            </div>

            <!-- National scholarships -->

            <div class="col-md-4">

                <div class="stat-card text-center">

                    <div class="stat-icon">

                        <i class="bi bi-globe-americas fs-4"
                           aria-hidden="true"></i>

                    </div>

                    <div class="stat-number mb-2">

                        <?= number_format($nationalScholarships) ?>

                    </div>

                    <div class="stat-label">
                        National Scholarships
                    </div>

                    <p class="small text-muted mt-2 mb-0">
                        Opportunities classified as national
                    </p>

                </div>

            </div>

            <!-- States represented -->

            <div class="col-md-4">

                <div class="stat-card text-center">

                    <div class="stat-icon">

                        <i class="bi bi-geo-alt fs-4"
                           aria-hidden="true"></i>

                    </div>

                    <div class="stat-number mb-2">

                        <?= number_format($statesCovered) ?>

                    </div>

                    <div class="stat-label">
                        States Represented
                    </div>

                    <p class="small text-muted mt-2 mb-0">
                        State and local scholarship coverage
                    </p>

                </div>

            </div>

        </div>

        <div class="text-center mt-4">

            <a href="/pages/scholarship_facts.php"
               class="btn btn-outline-primary">

                <i class="bi bi-bar-chart me-2"
                   aria-hidden="true"></i>

                Explore Scholarship Statistics

            </a>

        </div>

    </section>


    <!-- =============================================
         HOW IT WORKS
         ============================================= -->

    <section class="bg-white section-padding">

        <div class="container">

            <div class="text-center mb-5">

                <h2>
                    Your Pathway to Success
                </h2>

                <p class="text-muted">
                    Discover, organize, and pursue scholarship
                    opportunities in one place.
                </p>

            </div>

            <div class="row g-4">

                <!-- Discover -->

                <div class="col-md-4">

                    <div class="card h-100 text-center">

                        <div class="card-body">

                            <div class="stat-icon mx-auto">

                                <i class="bi bi-search fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h5">
                                Discover
                            </h3>

                            <p class="text-muted mb-3">
                                Search scholarship opportunities
                                by state, grade level, and
                                academic interests.
                            </p>

                            <a href="/pages/scholarships.php"
                               class="btn btn-outline-primary">

                                Explore Scholarships

                            </a>

                        </div>

                    </div>

                </div>

                <!-- Organize -->

                <div class="col-md-4">

                    <div class="card h-100 text-center">

                        <div class="card-body">

                            <div class="stat-icon mx-auto">

                                <i class="bi bi-bookmark-check fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h5">
                                Organize
                            </h3>

                            <p class="text-muted mb-3">
                                Create a student or parent
                                account to save scholarships
                                and track upcoming deadlines.
                            </p>

                            <a href="/pages/login.php"
                               class="btn btn-outline-primary">

                                Access Your Account

                            </a>

                        </div>

                    </div>

                </div>

                <!-- Achieve -->

                <div class="col-md-4">

                    <div class="card h-100 text-center">

                        <div class="card-body">

                            <div class="stat-icon mx-auto">

                                <i class="bi bi-bullseye fs-4"
                                   aria-hidden="true"></i>

                            </div>

                            <h3 class="h5">
                                Achieve
                            </h3>

                            <p class="text-muted mb-3">
                                Explore scholarship matches
                                and take the next step toward
                                your educational goals.
                            </p>

                            <a href="/pages/about.php"
                               class="btn btn-outline-primary">

                                Learn More

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>


    <!-- =============================================
         ABOUT THE PROJECT
         ============================================= -->

    <section id="about"
             class="section-padding">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-5">

                    <div class="card text-center">

                        <div class="card-body py-5">

                            <img
                                src="/assets/images/logo.svg"
                                alt="Pathways to Scholarships"
                                width="360"
                                class="img-fluid"
                            >

                            <p class="text-muted mt-3 mb-0">
                                Education. Access. Opportunity.
                            </p>

                        </div>

                    </div>

                </div>

                <div class="col-lg-7">

                    <h2 class="mb-3">
                        Expanding Access to Education
                    </h2>

                    <p>
                        Pathways to Scholarships helps middle
                        school and high school students and
                        their families discover educational
                        funding opportunities.
                    </p>

                    <p class="text-muted">
                        Our platform brings scholarship
                        information together in one accessible
                        location, making it easier to explore
                        opportunities, stay organized, and
                        plan for the future.
                    </p>

                    <a href="/pages/about.php"
                       class="btn btn-primary">

                        About Our Project

                        <i class="bi bi-arrow-right ms-2"
                           aria-hidden="true"></i>

                    </a>

                </div>

            </div>

        </div>

    </section>


    <!-- =============================================
         CALL TO ACTION
         ============================================= -->

    <section class="hero-section text-center">

        <div class="container">

            <h2 class="mb-3">
                Take the Next Step Toward Your Future
            </h2>

            <p class="mx-auto mb-4">
                Discover scholarship opportunities and
                start planning your educational journey today.
            </p>

            <div class="d-flex flex-wrap
                        justify-content-center gap-3">

                <a href="/pages/scholarships.php"
                   class="btn btn-success btn-lg">

                    Explore Scholarships

                    <i class="bi bi-arrow-right ms-2"
                       aria-hidden="true"></i>

                </a>

                <a href="/pages/faq.php"
                   class="btn btn-outline-light btn-lg">

                    Have Questions?

                </a>

            </div>

        </div>

    </section>

</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>

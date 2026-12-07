<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Professional Scholarship Facts
 *
 * Displays dynamic scholarship statistics,
 * dataset insights, and visualizations.
 */

$projectRoot = dirname(__DIR__);

require_once $projectRoot . '/includes/db.php';
require_once $projectRoot . '/includes/security.php';
require_once $projectRoot . '/includes/scholarship_statistics.php';

// Load current scholarship statistics.

$pdo = getDBConnection();

$statistics = loadScholarshipStatistics($pdo);

// Browser page title.

$pageTitle = 'Scholarship Facts | Pathways to Scholarships';

// Shared page components.

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- =============================================
         PAGE HERO
         ============================================= -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">

                        Data &bull; Insights &bull; Opportunities

                    </div>

                    <h1 class="mb-3">

                        Scholarship Facts

                    </h1>

                    <p class="mb-4">

                        Explore scholarship trends, educational
                        opportunities, and meaningful insights
                        from our current scholarship dataset.

                    </p>

                    <a href="/pages/scholarships.php"
                       class="btn btn-success btn-lg">

                        <i class="bi bi-search me-2"
                           aria-hidden="true"></i>

                        Explore Scholarships

                    </a>

                </div>

                <!-- Decorative statistics illustration -->

                <div class="col-lg-3 text-center
                            d-none d-lg-block"
                     aria-hidden="true">

                    <i class="bi bi-bar-chart-line"
                       style="
                           font-size: 7rem;
                           color: #99f6e4;
                       "></i>

                </div>

            </div>

        </div>

    </section>


    <div class="container py-5">

        <!-- =========================================
             DATASET OVERVIEW
             ========================================= -->

        <section class="mb-5"
                 aria-labelledby="overview-heading">

            <div class="d-flex align-items-center
                        gap-3 mb-3">

                <div class="stat-icon mb-0">

                    <i class="bi bi-speedometer2 fs-5"
                       aria-hidden="true"></i>

                </div>

                <div>

                    <h2 id="overview-heading"
                        class="h3 mb-1">

                        Scholarship Overview

                    </h2>

                    <p class="text-muted mb-0">

                        A snapshot of our current scholarship dataset.

                    </p>

                </div>

            </div>

            <!-- Dynamic dataset information -->

            <div class="alert alert-light border
                        d-flex align-items-start
                        gap-3 mb-4">

                <i class="bi bi-arrow-repeat fs-5"
                   style="color: #0f766e;"
                   aria-hidden="true"></i>

                <div>

                    <strong>

                        Dynamic Scholarship Statistics

                    </strong>

                    <p class="small text-muted mb-0">

                        These statistics are calculated from
                        our current database and update as
                        scholarship records change.

                    </p>

                </div>

            </div>

            <!-- Existing scholarship summary cards -->

            <?php require $projectRoot
                . '/includes/scholarship_summary_cards.php'; ?>

        </section>


        <!-- =========================================
             DATA VISUALIZATIONS
             ========================================= -->

        <section class="mb-5"
                 aria-labelledby="insights-heading">

            <div class="d-flex align-items-center
                        gap-3 mb-3">

                <div class="stat-icon mb-0">

                    <i class="bi bi-pie-chart fs-5"
                       aria-hidden="true"></i>

                </div>

                <div>

                    <h2 id="insights-heading"
                        class="h3 mb-1">

                        Scholarship Insights

                    </h2>

                    <p class="text-muted mb-0">

                        Explore the distribution and characteristics
                        of scholarship opportunities in our dataset.

                    </p>

                </div>

            </div>

            <hr class="mb-4">

            <!-- Existing scholarship charts -->

            <?php require $projectRoot
                . '/includes/scholarship_charts.php'; ?>

        </section>


        <!-- =========================================
             UNDERSTANDING THE DATA
             ========================================= -->

        <section class="card mb-5"
                 aria-labelledby="understanding-heading">

            <div class="card-body">

                <div class="d-flex align-items-center
                            gap-3 mb-4">

                    <div class="stat-icon mb-0">

                        <i class="bi bi-info-circle fs-5"
                           aria-hidden="true"></i>

                    </div>

                    <h2 id="understanding-heading"
                        class="h4 mb-0">

                        Understanding the Data

                    </h2>

                </div>

                <div class="row g-4">

                    <!-- Dataset coverage -->

                    <div class="col-md-4">

                        <h3 class="h6 fw-bold">

                            <i class="bi bi-globe-americas me-2"
                               aria-hidden="true"></i>

                            Dataset Coverage

                        </h3>

                        <p class="text-muted mb-0">

                            Our database brings together national,
                            state, and local scholarship opportunities
                            to help students and families explore
                            educational funding.

                        </p>

                    </div>

                    <!-- Data accuracy -->

                    <div class="col-md-4">

                        <h3 class="h6 fw-bold">

                            <i class="bi bi-shield-check me-2"
                               aria-hidden="true"></i>

                            Data Accuracy

                        </h3>

                        <p class="text-muted mb-0">

                            Scholarship information may change
                            over time. Always confirm award amounts,
                            deadlines, and eligibility requirements
                            with the official scholarship provider.

                        </p>

                    </div>

                    <!-- Data interpretation -->

                    <div class="col-md-4">

                        <h3 class="h6 fw-bold">

                            <i class="bi bi-graph-up me-2"
                               aria-hidden="true"></i>

                            Data Interpretation

                        </h3>

                        <p class="text-muted mb-0">

                            These statistics represent scholarship
                            records in our current dataset and
                            should not be interpreted as a complete
                            inventory of all available scholarships.

                        </p>

                    </div>

                </div>

            </div>

        </section>

    </div>


    <!-- =============================================
         CALL TO ACTION
         ============================================= -->

    <section class="hero-section text-center">

        <div class="container">

            <h2 class="mb-3">

                Turn Insights Into Opportunities

            </h2>

            <p class="mx-auto mb-4">

                Explore our scholarship database and discover
                opportunities that align with your educational goals.

            </p>

            <div class="d-flex flex-wrap
                        justify-content-center gap-3">

                <a href="/pages/scholarships.php"
                   class="btn btn-success btn-lg">

                    <i class="bi bi-search me-2"
                       aria-hidden="true"></i>

                    Find Scholarships

                </a>

                <a href="/pages/about.php"
                   class="btn btn-outline-light btn-lg">

                    Learn About Our Project

                    <i class="bi bi-arrow-right ms-2"
                       aria-hidden="true"></i>

                </a>

            </div>

        </div>

    </section>

</main>

<?php
require_once $projectRoot . '/includes/footer.php';
?>

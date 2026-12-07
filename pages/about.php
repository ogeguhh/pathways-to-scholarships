<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Professional About Page
 */

$projectRoot = dirname(__DIR__);

$pageTitle = 'About | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';
?>

<main id="main-content">

    <!-- Page hero -->

    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center g-4">

                <div class="col-lg-8">

                    <div class="hero-eyebrow mb-3">
                        Education &bull; Access &bull; Opportunity
                    </div>

                    <h1 class="mb-3">
                        About Pathways to Scholarships
                    </h1>

                    <p class="mb-4">
                        Connecting students and families with educational
                        funding opportunities through a centralized,
                        accessible scholarship platform.
                    </p>

                    <a href="/pages/scholarships.php"
                       class="btn btn-success btn-lg">

                        <i class="bi bi-search me-2"
                           aria-hidden="true"></i>

                        Explore Scholarships

                    </a>

                </div>

                <div class="col-lg-4 text-center d-none d-lg-block">

                    <i class="bi bi-mortarboard"
                       style="font-size: 8rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>
        </div>
    </section>


    <div class="container py-5">

        <!-- Our mission -->

        <section class="mb-5"
                 aria-labelledby="mission-heading">

            <div class="row align-items-center g-4">

                <div class="col-lg-7">

                    <div class="hero-eyebrow mb-2"
                         style="color: #0f766e;">

                        OUR MISSION

                    </div>

                    <h2 id="mission-heading" class="mb-3">
                        Making Scholarship Opportunities More Accessible
                    </h2>

                    <p class="text-muted">
                        Finding scholarships can be challenging when
                        information is spread across different websites,
                        organizations, and application platforms.
                    </p>

                    <p class="text-muted">
                        Pathways to Scholarships brings scholarship
                        information together in one centralized platform,
                        helping middle school and high school students
                        discover opportunities that align with their
                        educational goals and eligibility.
                    </p>

                    <p class="text-muted mb-0">
                        Our goal is to simplify scholarship discovery,
                        reduce information barriers, and help students
                        and families make informed decisions about
                        educational funding.
                    </p>

                </div>

                <div class="col-lg-5">

                    <div class="card text-center">

                        <div class="card-body p-4 p-lg-5">

                            <img src="/assets/images/logo.svg"
                                 alt="Pathways to Scholarships"
                                 class="img-fluid mb-4"
                                 style="max-width: 320px;">

                            <h3 class="h5">
                                Education Creates Opportunity
                            </h3>

                            <p class="text-muted mb-0">
                                Helping students discover pathways
                                toward their educational future.
                            </p>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        <!-- Platform objectives -->

        <section class="mb-5"
                 aria-labelledby="objectives-heading">

            <div class="text-center mb-4">

                <h2 id="objectives-heading">
                    Our Core Objectives
                </h2>

                <p class="text-muted">
                    Building a more accessible and informative
                    scholarship discovery experience.
                </p>

            </div>

            <div class="row g-4">

                <div class="col-md-4">

                    <div class="card h-100">
                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">
                                <i class="bi bi-universal-access fs-4"
                                   aria-hidden="true"></i>
                            </div>

                            <h3 class="h5">
                                Accessibility
                            </h3>

                            <p class="text-muted mb-0">
                                Provide an easy-to-use platform that
                                helps students and families access
                                scholarship information across
                                desktop and mobile devices.
                            </p>

                        </div>
                    </div>

                </div>

                <div class="col-md-4">

                    <div class="card h-100">
                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">
                                <i class="bi bi-shield-check fs-4"
                                   aria-hidden="true"></i>
                            </div>

                            <h3 class="h5">
                                Data Quality
                            </h3>

                            <p class="text-muted mb-0">
                                Organize scholarship records through
                                structured data collection, validation,
                                standardization, and duplicate
                                detection.
                            </p>

                        </div>
                    </div>

                </div>

                <div class="col-md-4">

                    <div class="card h-100">
                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">
                                <i class="bi bi-mortarboard fs-4"
                                   aria-hidden="true"></i>
                            </div>

                            <h3 class="h5">
                                Educational Opportunity
                            </h3>

                            <p class="text-muted mb-0">
                                Help students discover educational
                                funding opportunities and encourage
                                early planning for their academic
                                future.
                            </p>

                        </div>
                    </div>

                </div>

            </div>

        </section>


        <!-- How it works -->

        <section class="mb-5"
                 aria-labelledby="how-heading">

            <div class="text-center mb-4">

                <h2 id="how-heading">
                    How It Works
                </h2>

                <p class="text-muted">
                    Discover scholarship opportunities in three
                    simple steps.
                </p>

            </div>

            <div class="row g-4">

                <div class="col-md-4">

                    <div class="card h-100 text-center">
                        <div class="card-body p-4">

                            <div class="stat-icon mx-auto mb-3">
                                <i class="bi bi-search fs-4"
                                   aria-hidden="true"></i>
                            </div>

                            <span class="small fw-bold text-success">
                                STEP 01
                            </span>

                            <h3 class="h5 mt-2">
                                Search Scholarships
                            </h3>

                            <p class="text-muted mb-0">
                                Explore opportunities using filters
                                such as state, grade level, field of
                                study, award amount, and eligibility.
                            </p>

                        </div>
                    </div>

                </div>

                <div class="col-md-4">

                    <div class="card h-100 text-center">
                        <div class="card-body p-4">

                            <div class="stat-icon mx-auto mb-3">
                                <i class="bi bi-file-earmark-text fs-4"
                                   aria-hidden="true"></i>
                            </div>

                            <span class="small fw-bold text-success">
                                STEP 02
                            </span>

                            <h3 class="h5 mt-2">
                                Review Opportunities
                            </h3>

                            <p class="text-muted mb-0">
                                Review scholarship descriptions,
                                eligibility requirements, award
                                amounts, deadlines, and provider
                                information.
                            </p>

                        </div>
                    </div>

                </div>

                <div class="col-md-4">

                    <div class="card h-100 text-center">
                        <div class="card-body p-4">

                            <div class="stat-icon mx-auto mb-3">
                                <i class="bi bi-box-arrow-up-right fs-4"
                                   aria-hidden="true"></i>
                            </div>

                            <span class="small fw-bold text-success">
                                STEP 03
                            </span>

                            <h3 class="h5 mt-2">
                                Visit the Official Provider
                            </h3>

                            <p class="text-muted mb-0">
                                Visit the scholarship provider's
                                official website to confirm
                                requirements and complete the
                                application process.
                            </p>

                        </div>
                    </div>

                </div>

            </div>

        </section>


        <!-- Intended audience -->

        <section class="mb-5"
                 aria-labelledby="audience-heading">

            <div class="text-center mb-4">

                <h2 id="audience-heading">
                    Who Is This Platform For?
                </h2>

                <p class="text-muted">
                    Supporting students and families throughout
                    their educational journey.
                </p>

            </div>

            <div class="row g-4">

                <div class="col-md-6 col-xl-3">

                    <div class="card h-100">
                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">
                                <i class="bi bi-book fs-4"
                                   aria-hidden="true"></i>
                            </div>

                            <h3 class="h5">
                                Middle School Students
                            </h3>

                            <p class="text-muted mb-0">
                                Discover early scholarship opportunities
                                and begin planning for future
                                educational expenses.
                            </p>

                        </div>
                    </div>

                </div>

                <div class="col-md-6 col-xl-3">

                    <div class="card h-100">
                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">
                                <i class="bi bi-mortarboard fs-4"
                                   aria-hidden="true"></i>
                            </div>

                            <h3 class="h5">
                                High School Students
                            </h3>

                            <p class="text-muted mb-0">
                                Find scholarship opportunities that
                                match academic interests, grade
                                levels, and eligibility requirements.
                            </p>

                        </div>
                    </div>

                </div>

                <div class="col-md-6 col-xl-3">

                    <div class="card h-100">
                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">
                                <i class="bi bi-people fs-4"
                                   aria-hidden="true"></i>
                            </div>

                            <h3 class="h5">
                                Parents and Guardians
                            </h3>

                            <p class="text-muted mb-0">
                                Support students by researching
                                educational funding opportunities
                                and preparing for future expenses.
                            </p>

                        </div>
                    </div>

                </div>

                <div class="col-md-6 col-xl-3">

                    <div class="card h-100">
                        <div class="card-body p-4">

                            <div class="stat-icon mb-3">
                                <i class="bi bi-person-workspace fs-4"
                                   aria-hidden="true"></i>
                            </div>

                            <h3 class="h5">
                                Educators and Counselors
                            </h3>

                            <p class="text-muted mb-0">
                                Explore scholarship resources that
                                may help guide students toward
                                educational opportunities.
                            </p>

                        </div>
                    </div>

                </div>

            </div>

        </section>


        <!-- Academic collaboration -->

        <section class="mb-5"
                 aria-labelledby="project-heading">

            <div class="card">

                <div class="card-body p-4 p-lg-5">

                    <div class="row align-items-center g-4">

                        <div class="col-lg-8">

                            <div class="hero-eyebrow mb-2"
                                 style="color: #0f766e;">

                                ACADEMIC COLLABORATION

                            </div>

                            <h2 id="project-heading" class="mb-3">
                                About the Project
                            </h2>

                            <p class="text-muted">
                                Pathways to Scholarships is an academic
                                software development project created
                                at Metropolitan State University.
                            </p>

                            <p class="text-muted">
                                The project brings together Internet
                                Application Development and Data
                                Science coursework to create a
                                centralized scholarship information
                                system.
                            </p>

                            <p class="text-muted mb-0">
                                Through collaborative data collection,
                                database management, web development,
                                and data visualization, the project
                                demonstrates how technology can help
                                address real-world educational
                                information challenges.
                            </p>

                        </div>

                        <div class="col-lg-4 text-center">

                            <i class="bi bi-building"
                               style="font-size: 6rem;
                                      color: #142d4e;"
                               aria-hidden="true"></i>

                            <h3 class="h5 mt-3">
                                Metropolitan State University
                            </h3>

                            <p class="small text-muted mb-0">
                                Internet Application Development
                                &amp; Data Science
                            </p>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        <!-- Important information -->

        <section aria-labelledby="disclaimer-heading">

            <div class="alert alert-light border mb-0 p-4">

                <div class="d-flex align-items-start gap-3">

                    <div class="stat-icon flex-shrink-0">

                        <i class="bi bi-info-circle fs-5"
                           aria-hidden="true"></i>

                    </div>

                    <div>

                        <h2 id="disclaimer-heading" class="h5">
                            Important Information
                        </h2>

                        <p class="text-muted mb-2">
                            Pathways to Scholarships is an academic
                            project and an informational resource.
                            It does not directly award scholarships
                            or process scholarship applications.
                        </p>

                        <p class="text-muted mb-0">
                            Scholarship amounts, deadlines, and
                            eligibility requirements may change.
                            Users should always verify information
                            with the official scholarship provider
                            before applying.
                        </p>

                    </div>

                </div>

            </div>

        </section>

    </div>


    <!-- Call to action -->

    <section class="hero-section text-center">

        <div class="container">

            <h2 class="mb-3">
                Your Educational Journey Starts Here
            </h2>

            <p class="mb-4">
                Discover scholarship opportunities and take
                the next step toward your educational goals.
            </p>

            <div class="d-flex flex-wrap
                        justify-content-center gap-3">

                <a href="/pages/scholarships.php"
                   class="btn btn-success btn-lg">

                    <i class="bi bi-search me-2"
                       aria-hidden="true"></i>

                    Find Scholarships

                </a>

                <a href="/pages/contact.php"
                   class="btn btn-outline-light btn-lg">

                    <i class="bi bi-envelope me-2"
                       aria-hidden="true"></i>

                    Contact Us

                </a>

            </div>

        </div>

    </section>

</main>

<?php
require_once $projectRoot . '/includes/footer.php';
?>

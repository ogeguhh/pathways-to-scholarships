<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 2 — Homepage
 *
 * This page uses shared PHP components for the header,
 * navigation, development banner, and footer.
 *
 * Scholarship searching will be implemented in Iteration 5.
 */

// Load the database and escaping helper for the quick search.
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/security.php';

// Load the same filter options used by the scholarship search page.
$pdo = getDBConnection();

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

// Set the browser title before loading the shared header.
$pageTitle = 'Home | Pathways to Scholarships';

// Load reusable page components.
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>

<!-- Homepage introduction -->
<header class="bg-light py-5">
    <div class="container text-center">
        <h1 class="display-5 fw-bold">Find Scholarships For You</h1>

        <p class="lead">
            Explore scholarship opportunities based on your state,
            grade level, and field of study.
        </p>
    </div>
</header>

<main>
    <!-- Homepage quick search connected to Iteration 5. -->
    <section id="search" class="container py-5">
        <h2 class="h3 text-center mb-4">Search Scholarships</h2>

        <form action="/pages/scholarships.php" method="get">
            <input type="hidden" name="search" value="1">
            <div class="row g-3">

                <div class="col-md-4">
                    <label for="state_id" class="form-label">State</label>

                    <select id="state_id"
                            name="state_id"
                            class="form-select">

                        <option value="">All States</option>

                        <?php foreach ($states as $state): ?>
                            <option value="<?= (int) $state['state_id'] ?>">
                                <?= e($state['state_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="grade_id" class="form-label">
                        Grade Level
                    </label>

                    <select id="grade_id"
                            name="grade_id"
                            class="form-select">

                        <option value="">All Grades</option>

                        <?php foreach ($grades as $grade): ?>
                            <option value="<?= (int) $grade['grade_id'] ?>">
                                Grade <?= (int) $grade['grade_number'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="field_id" class="form-label">
                        Field of Study
                    </label>

                    <select id="field_id"
                            name="field_id"
                            class="form-select">

                        <option value="">All Fields</option>

                        <?php foreach ($fields as $field): ?>
                            <option value="<?= (int) $field['field_id'] ?>">
                                <?= e($field['field_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <div class="text-center mt-4">
                <button type="submit"
                        class="btn btn-primary btn-lg">
                    Search Scholarships
                </button>
            </div>
        </form>
    </section>

    <!-- Brief introduction to the project -->
    <section id="about" class="bg-light py-5">
        <div class="container text-center">
            <h2 class="h3">About Pathways to Scholarships</h2>

            <p class="mb-0">
                Our goal is to help middle and high school students
                and their families discover scholarship opportunities.
            </p>
        </div>
    </section>

    <section id="faq" class="container py-5"
             aria-labelledby="faq-heading">
        <h2 id="faq-heading" class="h3 text-center mb-4">
            Frequently Asked Questions
        </h2>

        <div class="accordion" id="homeFaqAccordion">
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button" type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#homeFaqWho"
                            aria-expanded="true"
                            aria-controls="homeFaqWho">
                        Who can use Pathways to Scholarships?
                    </button>
                </h3>
                <div id="homeFaqWho"
                     class="accordion-collapse collapse show"
                     data-bs-parent="#homeFaqAccordion">
                    <div class="accordion-body">
                        The site is designed for middle and high school
                        students, parents, and guardians.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#homeFaqSearch"
                            aria-expanded="false"
                            aria-controls="homeFaqSearch">
                        How do I find scholarships?
                    </button>
                </h3>
                <div id="homeFaqSearch"
                     class="accordion-collapse collapse"
                     data-bs-parent="#homeFaqAccordion">
                    <div class="accordion-body">
                        Choose a state, grade level, and field of study
                        above, then select Search Scholarships.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#homeFaqApply"
                            aria-expanded="false"
                            aria-controls="homeFaqApply">
                        Can I apply directly on this website?
                    </button>
                </h3>
                <div id="homeFaqApply"
                     class="accordion-collapse collapse"
                     data-bs-parent="#homeFaqAccordion">
                    <div class="accordion-body">
                        No. Use the scholarship provider's official website
                        for application instructions, eligibility, and
                        current deadlines.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#homeFaqCoverage"
                            aria-expanded="false"
                            aria-controls="homeFaqCoverage">
                        Are scholarships available nationwide?
                    </button>
                </h3>
                <div id="homeFaqCoverage"
                     class="accordion-collapse collapse"
                     data-bs-parent="#homeFaqAccordion">
                    <div class="accordion-body">
                        The site includes national and state or local
                        opportunities. Eligibility varies by scholarship.
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php
// Close the page using the shared footer.
require_once __DIR__ . '/includes/footer.php';
?>

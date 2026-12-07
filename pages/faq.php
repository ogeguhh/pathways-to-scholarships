<?php
declare(strict_types=1);

/*
 * Pathways to Scholarships
 * Iteration 10 - Frequently Asked Questions
 */

$projectRoot = dirname(__DIR__);

$pageTitle = 'FAQ | Pathways to Scholarships';

require_once $projectRoot . '/includes/header.php';
require_once $projectRoot . '/includes/nav.php';

// Frequently asked questions organized by topic.

$faqGroups = [

    [
        'title' => 'General Information',
        'icon' => 'bi-info-circle',
        'questions' => [

            [
                'question' => 'Who can use Pathways to Scholarships?',
                'answer' => 'The website is designed for middle school and high school students, parents, and guardians. Visitors can also explore publicly available scholarship information.'
            ],

            [
                'question' => 'Is Pathways to Scholarships free to use?',
                'answer' => 'Yes. Visitors can browse scholarship information without paying a fee or creating an account.'
            ],

            [
                'question' => 'Are scholarships available nationwide?',
                'answer' => 'The platform includes national scholarships as well as opportunities limited to particular states or local communities. Eligibility and geographic coverage vary by scholarship.'
            ],

            [
                'question' => 'Who developed this website?',
                'answer' => 'Pathways to Scholarships is an academic software development project at Metropolitan State University, combining Internet Application Development and Data Science coursework.'
            ]

        ]
    ],

    [
        'title' => 'Finding and Applying for Scholarships',
        'icon' => 'bi-search',
        'questions' => [

            [
                'question' => 'How do I find scholarships?',
                'answer' => 'Visit the Scholarships page and use the available search filters, including state, grade level, field of study, category, award amount, and application deadline.'
            ],

            [
                'question' => 'Can middle school students find scholarships?',
                'answer' => 'Yes. The platform includes opportunities for middle school students. Use the grade-level filter to identify scholarships with relevant eligibility requirements.'
            ],

            [
                'question' => 'Can I apply for scholarships directly on this website?',
                'answer' => 'No. Pathways to Scholarships helps you discover opportunities and review scholarship information. Applications must be completed through the official scholarship provider.'
            ],

            [
                'question' => 'Does finding a scholarship guarantee that I qualify?',
                'answer' => 'No. Search results help identify potentially relevant opportunities. You must review the official eligibility requirements before submitting an application.'
            ],

            [
                'question' => 'What if a scholarship deadline has passed?',
                'answer' => 'Some scholarship records may contain expired deadlines. Certain providers offer recurring opportunities, so check their official website for updated application dates.'
            ]

        ]
    ],

    [
        'title' => 'Student and Parent Accounts',
        'icon' => 'bi-person-circle',
        'questions' => [

            [
                'question' => 'Do I need an account to search for scholarships?',
                'answer' => 'No. Visitors can search and view scholarship information without creating an account. Student and Parent accounts provide access to additional personalized features.'
            ],

            [
                'question' => 'What can I do with a Student account?',
                'answer' => 'Student accounts provide access to student profiles, personalized scholarship matches, saved scholarships, and upcoming deadline information.'
            ],

            [
                'question' => 'What can I do with a Parent account?',
                'answer' => 'Parent accounts help parents and guardians manage student profiles and explore scholarship opportunities relevant to their students.'
            ],

            [
                'question' => 'Can I save scholarships for later?',
                'answer' => 'Yes. Registered Student and Parent users can save scholarship opportunities and return to them through the Saved Scholarships feature.'
            ],

            [
                'question' => 'How do I change my password?',
                'answer' => 'Sign in to your account and navigate to the Change Password page to update your password.'
            ]

        ]
    ],

    [
        'title' => 'Scholarship Data and Support',
        'icon' => 'bi-shield-check',
        'questions' => [

            [
                'question' => 'Where does the scholarship information come from?',
                'answer' => 'Scholarship information is collected through the collaborative academic project and organized into a centralized database using structured import, validation, and duplicate-detection processes.'
            ],

            [
                'question' => 'Is all scholarship information guaranteed to be accurate?',
                'answer' => 'Scholarship information may change over time. Always confirm award amounts, deadlines, application instructions, and eligibility requirements with the official scholarship provider.'
            ],

            [
                'question' => 'What does the Scholarship Facts page show?',
                'answer' => 'The Scholarship Facts page provides database-driven statistics and visualizations, including scholarship distribution by state, award amount, deadline, category, field of study, school level, and national theme.'
            ],

            [
                'question' => 'How can I report incorrect scholarship information?',
                'answer' => 'Use the Contact page to submit your concern. Include the scholarship name and a description of the information that may need correction.'
            ]

        ]
    ]

];
?>

<main id="main-content">

    <!-- Page hero -->

    <section class="hero-section">

        <div class="container">

            <div class="row align-items-center g-4">

                <div class="col-lg-9">

                    <div class="hero-eyebrow mb-3">
                        Help &bull; Guidance &bull; Support
                    </div>

                    <h1 class="mb-3">
                        Frequently Asked Questions
                    </h1>

                    <p class="mb-4">
                        Find answers to common questions about
                        scholarship opportunities, student and
                        parent accounts, and using our platform.
                    </p>

                    <a href="/pages/contact.php"
                       class="btn btn-outline-light btn-lg">

                        <i class="bi bi-envelope me-2"
                           aria-hidden="true"></i>

                        Contact Us

                    </a>

                </div>

                <div class="col-lg-3 text-center
                            d-none d-lg-block">

                    <i class="bi bi-question-circle"
                       style="font-size: 7rem; color: #99f6e4;"
                       aria-hidden="true"></i>

                </div>

            </div>

        </div>

    </section>


    <div class="container py-5">

        <div class="row g-4">

            <!-- FAQ content -->

            <div class="col-lg-8">

                <?php foreach ($faqGroups as $groupIndex => $group): ?>

                    <section class="mb-5"
                             aria-labelledby="faqGroup_<?= (int) $groupIndex ?>">

                        <!-- Category heading -->

                        <div class="d-flex align-items-center
                                    gap-3 mb-3">

                            <div class="stat-icon flex-shrink-0">

                                <i class="bi <?= e($group['icon']) ?> fs-5"
                                   aria-hidden="true"></i>

                            </div>

                            <h2 id="faqGroup_<?= (int) $groupIndex ?>"
                                class="h4 mb-0">

                                <?= e($group['title']) ?>

                            </h2>

                        </div>

                        <!-- FAQ accordion -->

                        <div class="accordion shadow-sm rounded-3"
                             id="faqAccordion_<?= (int) $groupIndex ?>">

                            <?php foreach (
                                $group['questions'] as $questionIndex => $faq
                            ): ?>

                                <?php
                                $faqId = 'faq_' .
                                    $groupIndex . '_' .
                                    $questionIndex;

                                $headingId = $faqId . '_heading';

                                $isOpen = $groupIndex === 0
                                    && $questionIndex === 0;
                                ?>

                                <div class="accordion-item">

                                    <h3 class="accordion-header"
                                        id="<?= e($headingId) ?>">

                                        <button
                                            class="accordion-button
                                                fw-semibold
                                                <?= $isOpen ? '' : 'collapsed' ?>"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#<?= e($faqId) ?>"
                                            aria-expanded="<?= $isOpen
                                                ? 'true' : 'false' ?>"
                                            aria-controls="<?= e($faqId) ?>">

                                            <?= e($faq['question']) ?>

                                        </button>

                                    </h3>

                                    <div id="<?= e($faqId) ?>"
                                         class="accordion-collapse collapse
                                             <?= $isOpen ? 'show' : '' ?>"
                                         aria-labelledby="<?= e($headingId) ?>"
                                         data-bs-parent="#faqAccordion_<?= (int) $groupIndex ?>">

                                        <div class="accordion-body
                                                    text-muted">

                                            <?= e($faq['answer']) ?>

                                        </div>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </section>

                <?php endforeach; ?>

            </div>


            <!-- Support sidebar -->

            <aside class="col-lg-4"
                   aria-label="Additional help and resources">

                <!-- Quick links -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-lightning-charge fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5 mb-3">
                            Quick Links
                        </h2>

                        <p class="small text-muted">
                            Access commonly used features and
                            scholarship resources.
                        </p>

                        <div class="d-grid gap-2">

                            <a href="/pages/scholarships.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-search me-2"
                                   aria-hidden="true"></i>

                                Find Scholarships

                            </a>

                            <a href="/pages/scholarship_facts.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-bar-chart me-2"
                                   aria-hidden="true"></i>

                                Scholarship Facts

                            </a>

                            <a href="/pages/register.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-person-plus me-2"
                                   aria-hidden="true"></i>

                                Create an Account

                            </a>

                            <a href="/pages/login.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-box-arrow-in-right me-2"
                                   aria-hidden="true"></i>

                                Sign In

                            </a>

                            <a href="/pages/about.php"
                               class="btn btn-outline-primary text-start">

                                <i class="bi bi-info-circle me-2"
                                   aria-hidden="true"></i>

                                About Our Project

                            </a>

                        </div>

                    </div>

                </div>


                <!-- Contact support -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-chat-dots fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5">
                            Still Have Questions?
                        </h2>

                        <p class="text-muted">
                            If you cannot find the answer you
                            are looking for, submit a question
                            through our Contact page.
                        </p>

                        <a href="/pages/contact.php"
                           class="btn btn-success w-100">

                            <i class="bi bi-envelope me-2"
                               aria-hidden="true"></i>

                            Contact Us

                        </a>

                    </div>

                </div>


                <!-- Scholarship reminder -->

                <div class="card">

                    <div class="card-body p-4">

                        <div class="stat-icon mb-3">

                            <i class="bi bi-shield-check fs-4"
                               aria-hidden="true"></i>

                        </div>

                        <h2 class="h5">
                            Scholarship Reminder
                        </h2>

                        <p class="small text-muted mb-0">

                            Always verify scholarship deadlines,
                            award amounts, and eligibility
                            requirements with the official
                            scholarship provider before applying.

                        </p>

                    </div>

                </div>

            </aside>

        </div>

    </div>


    <!-- Call to action -->

    <section class="hero-section text-center">

        <div class="container">

            <h2 class="mb-3">
                Ready to Explore Your Opportunities?
            </h2>

            <p class="mb-4">
                Discover scholarships that align with your
                educational interests and future goals.
            </p>

            <a href="/pages/scholarships.php"
               class="btn btn-success btn-lg">

                <i class="bi bi-search me-2"
                   aria-hidden="true"></i>

                Explore Scholarships

            </a>

        </div>

    </section>

</main>

<?php
require_once $projectRoot . '/includes/footer.php';
?>

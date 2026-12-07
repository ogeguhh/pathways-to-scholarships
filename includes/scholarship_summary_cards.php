<?php
/*
 * Pathways to Scholarships
 * Iteration 10 - Scholarship Summary Cards
 */

$stats = $statistics['summary'];

$factCards = [

    [
        'label' => 'Active Scholarships',
        'value' => number_format(
            (int) $stats['total_active']
        ),
        'icon' => 'bi-mortarboard',
        'description' => 'Active scholarship records'
    ],

    [
        'label' => 'National Scholarships',
        'value' => number_format(
            (int) $stats['national_count']
        ),
        'icon' => 'bi-globe-americas',
        'description' => 'Nationwide scholarship opportunities'
    ],

    [
        'label' => 'State/Local Scholarships',
        'value' => number_format(
            (int) $stats['state_count']
        ),
        'icon' => 'bi-geo-alt',
        'description' => 'State and local opportunities'
    ],

    [
        'label' => 'Total Known Award Dollars',
        'value' => '$' . number_format(
            (float) $stats['total_award_dollars'],
            2
        ),
        'icon' => 'bi-cash-stack',
        'description' => 'Combined known listed award amounts'
    ],

    [
        'label' => 'States Covered',
        'value' => number_format(
            (int) $stats['states_covered']
        ),
        'icon' => 'bi-map',
        'description' => 'Geographic coverage of our dataset'
    ],

    [
        'label' => 'Open to Middle School Students',
        'value' => number_format(
            (int) $stats['middle_school_count']
        ),
        'icon' => 'bi-book',
        'description' => 'Early educational opportunities'
    ]
];
?>

<section class="mb-4"
         aria-labelledby="scholarship-statistics-heading">

    <h3 id="scholarship-statistics-heading"
        class="h4 mb-4">

        Scholarship Statistics

    </h3>

    <!-- Scholarship statistics cards -->

    <div class="row g-4">

        <?php foreach ($factCards as $fact): ?>

            <div class="col-12 col-sm-6 col-lg-4">

                <div class="stat-card h-100">

                    <!-- Statistic icon -->

                    <div class="stat-icon mb-3">

                        <i class="bi <?= e($fact['icon']) ?> fs-4"
                           aria-hidden="true"></i>

                    </div>

                    <!-- Statistic label -->

                    <h4 class="h6 stat-label mb-2">

                        <?= e($fact['label']) ?>

                    </h4>

                    <!-- Statistic value -->

                    <p class="fs-2 fw-bold text-break mb-2"
                       style="color: #142d4e;">

                        <?= e($fact['value']) ?>

                    </p>

                    <!-- Statistic description -->

                    <p class="small text-muted mb-0">

                        <?= e($fact['description']) ?>

                    </p>

                </div>

            </div>

        <?php endforeach; ?>

    </div>


    <!-- Statistical methodology and limitations -->

    <div class="card mt-4">

        <div class="card-body">

            <div class="d-flex align-items-start gap-3">

                <div class="stat-icon flex-shrink-0">

                    <i class="bi bi-info-circle fs-5"
                       aria-hidden="true"></i>

                </div>

                <div>

                    <h4 class="h6 fw-bold mb-2">

                        About These Statistics

                    </h4>

                    <p class="small text-muted mb-3">

                        Award totals represent the sum of
                        known listed award amounts, using
                        the lower amount for award ranges.

                        They do not represent guaranteed
                        funding or total available awards
                        across all recipients.

                    </p>

                    <p class="small text-muted mb-3">

                        Award amounts are known for

                        <strong>

                            <?= number_format(
                                (int) $stats['known_awards']
                            ) ?>

                        </strong>

                        of

                        <strong>

                            <?= number_format(
                                (int) $stats['total_active']
                            ) ?>

                        </strong>

                        active scholarships.

                    </p>

                    <p class="small text-muted mb-0">

                        <i class="bi bi-calendar-event me-1"
                           aria-hidden="true"></i>

                        Active records may include expired
                        opportunities. Always verify current
                        application deadlines with the
                        official scholarship provider.

                    </p>

                </div>

            </div>

        </div>

    </div>

</section>

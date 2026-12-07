
<?php
/*
 * Pathways to Scholarships
 * Iteration 10 - Professional Scholarship Visualizations
 */

$chartDefinitions = [

    'states' => [
        'title' => 'Scholarships by State',
        'description' => 'State/local scholarships across all states.',
        'horizontal' => true,
        'icon' => 'bi-map',
        'color' => '#142d4e'
    ],

    'awards' => [
        'title' => 'Award Amount Distribution',
        'description' => 'Scholarships grouped by known listed award amount.',
        'horizontal' => false,
        'icon' => 'bi-cash-stack',
        'color' => '#0f766e'
    ],

    'deadlines' => [
        'title' => 'Application Deadlines by Month',
        'description' => 'Known deadlines grouped by month across all years.',
        'horizontal' => false,
        'icon' => 'bi-calendar-event',
        'color' => '#2563eb'
    ],

    'categories' => [
        'title' => 'Scholarships by Category',
        'description' => 'A scholarship may belong to multiple categories.',
        'horizontal' => true,
        'icon' => 'bi-tags',
        'color' => '#0f766e'
    ],

    'fields' => [
        'title' => 'Scholarships by Field of Study',
        'description' => 'A scholarship may support multiple fields of study.',
        'horizontal' => true,
        'icon' => 'bi-book',
        'color' => '#142d4e'
    ],

    'levels' => [
        'title' => 'Middle School vs. High School',
        'description' => 'Scholarships grouped by recorded school-level eligibility.',
        'horizontal' => false,
        'icon' => 'bi-mortarboard',
        'color' => '#2563eb'
    ],

    'themes' => [
        'title' => 'National Scholarships by Theme',
        'description' => 'Includes national scholarships awaiting theme assignment.',
        'horizontal' => true,
        'icon' => 'bi-globe-americas',
        'color' => '#0f766e'
    ]
];
?>

<section class="mb-4"
         aria-labelledby="visualizations-heading">

    <h3 id="visualizations-heading"
        class="h4 mb-2">

        Scholarship Visualizations

    </h3>

    <p class="text-muted mb-4">

        Explore scholarship patterns through interactive
        charts. Hover over a bar to view its value, or
        expand the data table for detailed information.

    </p>

    <div class="row g-4">

        <?php foreach ($chartDefinitions as $key => $definition): ?>

            <?php
            $data = $statistics['charts'][$key];

            $height = $definition['horizontal']
                ? max(300, count($data['labels']) * 30 + 70)
                : 340;

            $hasData = array_sum($data['counts']) > 0;
            ?>

            <div class="<?= in_array(
                $key,
                ['states', 'themes'],
                true
            ) ? 'col-12' : 'col-12 col-xl-6' ?>">

                <article class="card h-100"
                         aria-labelledby="chartHeading_<?= e($key) ?>">

                    <div class="card-body p-3 p-md-4">

                        <!-- Chart heading -->

                        <div class="d-flex align-items-start
                                    gap-3 mb-3">

                            <div class="stat-icon flex-shrink-0">

                                <i class="bi <?= e($definition['icon']) ?> fs-5"
                                   aria-hidden="true"></i>

                            </div>

                            <div>

                                <h4 id="chartHeading_<?= e($key) ?>"
                                    class="h5 mb-1">

                                    <?= e($definition['title']) ?>

                                </h4>

                                <p id="chartDescription_<?= e($key) ?>"
                                   class="small text-muted mb-0">

                                    <?= e($definition['description']) ?>

                                </p>

                            </div>

                        </div>

                        <hr class="mb-4">

                        <!-- Chart visualization -->

                        <?php if (!$hasData): ?>

                            <div class="text-center py-5">

                                <i class="bi bi-bar-chart
                                          fs-1 text-muted"
                                   aria-hidden="true"></i>

                                <p class="text-muted mt-3 mb-0">

                                    No matching scholarship
                                    data available.

                                </p>

                            </div>

                        <?php else: ?>

                            <div class="scholarship-chart-container"
                                 style="position: relative;
                                        width: 100%;
                                        height: <?= (int) $height ?>px;">

                                <canvas
                                    id="scholarshipChart_<?= e($key) ?>"
                                    role="img"
                                    aria-label="<?= e($definition['title']) ?>"
                                    aria-describedby="chartDescription_<?= e($key) ?>">

                                    View the accessible data
                                    table below for scholarship
                                    statistics.

                                </canvas>

                            </div>

                        <?php endif; ?>

                        <!-- Accessible chart data table -->

                        <details class="mt-4 border rounded-3">

                            <summary class="fw-semibold p-3"
                                     style="color: #142d4e;
                                            cursor: pointer;">

                                <i class="bi bi-table me-2"
                                   aria-hidden="true"></i>

                                View Chart Data

                            </summary>

                            <div class="table-responsive px-3 pb-3">

                                <table class="table table-sm
                                              table-striped
                                              align-middle mb-0">

                                    <caption class="visually-hidden">

                                        Data for
                                        <?= e($definition['title']) ?>

                                    </caption>

                                    <thead>

                                        <tr>

                                            <th scope="col">
                                                Group
                                            </th>

                                            <th scope="col"
                                                class="text-end">
                                                Scholarships
                                            </th>

                                        </tr>

                                    </thead>

                                    <tbody>

                                        <?php foreach (
                                            $data['labels'] as $i => $label
                                        ): ?>

                                            <tr>

                                                <th scope="row"
                                                    class="fw-normal">

                                                    <?= e($label) ?>

                                                </th>

                                                <td class="text-end
                                                           fw-semibold">

                                                    <?= number_format(
                                                        (int) $data['counts'][$i]
                                                    ) ?>

                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                        </details>

                    </div>

                </article>

            </div>

        <?php endforeach; ?>

    </div>

</section>

<!-- Chart.js library -->

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js"></script>

<script>
(() => {

    'use strict';

    // Safely transfer PHP statistics to JavaScript.

    const statistics = <?= json_encode(
        $statistics['charts'],
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE
    ) ?>;

    const definitions = <?= json_encode(
        $chartDefinitions,
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT
    ) ?>;

    // Accessible data tables remain available
    // if Chart.js cannot be loaded.

    if (typeof Chart === 'undefined') {

        document.querySelectorAll(
            '.scholarship-chart-container'
        ).forEach(container => {

            container.style.height = 'auto';

            const message = document.createElement('p');

            message.className = 'alert alert-light border';

            message.textContent =
                'The chart could not be loaded. ' +
                'Please use the data table below.';

            container.replaceChildren(message);

        });

        return;
    }

    // Consistent chart typography and branding.

    Chart.defaults.font.family =
        'Arial, Helvetica, sans-serif';

    Chart.defaults.font.size = 12;

    Chart.defaults.color = '#475569';

    Chart.defaults.borderColor = '#e2e8f0';

    // Respect reduced-motion accessibility preferences.

    const reducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    ).matches;

    // Generate each scholarship visualization.

    Object.entries(definitions).forEach(
        ([key, definition]) => {

            const canvas = document.getElementById(
                'scholarshipChart_' + key
            );

            if (!canvas || !statistics[key]) {
                return;
            }

            const horizontal = definition.horizontal;

            const valueAxis = horizontal ? 'x' : 'y';

            const categoryAxis = horizontal ? 'y' : 'x';

            new Chart(canvas, {

                type: 'bar',

                data: {

                    labels: statistics[key].labels,

                    datasets: [{

                        label: 'Scholarships',

                        data: statistics[key].counts,

                        backgroundColor: definition.color,

                        hoverBackgroundColor: '#0c2039',

                        borderRadius: 5,

                        borderSkipped: false,

                        maxBarThickness: 38

                    }]

                },

                options: {

                    indexAxis: horizontal ? 'y' : 'x',

                    responsive: true,

                    maintainAspectRatio: false,

                    animation: reducedMotion
                        ? false
                        : { duration: 450 },

                    layout: {

                        padding: {

                            top: 5,
                            right: 8,
                            bottom: 5,
                            left: 5

                        }

                    },

                    interaction: {

                        mode: 'nearest',

                        intersect: true

                    },

                    plugins: {

                        legend: {

                            display: false

                        },

                        tooltip: {

                            backgroundColor: '#142d4e',

                            titleColor: '#ffffff',

                            bodyColor: '#ffffff',

                            padding: 12,

                            cornerRadius: 8,

                            displayColors: false,

                            callbacks: {

                                label: function(context) {

                                    return 'Scholarships: ' +
                                        Number(
                                            context.raw
                                        ).toLocaleString();

                                }

                            }

                        }

                    },

                    scales: {

                        [valueAxis]: {

                            beginAtZero: true,

                            grid: {

                                color: '#e2e8f0'

                            },

                            border: {

                                display: false

                            },

                            ticks: {

                                precision: 0,

                                color: '#475569'

                            },

                            title: {

                                display: true,

                                text: 'Number of Scholarships',

                                color: '#475569',

                                font: {

                                    weight: 'bold'

                                }

                            }

                        },

                        [categoryAxis]: {

                            grid: {

                                display: false

                            },

                            border: {

                                display: false

                            },

                            ticks: {

                                color: '#475569',

                                autoSkip: false,

                                font: {

                                    size: 11

                                },

                                maxRotation: horizontal ? 0 : 45,

                                minRotation: 0

                            }

                        }

                    }

                }

            });

        }
    );

})();
</script>

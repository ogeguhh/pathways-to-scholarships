<?php
$chartDefinitions = [
    'states' => [
        'title' => 'Scholarships by State',
        'description' => 'State/local scholarships across all states.',
        'horizontal' => true
    ],
    'awards' => [
        'title' => 'Award Amount Distribution',
        'description' => 'Scholarships grouped by known listed award amount.',
        'horizontal' => false
    ],
    'deadlines' => [
        'title' => 'Application Deadlines by Month',
        'description' => 'Known deadlines grouped by month across all years.',
        'horizontal' => false
    ],
    'categories' => [
        'title' => 'Scholarships by Category',
        'description' => 'A scholarship may belong to multiple categories.',
        'horizontal' => true
    ],
    'fields' => [
        'title' => 'Scholarships by Field of Study',
        'description' => 'A scholarship may support multiple fields of study.',
        'horizontal' => true
    ],
    'levels' => [
        'title' => 'Middle School vs. High School',
        'description' => 'Scholarships grouped by recorded school-level eligibility.',
        'horizontal' => false
    ],
    'themes' => [
        'title' => 'National Scholarships by Theme',
        'description' => 'Includes national scholarships awaiting theme assignment.',
        'horizontal' => true
    ]
];
?>

<section class="mb-5">
    <h2 class="h3 mb-4">Scholarship Visualizations</h2>

    <div class="row g-4">
        <?php foreach ($chartDefinitions as $key => $definition): ?>

            <?php
            $data = $statistics['charts'][$key];
            $height = $definition['horizontal']
                ? max(300, count($data['labels']) * 26 + 70)
                : 320;
            ?>

            <div class="<?= $key === 'states'
                ? 'col-12' : 'col-12 col-xl-6' ?>">

                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h3 class="h5">
                            <?= e($definition['title']) ?>
                        </h3>

                        <p class="small text-muted">
                            <?= e($definition['description']) ?>
                        </p>

                        <?php if (array_sum($data['counts']) === 0): ?>
                            <p class="text-muted">
                                No matching scholarship data available.
                            </p>
                        <?php else: ?>
                            <div style="position:relative;height:<?= (int) $height ?>px;">
                                <canvas
                                    id="scholarshipChart_<?= e($key) ?>"
                                    role="img"
                                    aria-label="<?= e($definition['title']) ?>">
                                </canvas>
                            </div>
                        <?php endif; ?>

                        <!-- Accessible alternative to the canvas chart. -->
                        <details class="mt-3">
                            <summary>View chart data</summary>

                            <div class="table-responsive mt-2">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th scope="col">Group</th>
                                            <th scope="col">Scholarships</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($data['labels'] as $i => $label): ?>
                                            <tr>
                                                <td><?= e($label) ?></td>
                                                <td><?= (int) $data['counts'][$i] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js"></script>

<script>
(() => {
    const statistics = <?= json_encode(
        $statistics['charts'],
        JSON_HEX_TAG | JSON_HEX_AMP |
        JSON_HEX_APOS | JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE
    ) ?>;

    const definitions = <?= json_encode(
        $chartDefinitions,
        JSON_HEX_TAG | JSON_HEX_AMP |
        JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    // Data tables remain available if the CDN cannot load.
    if (typeof Chart === 'undefined') {
        return;
    }

    const colors = [
        '#0d6efd',
        '#198754',
        '#6f42c1',
        '#0e7490',
        '#b45309',
        '#495057',
        '#2563eb'
    ];

    Object.entries(definitions).forEach(([key, definition], index) => {
        const canvas = document.getElementById(
            'scholarshipChart_' + key
        );

        if (!canvas) return;

        const horizontal = definition.horizontal;
        const valueAxis = horizontal ? 'x' : 'y';

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: statistics[key].labels,
                datasets: [{
                    label: 'Scholarships',
                    data: statistics[key].counts,
                    backgroundColor: colors[index % colors.length],
                    borderRadius: 3
                }]
            },
            options: {
                indexAxis: horizontal ? 'y' : 'x',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    [valueAxis]: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    });
})();
</script>

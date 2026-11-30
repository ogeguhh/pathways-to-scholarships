<?php
$stats = $statistics['summary'];

$factCards = [
    'Active Scholarships' =>
        number_format((int) $stats['total_active']),

    'National Scholarships' =>
        number_format((int) $stats['national_count']),

    'State/Local Scholarships' =>
        number_format((int) $stats['state_count']),

    'Total Known Award Dollars' =>
        '$' . number_format(
            (float) $stats['total_award_dollars'], 2
        ),

    'States Covered' =>
        number_format((int) $stats['states_covered']),

    'Open to Middle School Students' =>
        number_format((int) $stats['middle_school_count'])
];
?>

<section class="mb-5">
    <h2 class="h4 mb-3">Scholarship Statistics</h2>

    <div class="row g-3">
        <?php foreach ($factCards as $label => $value): ?>
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h3 class="h6"><?= e($label) ?></h3>
                        <p class="fs-3 fw-semibold mb-0 text-break">
                            <?= e($value) ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <p class="small text-muted mt-3">
        Award totals represent the sum of known listed award
        amounts, using the lower amount for award ranges.
        They do not represent guaranteed funding or total
        available awards across all recipients.
        Amounts are known for
        <?= (int) $stats['known_awards'] ?> of
        <?= (int) $stats['total_active'] ?> active scholarships.
        Active records may include expired opportunities.
    </p>
</section>

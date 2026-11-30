<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/csv_export.php';

$cases = [
    [null, ''],
    ['Plain text', 'Plain text'],
    ['=1+1', "'=1+1"],
    ['+SUM(A1:A2)', "'+SUM(A1:A2)"],
    ['-1+1', "'-1+1"],
    ['@SUM(A1:A2)', "'@SUM(A1:A2)"],
    [" \t=1+1", "' \t=1+1"],
];

foreach ($cases as [$input, $expected]) {
    $actual = csvSafeCell($input);

    if ($actual !== $expected) {
        throw new RuntimeException(
            'CSV export escaping failed for ' . var_export($input, true)
        );
    }
}

echo "CSV export escaping tests passed.\n";

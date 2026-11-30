<?php
declare(strict_types=1);

function csvSafeCell(mixed $value): string
{
    if ($value === null) {
        return '';
    }

    $text = (string) $value;

    if (preg_match('/^\s*[=+\-@]/u', $text) === 1) {
        return "'" . $text;
    }

    return $text;
}

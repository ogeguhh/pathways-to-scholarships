<?php

declare(strict_types=1);

// Pathways to Scholarships
// Iteration 8: Related Interest Matching

/**
 * Normalize field names for comparison.
 */
function normalizeInterest(string $value): string
{
    $value = mb_strtolower(trim($value), 'UTF-8');

    $value = preg_replace(
        '/[^\p{L}\p{N}]+/u',
        ' ',
        $value
    ) ?? '';

    return trim($value);
}

/**
 * Identify related academic and career subjects.
 */
function interestGroups(string $value): array
{
    $value = normalizeInterest($value);

    $groups = [
        'computer_science' => [
            'computer science',
            'computer sciences',
            'computer information technology',
            'information technology',
            'computer programming',
            'software development',
            'software engineering',
            'cybersecurity',
            'cyber security',
            'computing',
            'informatics',
            'information systems',
            'it'
        ],

        'engineering' => [
            'engineering',
            'engineers'
        ],

        'technology' => [
            'technology',
            'technologies'
        ],

        'science' => [
            'science',
            'sciences',
            'biology',
            'chemistry',
            'physics',
            'astronomy',
            'biochemistry'
        ],

        'mathematics' => [
            'mathematics',
            'math',
            'statistics'
        ],

        'humanities' => [
            'humanities',
            'philosophy',
            'literature',
            'literatures',
            'foreign languages',
            'history',
            'linguistics'
        ],

        'social_sciences' => [
            'social science',
            'social sciences',
            'sociology',
            'psychology',
            'political science',
            'anthropology'
        ],

        'arts' => [
            'arts',
            'fine art',
            'fine arts',
            'visual arts',
            'music',
            'theatre',
            'theater',
            'dance',
            'graphic design'
        ],

        'business' => [
            'business',
            'management',
            'marketing',
            'entrepreneurship',
            'accounting',
            'finance'
        ],

        'education' => [
            'education',
            'teaching',
            'teacher'
        ],

        'healthcare' => [
            'healthcare',
            'health care',
            'health sciences',
            'medicine',
            'medical',
            'nursing',
            'dentistry',
            'pharmacy',
            'public health'
        ],

        'agriculture' => [
            'agriculture',
            'agricultural',
            'agronomy',
            'farming',
            'forestry'
        ],

        'law' => [
            'law',
            'legal studies',
            'pre law'
        ],

        'communications' => [
            'communication',
            'communications',
            'journalism',
            'media studies',
            'public relations'
        ]
    ];

    $matchedGroups = [];

    foreach ($groups as $group => $terms) {

        foreach ($terms as $term) {

            $pattern = '/\b' .
                preg_quote($term, '/') .
                '\b/u';

            if (preg_match($pattern, $value)) {

                $matchedGroups[] = $group;
                break;
            }
        }
    }

    // Recognize STEM as a broad academic category.
    if (preg_match('/\bstem\b/u', $value)) {

        $matchedGroups = array_merge(
            $matchedGroups,
            [
                'computer_science',
                'engineering',
                'technology',
                'science',
                'mathematics'
            ]
        );
    }

    return array_values(
        array_unique($matchedGroups)
    );
}

/**
 * Exclude unrestricted fields from interest-specific matching.
 */
function isGeneralInterest(string $value): bool
{
    $value = normalizeInterest($value);

    return in_array(
        $value,
        [
            '',
            'any',
            'any field',
            'any fields',
            'all fields',
            'all academic fields',
            'all majors',
            'any major',
            'any discipline',
            'any not stated',
            'not specified',
            'not stated',
            'unknown',
            'general',
            'unrestricted',
            'n a'
        ],
        true
    );
}

/**
 * Determine whether two fields are related.
 */
function interestsAreRelated(
    string $selectedInterest,
    string $scholarshipField
): bool {

    $selected = normalizeInterest($selectedInterest);
    $field = normalizeInterest($scholarshipField);

    if (
        isGeneralInterest($selected) ||
        isGeneralInterest($field)
    ) {
        return false;
    }

    // Exact normalized match.
    if ($selected === $field) {
        return true;
    }

    // Recognize a selected subject inside a combined field.
    $pattern = '/\b' .
        preg_quote($selected, '/') .
        '\b/u';

    if (preg_match($pattern, $field)) {
        return true;
    }

    // Avoid treating STEM as an exact specialization.
    $selectedGroups = interestGroups($selected);
    $fieldGroups = interestGroups($field);

    return !empty(
        array_intersect(
            $selectedGroups,
            $fieldGroups
        )
    );
}

/**
 * Return the student's interests related to a scholarship.
 * Each selected interest is counted only once.
 */
function findRelatedInterests(
    array $selectedInterests,
    array $scholarshipFields
): array {

    $matched = [];

    foreach ($selectedInterests as $interest) {

        foreach ($scholarshipFields as $field) {

            if (
                interestsAreRelated(
                    (string) $interest,
                    (string) $field
                )
            ) {

                $matched[] = $interest;
                break;
            }
        }
    }

    return array_values(
        array_unique($matched)
    );
}
<?php
declare(strict_types=1);

// Official national theme assignments.
// Each theme has two assigned students.
function importStudentAssignments(): array
{
    $groups = [
        'STEM general (math, physics, chemistry, biology)' =>
            ['Aluri_Krishna', 'Lee_Chengjeng'],
        'Computer science, data science, and IT' =>
            ['Amba_Advaith', 'Lee_Julia'],
        'Engineering' =>
            ['Anderson_William', 'Lee_Eunhee'],
        'Health, nursing, and pre-med' =>
            ['Bhagatwala_Anay', 'Magangi_Wyclliffe'],
        'Education and teaching' =>
            ['Brooks_Jaibrien', 'Mohamed_Fadumo'],
        'Business, finance, and accounting' =>
            ['Burra_Meghana', 'Mohamed_Ubah'],
        'Arts, music, and design' =>
            ['Cass_Eden', 'Mohamed_Abubakar'],
        'Writing, journalism, and communications' =>
            ['Cook_Lucas', 'Moua_Mai'],
        'Humanities and social sciences' =>
            ['Crawford_Evan', 'Muse_Mohamed'],
        'Environment, agriculture, and natural resources' =>
            ['Crider_Colten', 'Nguyen_Vincent'],
        'Law, public service, and government' =>
            ['Ederer_Hans', 'Nowak_Jakub'],
        'Skilled trades and technical programs' =>
            ['Guntupalli_Vishwak', 'Nyameino_Sam'],
        'First-generation college students' =>
            ['Habbu_Aneesh', 'Ogega_Bryan'],
        'Women-focused' =>
            ['Haji-Said_Yahya', 'Osman_Ismail'],
        'Hispanic/Latino heritage' =>
            ['Halberg_Doyle', 'Rathikindi_Prateek'],
        'Black/African American heritage' =>
            ['Hassan_Khalid', 'Rezai_Rahima'],
        'Asian American and Pacific Islander heritage' =>
            ['Hirsi_Abdirahman', 'Senica_Elian'],
        'Native American and Indigenous' =>
            ['Hussein_Hassan', 'Shrestha_Prayan'],
        'LGBTQ+ students' =>
            ['Ibrahim_Mahdi', 'Sinha_Sidharth'],
        'Military, veterans, and military families' =>
            ['Ivaturi_Agastya', 'Tan_Bui'],
        'Community college, transfer, graduate, and adult/returning students' =>
            ['Jasthi_Siva', 'Kone_Cheick'],
        'Students with disabilities' =>
            ['Jigre_Abdurahman', 'Thakkar_Prisha'],
        'Foster youth and independent students' =>
            ['Jones_Julien', 'Tony-Uduhirinwa_Sophie'],
        'Rural and small-town students' =>
            ['Kadiyala_Arjun', 'Turner_Melanie'],
        'Community service and volunteering' =>
            ['Kandula_Vasavi', 'Velick_Michael'],
        'Leadership and civic engagement' =>
            ['Kirby_Noah', 'Welzant_Kayla'],
        'Corporate-sponsored programs' =>
            ['Kollu_Rishik', 'White_Mohammed'],
        'Professional associations' =>
            ['Kondisetti_Haasini', 'Wolde_Amen'],
        'Religious and faith-based' =>
            ['Kondisetti_Nandini', 'Young_Fuchee'],
    ];

    $assignments = [];

    foreach ($groups as $theme => $students) {
        foreach ($students as $student) {
            $assignments[$student] = $theme;
        }
    }

    return $assignments;
}

// Recognize Last_First, First Last, and Last First.
// Unknown names remain null rather than being guessed.
function importCanonicalStudent(?string $student): ?string
{
    $normalize = static function (string $value): string {
        return strtolower(trim(
            preg_replace('/[\s_]+/', ' ', $value)
        ));
    };

    $input = $normalize($student ?? '');

    foreach (importStudentAssignments() as $name => $theme) {
        [$last, $first] = explode('_', $name, 2);

        if ($input === $normalize($name) ||
            $input === $normalize($first . ' ' . $last)) {
            return $name;
        }
    }

    return null;
}

// Return the official theme for a recognized student.
function importAssignedNationalTheme(?string $student): ?string
{
    $canonical = importCanonicalStudent($student);

    return importStudentAssignments()[$canonical ?? ''] ?? null;
}

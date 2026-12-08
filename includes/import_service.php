<?php
declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/import_theme_assignments.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/import_reader.php';
require_once __DIR__ . '/import_validator.php';

/*
 * Pathways to Scholarships
 * Import Staging and Commit Service
 * Includes standardized classification normalization.
 */

function importStudentFromFilename(string $filename): ?string
{
    $base = pathinfo(basename($filename), PATHINFO_FILENAME);

    if (preg_match('/^([A-Za-z-]+)_([A-Za-z-]+)/', $base, $matches)) {
        return importCanonicalStudent($matches[1] . '_' . $matches[2]);
    }

    return null;
}

function findExistingScholarship(
    PDO $pdo,
    string $url,
    string $name
): ?int {
    $stmt = $pdo->prepare(
        'SELECT scholarship_id
         FROM scholarships
         WHERE BINARY normalized_url = BINARY :url
           AND BINARY LOWER(TRIM(scholarship_name)) =
               BINARY LOWER(TRIM(:name))
           AND status = :status
         LIMIT 1'
    );

    $stmt->execute([
        ':url' => $url,
        ':name' => $name,
        ':status' => 'active'
    ]);

    $id = $stmt->fetchColumn();

    return $id === false ? null : (int) $id;
}

function stageScholarshipCSV(
    string $filePath,
    string $originalFilename
): int {
    $rows = readScholarshipCSV($filePath);
    $pdo = getDBConnection();

    $pdo->beginTransaction();

    try {
        $student = importStudentFromFilename($originalFilename);

        $batchStmt = $pdo->prepare(
            'INSERT INTO import_batches
             (file_name, contributing_student, batch_status,
              total_rows, uploaded_by)
             VALUES (:file_name, :student, :status,
                     :total_rows, :uploaded_by)'
        );

        $batchStmt->execute([
            ':file_name' => basename($originalFilename),
            ':student' => $student,
            ':status' => 'staged',
            ':total_rows' => count($rows),
            ':uploaded_by' => current_user_id()
        ]);

        $batchId = (int) $pdo->lastInsertId();

        $seenKeys = [];
        $seenUrls = [];

        // Detect matching official URLs in existing scholarships.
        $existingUrlStmt = $pdo->prepare(
            'SELECT scholarship_id
             FROM scholarships
             WHERE BINARY normalized_url = BINARY :url
               AND status = :status
             LIMIT 1'
        );

        // Detect matching URLs across pending import batches.
        $stagedUrlStmt = $pdo->prepare(
            'SELECT sr.staging_row_id
             FROM import_staging_rows sr
             JOIN import_batches ib
               ON ib.import_batch_id = sr.import_batch_id
             WHERE BINARY JSON_UNQUOTE(
                 JSON_EXTRACT(sr.cleaned_data, "$.normalized_url")
             ) = BINARY :url
               AND ib.batch_status IN ("staged", "validated")
               AND sr.validation_status IN ("Ready", "Warning")
             LIMIT 1'
        );

        $stagedDuplicateStmt = $pdo->prepare(
            'SELECT sr.staging_row_id
             FROM import_staging_rows sr
             JOIN import_batches ib
               ON ib.import_batch_id = sr.import_batch_id
             WHERE BINARY JSON_UNQUOTE(
                 JSON_EXTRACT(sr.cleaned_data, "$.normalized_url")
             ) = BINARY :url
               AND BINARY LOWER(TRIM(JSON_UNQUOTE(
                   JSON_EXTRACT(
                       sr.cleaned_data,
                       \'$."Scholarship name"\'
                   )
               ))) = BINARY LOWER(TRIM(:name))
               AND ib.batch_status IN ("staged", "validated")
               AND sr.validation_status IN ("Ready", "Warning")
             LIMIT 1'
        );

        $rowStmt = $pdo->prepare(
            'INSERT INTO import_staging_rows
             (import_batch_id, `row_number`, raw_data,
              cleaned_data, validation_status,
              validation_message, duplicate_scholarship_id)
             VALUES
             (:batch_id, :row_number, :raw_data,
              :cleaned_data, :status, :message, :duplicate_id)'
        );

        $counts = [
            'Ready' => 0,
            'Warning' => 0,
            'Duplicate' => 0,
            'Error' => 0
        ];

        foreach ($rows as $row) {
            $result = validateScholarshipRow($row['data']);

            $cleaned = $result['cleaned_data'];
            $status = $result['status'];
            $message = $result['message'];
            $duplicateId = null;

            $rawStudent = trim((string) (
                $row['data']['Contributing student'] ?? ''
            ));

            $rowStudent = $rawStudent !== ''
                ? importCanonicalStudent($rawStudent)
                : $student;

            $cleaned['contributing_student'] = $rowStudent;

            if (
                $rowStudent === null &&
                in_array($status, ['Ready', 'Warning'], true)
            ) {
                $status = 'Warning';

                $message = trim(
                    $message . ' Contributing student unknown.'
                );
            }

            $url = $cleaned['normalized_url'];
            $name = $cleaned['Scholarship name'];

            $duplicateKey = json_encode([
                $url,
                mb_strtolower(trim($name), 'UTF-8')
            ], JSON_THROW_ON_ERROR);

            if ($url !== null && $status !== 'Error') {
                $duplicateId = findExistingScholarship(
                    $pdo,
                    $url,
                    $name
                );

                $stagedDuplicateStmt->execute([
                    ':url' => $url,
                    ':name' => $name
                ]);

                $stagedId = $stagedDuplicateStmt->fetchColumn();

                if (
                    isset($seenKeys[$duplicateKey]) ||
                    $duplicateId !== null ||
                    $stagedId !== false
                ) {
                    $status = 'Duplicate';

                    $message = trim(
                        $message .
                        ' Duplicate official URL and scholarship name.'
                    );
                }

                // Flag shared URLs even when scholarship names differ.
                if ($status !== 'Duplicate') {
                    $existingUrlStmt->execute([
                        ':url' => $url,
                        ':status' => 'active'
                    ]);

                    $existingUrlId =
                        $existingUrlStmt->fetchColumn();

                    $stagedUrlStmt->execute([
                        ':url' => $url
                    ]);

                    $stagedUrlId =
                        $stagedUrlStmt->fetchColumn();

                    if (
                        isset($seenUrls[$url]) ||
                        $existingUrlId !== false ||
                        $stagedUrlId !== false
                    ) {
                        $status = 'Warning';

                        $message = trim(
                            $message .
                            ' Duplicate official URL with a different scholarship name. ' .
                            'Verify that this is a separate award before committing.'
                        );
                    }
                }

                $seenKeys[$duplicateKey] = true;
                $seenUrls[$url] = true;
            }

            $rowStmt->execute([
                ':batch_id' => $batchId,
                ':row_number' => $row['row_number'],

                ':raw_data' => json_encode(
                    $row['data'],
                    JSON_THROW_ON_ERROR |
                    JSON_INVALID_UTF8_SUBSTITUTE
                ),

                ':cleaned_data' => json_encode(
                    $cleaned,
                    JSON_THROW_ON_ERROR |
                    JSON_INVALID_UTF8_SUBSTITUTE
                ),

                ':status' => $status,
                ':message' => $message,
                ':duplicate_id' => $duplicateId
            ]);

            $counts[$status]++;
        }

        $updateStmt = $pdo->prepare(
            'UPDATE import_batches
             SET batch_status = :status,
                 ready_rows = :ready,
                 warning_rows = :warning,
                 duplicate_rows = :duplicates,
                 error_rows = :errors
             WHERE import_batch_id = :batch_id'
        );

        $updateStmt->execute([
            ':status' => 'validated',
            ':ready' => $counts['Ready'],
            ':warning' => $counts['Warning'],
            ':duplicates' => $counts['Duplicate'],
            ':errors' => $counts['Error'],
            ':batch_id' => $batchId
        ]);

        $pdo->commit();

        return $batchId;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

function importSchoolLevel(string $value): ?string
{
    $text = strtolower(cleanImportText($value));

    if (str_contains($text, 'both')) {
        return 'Both';
    }

    if (
        str_contains($text, 'middle') &&
        str_contains($text, 'high')
    ) {
        return 'Both';
    }

    if (str_contains($text, 'middle')) {
        return 'Middle School';
    }

    if (str_contains($text, 'high')) {
        return 'High School';
    }

    return null;
}

function commitScholarshipBatch(int $batchId): int
{
    $pdo = getDBConnection();
    $pdo->beginTransaction();

    try {
        $batchStmt = $pdo->prepare(
            'SELECT batch_status, contributing_student
             FROM import_batches
             WHERE import_batch_id = ?
             FOR UPDATE'
        );

        $batchStmt->execute([$batchId]);
        $batch = $batchStmt->fetch();

        if (!$batch || $batch['batch_status'] !== 'validated') {
            throw new RuntimeException(
                'This batch is not ready to commit.'
            );
        }

        $rowStmt = $pdo->prepare(
            'SELECT cleaned_data
             FROM import_staging_rows
             WHERE import_batch_id = ?
               AND validation_status IN ("Ready", "Warning")
             ORDER BY `row_number`'
        );

        $rowStmt->execute([$batchId]);
        $rows = $rowStmt->fetchAll();

        $providerTypeStmt = $pdo->prepare(
            'SELECT provider_type_id
             FROM provider_types
             WHERE type_name = ?
             LIMIT 1'
        );

        $providerStmt = $pdo->prepare(
            'SELECT provider_id
             FROM providers
             WHERE provider_name = ?
               AND provider_type_id = ?
             LIMIT 1'
        );

        $insertProviderStmt = $pdo->prepare(
            'INSERT INTO providers
             (provider_name, provider_type_id)
             VALUES (?, ?)'
        );

        $stateStmt = $pdo->prepare(
            'SELECT state_id
             FROM states
             WHERE state_code = ?'
        );

        $insertStmt = $pdo->prepare(
            'INSERT INTO scholarships (
                provider_id,
                state_id,
                import_batch_id,
                scholarship_name,
                official_url,
                normalized_url,
                discovery_source,
                national_or_state_local,
                school_level,
                award_amount_min,
                award_amount_max,
                theme_id,
                number_of_awards,
                minimum_gpa,
                application_method,
                application_open_date,
                application_deadline,
                renewable,
                maximum_potential_value,
                residency_requirement,
                financial_need_required,
                essay_required,
                recommendation_required,
                transcript_test_required,
                community_service_required,
                leadership_required,
                other_eligibility,
                verification_date,
                notes,
                contributing_student,
                created_by,
                updated_by
             ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?, ?
             )'
        );

        $gradeStmt = $pdo->prepare(
            'INSERT INTO scholarship_grades
             (scholarship_id, grade_id)
             SELECT ?, grade_id
             FROM grade_levels
             WHERE grade_number = ?'
        );

        $categoryLinkStmt = $pdo->prepare(
            'INSERT IGNORE INTO scholarship_categories
             (scholarship_id, category_id)
             VALUES (?, ?)'
        );

        $fieldLinkStmt = $pdo->prepare(
            'INSERT IGNORE INTO scholarship_fields
             (scholarship_id, field_id)
             VALUES (?, ?)'
        );

        $committed = 0;

        foreach ($rows as $row) {
            $data = json_decode(
                $row['cleaned_data'],
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $rowStudent = array_key_exists(
                'contributing_student',
                $data
            )
                ? $data['contributing_student']
                : importCanonicalStudent(
                    $batch['contributing_student'] ?? null
                );

            $themeId = null;

            if (($data['classification'] ?? '') === 'National') {
                $assignedTheme = importAssignedNationalTheme(
                    $rowStudent
                );

                $themeId = importNationalThemeId(
                    $pdo,
                    $assignedTheme
                );
            }

            $url = $data['normalized_url'];

            if (
                findExistingScholarship(
                    $pdo,
                    $url,
                    $data['Scholarship name']
                ) !== null
            ) {
                throw new RuntimeException(
                    'A matching scholarship URL and name already exist. Revalidate this batch.'
                );
            }

            $providerName =
                $data['Scholarship provider/organization'];

            $providerTypeName =
                $data['Provider type'] ?: 'Other';

            $providerTypeStmt->execute([$providerTypeName]);
            $providerTypeId = $providerTypeStmt->fetchColumn();

            if ($providerTypeId === false) {
                $providerTypeStmt->execute(['Other']);
                $providerTypeId = $providerTypeStmt->fetchColumn();
            }

            if ($providerTypeId === false) {
                throw new RuntimeException(
                    'Provider type could not be resolved.'
                );
            }

            $providerStmt->execute([
                $providerName,
                $providerTypeId
            ]);

            $providerId = $providerStmt->fetchColumn();

            if ($providerId === false) {
                $insertProviderStmt->execute([
                    $providerName,
                    $providerTypeId
                ]);

                $providerId = $pdo->lastInsertId();
            }

            $stateCode = $data['state_code'];

            if ($data['classification'] === 'National') {
                $stateCode = 'NA';
            }

            $stateId = null;

            if ($stateCode !== null) {
                $stateStmt->execute([$stateCode]);

                $result = $stateStmt->fetchColumn();

                $stateId = $result === false
                    ? null
                    : (int) $result;
            }

            $award = $data['Award amount_numeric'];

            $schoolLevel = importSchoolLevel(
                $data['Middle school / high school / both']
            );

            $insertStmt->execute([
                $providerId,
                $stateId,
                $batchId,
                $data['Scholarship name'],
                $data['Official scholarship URL'],
                $url,
                $data['Discovery source'],
                $data['classification'] ?? 'State/Local',
                $schoolLevel,
                $award,
                $award,
                $themeId,

                importNumberOfAwards(
                    $data['Number of awards (if known)']
                ),

                importMinimumGpa(
                    $data['Minimum GPA (if any)']
                ),

                importApplicationMethod(
                    $data['Application method']
                ),

                $data['Application open date (if known)_date'],
                $data['Application deadline_date'],
                $data['Renewable (Yes/No/Unknown)_normalized'],
                $data['Maximum potential value_numeric'],
                $data['Residency requirement'],
                $data['Financial need required (Yes/No/Unknown)_normalized'],
                $data['Essay required_normalized'],
                $data['Recommendation required_normalized'],
                $data['Transcript/test score required_normalized'],
                $data['Community service requirement_normalized'],
                $data['Leadership requirement_normalized'],
                $data['Other major eligibility requirements'],
                $data['Verification date_date'],

                importPreservedNotes($data),

                $rowStudent,
                current_user_id(),
                current_user_id()
            ]);

            $scholarshipId = (int) $pdo->lastInsertId();

            foreach ($data['grades'] as $grade) {
                $gradeStmt->execute([
                    $scholarshipId,
                    $grade
                ]);
            }

            // Normalize and link scholarship categories.
            $categories = importNormalizedReferences(
                'categories',
                (string) ($data['Scholarship category'] ?? '')
            );

            foreach ($categories as $categoryName) {
                $categoryId = importReferenceId(
                    $pdo,
                    'categories',
                    $categoryName
                );

                if ($categoryId !== null) {
                    $categoryLinkStmt->execute([
                        $scholarshipId,
                        $categoryId
                    ]);
                }
            }

            // Normalize and link fields of study.
            $fields = importNormalizedReferences(
                'fields_of_study',
                (string) ($data['Field/area of interest'] ?? '')
            );

            foreach ($fields as $fieldName) {
                $fieldId = importReferenceId(
                    $pdo,
                    'fields_of_study',
                    $fieldName
                );

                if ($fieldId !== null) {
                    $fieldLinkStmt->execute([
                        $scholarshipId,
                        $fieldId
                    ]);
                }
            }

            $committed++;
        }

        $updateStmt = $pdo->prepare(
            'UPDATE import_batches
             SET batch_status = "committed",
                 committed_at = NOW()
             WHERE import_batch_id = ?'
        );

        $updateStmt->execute([$batchId]);

        $auditStmt = $pdo->prepare(
            'INSERT INTO audit_log
             (user_id, action, entity_type, entity_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );

        $auditStmt->execute([
            current_user_id(),
            'import',
            'import_batch',
            $batchId,

            json_encode([
                'import_batch_id' => $batchId,
                'scholarships_imported' => $committed
            ], JSON_THROW_ON_ERROR)
        ]);

        $pdo->commit();

        return $committed;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

function rollbackScholarshipBatch(int $batchId): int
{
    $pdo = getDBConnection();
    $pdo->beginTransaction();

    try {
        $batchStmt = $pdo->prepare(
            'SELECT batch_status
             FROM import_batches
             WHERE import_batch_id = ?
             FOR UPDATE'
        );

        $batchStmt->execute([$batchId]);
        $batch = $batchStmt->fetch();

        if (!$batch || $batch['batch_status'] !== 'committed') {
            throw new RuntimeException(
                'Only committed batches can be rolled back.'
            );
        }

        $idsStmt = $pdo->prepare(
            'SELECT scholarship_id
             FROM scholarships
             WHERE import_batch_id = ?
             FOR UPDATE'
        );

        $idsStmt->execute([$batchId]);

        $scholarshipIds = array_map(
            'intval',
            $idsStmt->fetchAll(PDO::FETCH_COLUMN)
        );

        foreach ([
            'scholarship_grades',
            'scholarship_categories',
            'scholarship_fields',
            'saved_scholarships'
        ] as $table) {
            $stmt = $pdo->prepare(
                "DELETE FROM {$table}
                 WHERE scholarship_id = ?"
            );

            foreach ($scholarshipIds as $id) {
                $stmt->execute([$id]);
            }
        }

        $deleteStmt = $pdo->prepare(
            'DELETE FROM scholarships
             WHERE import_batch_id = ?'
        );

        $deleteStmt->execute([$batchId]);

        $deletedCount = $deleteStmt->rowCount();

        $updateStmt = $pdo->prepare(
            'UPDATE import_batches
             SET batch_status = "rolled_back",
                 rolled_back_at = NOW()
             WHERE import_batch_id = ?'
        );

        $updateStmt->execute([$batchId]);

        $auditStmt = $pdo->prepare(
            'INSERT INTO audit_log
             (user_id, action, entity_type, entity_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );

        $auditStmt->execute([
            current_user_id(),
            'rollback',
            'import_batch',
            $batchId,

            json_encode([
                'import_batch_id' => $batchId,
                'scholarships_removed' => $deletedCount
            ], JSON_THROW_ON_ERROR)
        ]);

        $pdo->commit();

        return $deletedCount;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

/*
 * Preserve original spreadsheet information.
 */

function importPreservedNotes(array $data): string
{
    $notes = cleanImportText($data['Notes'] ?? '');
    $additional = [];

    foreach ([
        'Award amount' => 'Award amount_numeric',
        'Maximum potential value' => 'Maximum potential value_numeric',
        'Application open date (if known)' =>
            'Application open date (if known)_date',
        'Application deadline' => 'Application deadline_date'
    ] as $originalField => $normalizedField) {

        $original = cleanImportText(
            $data[$originalField] ?? ''
        );

        $normalized = $data[$normalizedField] ?? null;

        if ($original !== '' && $normalized === null) {
            $additional[] = $originalField . ': ' . $original;
        }
    }

    foreach ([
        'Scholarship category' => 'categories',
        'Field/area of interest' => 'fields_of_study'
    ] as $originalField => $table) {

        $original = cleanImportText(
            $data[$originalField] ?? ''
        );

        if ($original === '') {
            continue;
        }

        $normalized = importNormalizedReferences(
            $table,
            $original
        );

        if (
            importReferenceValues($original) !== $normalized
        ) {
            $additional[] = $originalField . ': ' . $original;
        }
    }

    $applicationMethod = cleanImportText(
        $data['Application method'] ?? ''
    );

    if (
        $applicationMethod !== '' &&
        $applicationMethod !==
            importApplicationMethod($applicationMethod)
    ) {
        $additional[] =
            'Application method: ' . $applicationMethod;
    }

    if ($additional !== []) {
        $notes .= ($notes !== '' ? "\n\n" : '')
            . "Original spreadsheet values:\n"
            . implode("\n", $additional);
    }

    return $notes;
}

function importNumberOfAwards(mixed $value): ?int
{
    $text = cleanImportText($value);

    if ($text === '') {
        return null;
    }

    $number = str_replace(',', '', $text);

    if (!ctype_digit($number)) {
        return null;
    }

    $result = filter_var(
        $number,
        FILTER_VALIDATE_INT
    );

    return $result === false ? null : $result;
}

function importMinimumGpa(mixed $value): ?float
{
    $text = cleanImportText($value);

    if ($text === '' || !is_numeric($text)) {
        return null;
    }

    $gpa = (float) $text;

    if ($gpa < 0 || $gpa > 4.0) {
        return null;
    }

    return $gpa;
}

function importApplicationMethod(mixed $value): ?string
{
    $text = strtolower(cleanImportText($value));

    if ($text === '') {
        return null;
    }

    if (
        str_contains($text, 'online') ||
        str_contains($text, 'website') ||
        str_contains($text, 'portal')
    ) {
        return 'Online Form';
    }

    if (str_contains($text, 'email')) {
        return 'Email';
    }

    if (
        str_contains($text, 'mail') ||
        str_contains($text, 'postal')
    ) {
        return 'Mail';
    }

    return 'Other';
}

/*
 * Standardized reference mappings.
 *
 * Known classifications map to the existing reference labels.
 * Compound classifications may map to multiple labels.
 * Unknown classifications are preserved rather than guessed.
 */

function importReferenceAliases(string $table): array
{
    static $maps = null;

    if ($maps === null) {
        $maps = [
            'categories' => [],
            'fields_of_study' => []
        ];

        $categoryGroups = [
            'Merit-Based' => [
                'merit',
                'academic merit',
                'academic achievement',
                'academic / merit-based',
                'merit-based / academic',
                'character / integrity / academic merit',
                'talent / merit / competition'
            ],

            'Need-Based' => [
                'need based',
                'financial need',
                'need-based state grant'
            ],

            'Merit-Based|Need-Based' => [
                'need-based / merit-based',
                'merit / need',
                'need / merit',
                'need/merit',
                'need-based, merit',
                'academic achievement / need',
                'merit / financial need',
                'financial need / academic merit',
                'merit + need-based (academic enrichment and advising)'
            ],

            'Merit-Based|Leadership' => [
                'merit / leadership',
                'merit & leadership'
            ],

            'Merit-Based|Need-Based|Leadership' => [
                'academic merit / financial need / leadership'
            ],

            'Merit-Based|STEM|Community Service' => [
                'academic merit / stem / community service'
            ],

            'Merit-Based|Need-Based|STEM' => [
                'need-based, merit, stem'
            ],

            'Merit-Based|STEM' => [
                'stem, merit',
                'stem / academic merit'
            ],

            'Need-Based|STEM' => [
                'need-based, stem'
            ],

            'Merit-Based|Need-Based|Community Service' => [
                'need-based, merit, community service'
            ],

            'Need-Based|Leadership' => [
                'need-based / leadership'
            ],

            'Leadership|Community Service' => [
                'leadership / community service'
            ],

            'Arts' => [
                'arts (fine arts)',
                'art / design',
                'arts, music, and design',
                'arts-leaning, any field'
            ],

            'Athletics' => [
                'athletic/interest-based (swimming)',
                'athletics / academic'
            ],

            'Leadership' => [
                'leadership / student voice',
                'academic / community leadership',
                'passion / leadership'
            ],

            'Education' => [
                'education and teaching'
            ],

            'Need-Based|First-generation college students' => [
                'need-based, first-generation'
            ],

            'Merit-Based|Need-Based|First-generation college students' => [
                'need-based, first-generation, merit'
            ],

            'Need-Based|Career and Technical Education' => [
                'need-based, career and technical'
            ],

            'Merit-Based|Faith-based' => [
                'faith-based, merit'
            ],

            'Essay and Contest' => [
                'essay-based',
                'essay/contest',
                'essay contest',
                'essay contest / academic',
                'based on essay and foreign language/cultural enrichment'
            ],

            'Local Community' => [
                'local community scholarship',
                'local community scholarship (4-h / community involvement)',
                'local community scholarship (bemidji area)',
                'community / general',
                'local chapter scholarships (multiple awards)',
                'local residents'
            ],

            'Foster and Adoptive Youth' => [
                'foster/kinship/adoptive youth',
                'foster youth - flexible educational support'
            ],

            'Foster and Adoptive Youth|Need-Based' => [
                'foster youth - need and support (mentoring + aid)',
                'need-based (adopted/foster care to guardianship)',
                'need-based gap funding (foster care)'
            ],

            'Foster and Adoptive Youth|Career and Technical Education' => [
                'foster youth - trade/vocational'
            ],

            'Career and Technical Education' => [
                'career-focused (construction and remodeling trades)',
                'career-focused (construction trades)',
                'skilled trades',
                'ffa / agriculture / career and technical education'
            ],

            'Sweepstakes' => [
                'sweepstakes / college planning'
            ],

            'STEM|Arts' => [
                'steam'
            ],

            'Industry and Career-Specific' => [
                'academic / career-specific',
                'agriculture / career-specific',
                'business / public policy',
                'career-focused (agriculture)',
                'career-focused (civil service)',
                'career-focused (engineering, trades, technology)',
                'career-focused (healthcare, agriculture, finance)',
                'career-focused (transportation workforce)',
                'industry-affiliated (food industry)',
                'nursing'
            ],

            'Industry and Career-Specific|Diversity and Identity' => [
                'career-focused (transportation; women)',
                'diversity / career-specific'
            ],

            'Industry and Career-Specific|Merit-Based' => [
                'career-specific / merit'
            ],

            'Civic engagement|Leadership' => [
                'civic / youth leadership'
            ],

            'Community Service|Essay and Contest' => [
                'community service, essay/contest'
            ],

            'Diversity and Identity' => [
                'diversity / lgbtq+',
                'heritage or identity',
                'identity-based',
                'lgbtq+',
                'lgbtq+ / ally'
            ],

            'Education and Postsecondary Access' => [
                'dual enrollment',
                'last-dollar / access',
                'last-dollar tuition scholarship (state program)',
                'need to be atteding select college',
                'postsecondary education',
                'state grant / scholarship'
            ],

            'STEM' => [
                'engineering',
                'technology',
                'stem / academic'
            ],

            'Essay and Contest|Civic engagement' => [
                'essay / civic engagement'
            ],

            'Faith-based|Diversity and Identity|Need-Based' => [
                'faith-based, heritage or identity, need-based'
            ],

            'Leadership|Community Service|Diversity and Identity' => [
                'leadership / community service / minority'
            ],

            'STEM|Diversity and Identity' => [
                'memorial / stem (female students)',
                'stem / diversity'
            ],

            'Merit-Based|Family and Membership Affiliation' => [
                'merit / family affiliation'
            ],

            'Merit-Based|Need-Based|Diversity and Identity' => [
                'merit-based / need-based / minority',
                'need-based / merit-based / minority'
            ],

            'Need-Based|Diversity and Identity' => [
                'need-based / asian heritage',
                'need-based grant (students of color)'
            ],

            'Need-Based|Overcoming Adversity' => [
                'need-based / overcoming adversity'
            ],

            'Unknown' => [
                'none'
            ],

            'Family and Membership Affiliation' => [
                'other (affiliation)',
                'union member dependent / academic'
            ],

            'Other' => [
                'other (drawing)'
            ]
        ];

        $fieldGroups = [
            'General / Any Field' => [
                'any',
                'general',
                'general / any',
                'all academic fields',
                'all fields',
                'any / undecided',
                'general (any major)',
                'general academic study'
            ],

            'Education' => [
                'education / teaching',
                'teaching and education',
                'education / first generation'
            ],

            'Healthcare' => [
                'healthcare & medicine',
                'healthcare-related fields',
                'allied health sciences'
            ],

            'Skilled Trades' => [
                'construction trades',
                'construction and related trades',
                'skilled trades / technical',
                'skilled trades / technical professions',
                'skilled trades and technical',
                'skilled trades (vocational-technical, trade school or two-year college)',
                'technical, vocational or trade study',
                'career and technical education',
                'any (cte)',
                'trade/certificate programs'
            ],

            'Engineering' => [
                'engineering (toyota scholarships)'
            ],

            'Engineering|Technology' => [
                'engineering technology'
            ],

            'Computer Science' => [
                'artificial intelligence'
            ],

            'Engineering|Computer Science|Technology|Science|Mathematics' => [
                'engineering, computer science and it, science (general), math'
            ],

            'Science|Mathematics|Engineering|Computer Science|Technology|Business' => [
                'science (general), math, engineering, computer science and it, business and finance'
            ],

            'Science|Engineering|Technology' => [
                'science, engineering, technology'
            ],

            'STEM|Science|Technology|Engineering|Mathematics' => [
                'science, technology, engineering, math',
                'science, technology, engineering, mathematics'
            ],

            'STEM|Science|Technology|Engineering|Mathematics|Arts' => [
                'science, technology, engineering, arts and mathematics'
            ],

            'STEM|Technology' => [
                'stem / technology'
            ],

            'Science' => [
                'physical science',
                'scientific research'
            ],

            'Arts' => [
                'fine arts (other art-related majors considered)',
                'fine arts, music, theatre, design',
                'visual arts',
                'visual arts (photography; painting/drawing/mixed media/digital art)',
                'instrumental music',
                'instrumental or vocal music',
                'music, dance',
                'music, visual art, dance, drama',
                'theatre performance',
                'theatre technology and design'
            ],

            'Business' => [
                'business & finance (retail)',
                'business (retail)',
                'business (school-based enterprise)',
                'entrepreneurship / business',
                'business, marketing, entrepreneurship, finance, hospitality'
            ],

            'Business|Skilled Trades' => [
                'business, career and technical education'
            ],

            'Business|Technology' => [
                'business, technology and career education'
            ],

            'Aerospace|STEM|Science' => [
                'aerospace, stem, astronomy'
            ],

            'Agriculture' => [
                'agriculture / forestry / natural resources',
                'agriculture, commercial fishing, forest products industries'
            ],

            'Agriculture|Education|Business' => [
                'agriculture, agricultural education, agri-related business'
            ],

            'Arts|Education' => [
                'arts education',
                'music instruction'
            ],

            'Communications and Journalism' => [
                'broadcast journalism / communications',
                'communication / public speaking',
                'professional communication',
                'public speaking / communications',
                'writing, journalism, and communications'
            ],

            'Finance and Accounting' => [
                'accounting / finance and accounting'
            ],

            'Business|Finance and Accounting|Social Sciences' => [
                'business, finance, economics, public policy'
            ],

            'Entrepreneurship|Finance and Accounting|Hospitality|Business' => [
                'entrepreneurship, finance, hospitality, management, marketing'
            ],

            'Business|Finance and Accounting|Hospitality' => [
                'marketing, finance, hospitality, business',
                'marketing, finance, hospitality, management'
            ],

            'Real estate-related studies' => [
                'property management / multifamily housing'
            ],

            'Nursing|Healthcare|Agriculture|Finance and Accounting' => [
                'nursing/direct-care healthcare, agriculture, finance'
            ],

            'Humanities' => [
                'foreign languages and literatures'
            ],

            'Humanities|Communications and Journalism' => [
                'writing / humanities'
            ],

            'Arts|Humanities' => [
                'music, art, theatre, language arts'
            ],

            'STEM|Science|Technology|Engineering|Mathematics|Arts|Humanities' => [
                'science, technology, engineering, mathematics, literature, music, philosophy, outside the box'
            ],

            'STEM|Healthcare' => [
                'stemm programs'
            ],

            'Transportation|Engineering|Mathematics|Social Sciences' => [
                'transportation (civil engineering, planning, math, geography, economics, public policy)'
            ],

            'Athletics' => [
                'swimming, diving, synchronized swimming'
            ],

            'Leadership' => [
                'student government / leadership',
                'leadership / service',
                'leadership / social impact',
                'leadership, community service'
            ]
        ];

        foreach ([
            'categories' => $categoryGroups,
            'fields_of_study' => $fieldGroups
        ] as $referenceTable => $groups) {

            foreach ($groups as $targets => $aliases) {
                $targetValues = explode('|', $targets);

                foreach ($aliases as $alias) {
                    $key = importReferenceKey($alias);

                    $maps[$referenceTable][$key] =
                        $targetValues;
                }
            }
        }
    }

    if (!isset($maps[$table])) {
        throw new InvalidArgumentException(
            'Unsupported reference table.'
        );
    }

    return $maps[$table];
}

/*
 * Normalize capitalization, whitespace, and dash variations
 * before comparing classification aliases.
 */

function importReferenceKey(string $value): string
{
    $value = cleanImportText($value);

    $value = str_replace(
        ['–', '—', '−', '‑'],
        '-',
        $value
    );

    $value = preg_replace(
        '/\s*\/\s*/u',
        '/',
        $value
    ) ?? $value;

    $value = preg_replace(
        '/\s*,\s*/u',
        ', ',
        $value
    ) ?? $value;

    return mb_strtolower(
        trim($value),
        'UTF-8'
    );
}

/*
 * Expand compound classifications into standardized values.
 */

function importNormalizedReferences(
    string $table,
    string $value
): array {
    $aliases = importReferenceAliases($table);
    $values = [];

    foreach (importReferenceValues($value) as $part) {
        $key = importReferenceKey($part);

        $mappedValues = $aliases[$key] ?? [$part];

        foreach ($mappedValues as $mappedValue) {
            $mappedValue = cleanImportText($mappedValue);

            if ($mappedValue === '') {
                continue;
            }

            $normalizedKey = importReferenceKey(
                $mappedValue
            );

            $values[$normalizedKey] = $mappedValue;
        }
    }

    return array_values($values);
}

/*
 * Resolve a reference ID using an allowlisted table.
 */

function importReferenceId(
    PDO $pdo,
    string $table,
    string $value
): ?int {
    $value = cleanImportText($value);

    if ($value === '') {
        return null;
    }

    $tables = [
        'categories' => [
            'category_id',
            'category_name'
        ],

        'fields_of_study' => [
            'field_id',
            'field_name'
        ]
    ];

    if (!isset($tables[$table])) {
        throw new InvalidArgumentException(
            'Unsupported reference table.'
        );
    }

    // Preserve compatibility with existing single-value callers.
    $aliases = importReferenceAliases($table);
    $key = importReferenceKey($value);

    if (isset($aliases[$key])) {
        $mappedValues = $aliases[$key];

        if (count($mappedValues) === 1) {
            $value = $mappedValues[0];
        } else {
            throw new InvalidArgumentException(
                'Compound reference values must be normalized before resolving IDs.'
            );
        }
    }

    [$idColumn, $nameColumn] = $tables[$table];

    if (mb_strlen($value, 'UTF-8') > 150) {
        throw new RuntimeException(
            'Reference value exceeds 150 characters.'
        );
    }

    $select = $pdo->prepare(
        "SELECT {$idColumn}
         FROM {$table}
         WHERE {$nameColumn} = ?
         LIMIT 1"
    );

    $select->execute([$value]);

    $existingId = $select->fetchColumn();

    if ($existingId !== false) {
        return (int) $existingId;
    }

    // Preserve genuinely new classifications.
    $insert = $pdo->prepare(
        "INSERT INTO {$table} ({$nameColumn})
         VALUES (?)"
    );

    $insert->execute([$value]);

    return (int) $pdo->lastInsertId();
}

/*
 * Split reference values only at semicolons outside
 * parentheses so descriptive classifications remain intact.
 */

function importReferenceValues(string $value): array
{
    $parts = [];
    $current = '';
    $depth = 0;

    $length = strlen($value);

    for ($i = 0; $i < $length; $i++) {
        $character = $value[$i];

        if ($character === '(') {
            $depth++;
        } elseif ($character === ')') {
            $depth = max(0, $depth - 1);
        }

        if ($character === ';' && $depth === 0) {
            $parts[] = $current;
            $current = '';
        } else {
            $current .= $character;
        }
    }

    $parts[] = $current;

    $values = [];

    foreach ($parts as $part) {
        $part = cleanImportText($part);

        if ($part !== '') {
            $values[] = $part;
        }
    }

    return array_values(array_unique($values));
}

/*
 * Resolve national themes from seeded reference data.
 */

function importNationalThemeId(
    PDO $pdo,
    ?string $themeName
): ?int {
    $themeName = cleanImportText($themeName);

    if ($themeName === '') {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT theme_id
         FROM national_themes
         WHERE theme_name = ?
         LIMIT 1'
    );

    $stmt->execute([$themeName]);

    $themeId = $stmt->fetchColumn();

    if ($themeId === false) {
        throw new RuntimeException(
            'National scholarship theme was not found.'
        );
    }

    return (int) $themeId;
}
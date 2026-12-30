<?php
declare(strict_types=1);

/**
 * Protected Syllabus Mutation Endpoint (Unified Single & Multi-Subject Atomic Persistence)
 * Enforces session auth, CSRF validation, deterministic course/authority/duration verification,
 * duplicate resolution, strict PDF validation & atomic JSON persistence.
 */

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/repository-functions.php';
require_once dirname(__DIR__, 2) . '/sync/sync-service.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    nd_admin_json_exit(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

$isAjax = (stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false);
$auth = $isAjax ? nd_require_admin_json() : nd_require_admin();

$returnTo = basename((string) ($_POST['return_to'] ?? 'dashboard.php'));
if (!in_array($returnTo, ['bca-syllabus.php', 'bca-repository.php', 'nursing-syllabus.php', 'syllabus.php', 'documents.php', 'dashboard.php'], true)) {
    $returnTo = 'dashboard.php';
}

function nd_syl_respond(bool $ok, string $message, string $returnTo, bool $isAjax, int $status = 200, array $extra = []): void
{
    if ($isAjax) {
        nd_admin_json_exit($status, array_merge(['ok' => $ok, 'message' => $message], $extra));
    }
    nd_admin_flash_set($ok ? 'success' : 'error', $message);
    header('Location: ' . nd_admin_url($returnTo));
    exit;
}

if (!nd_admin_verify_csrf((string) ($_POST['csrf_token'] ?? ''))) {
    nd_syl_respond(false, 'Security verification failed (CSRF). Please refresh and try again.', $returnTo, $isAjax, 403);
}

$action = trim((string) ($_POST['action'] ?? ''));

if ($action === 'save_syllabus' || $action === 'save_bca' || $action === 'save_nursing') {
    $editId = trim((string) ($_POST['id'] ?? ''));
    $expectedUpdatedAt = trim((string) ($_POST['expected_updated_at'] ?? ''));
    $title = trim((string) ($_POST['syllabus_title'] ?? ''));
    $academicSession = trim((string) ($_POST['academic_year'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $status = ((string) ($_POST['status'] ?? 'draft')) === 'published' ? 'published' : 'draft';
    $duplicateMode = trim((string) ($_POST['duplicate_mode'] ?? 'ask'));
    if (!in_array($duplicateMode, ['ask', 'update_existing', 'save_revision', 'skip'], true)) {
        $duplicateMode = 'ask';
    }

    if ($action === 'save_bca') {
        $departmentInput = trim((string) ($_POST['department'] ?? 'BCA'));
        $courseInput = trim((string) ($_POST['course'] ?? 'bca'));
        $periodInput = trim((string) ($_POST['semester'] ?? $_POST['year_semester'] ?? ''));
    } elseif ($action === 'save_nursing') {
        $departmentInput = trim((string) ($_POST['department'] ?? 'Nursing'));
        $courseInput = trim((string) ($_POST['course'] ?? ''));
        $periodInput = trim((string) ($_POST['year_semester'] ?? $_POST['semester'] ?? ''));
    } else {
        $departmentInput = trim((string) ($_POST['department'] ?? ''));
        $courseInput = trim((string) ($_POST['course'] ?? ''));
        $periodInput = trim((string) ($_POST['year_semester'] ?? $_POST['semester'] ?? ''));
    }

    $courseCheck = validateCourseSelection($departmentInput, $courseInput);
    if (!$courseCheck['ok']) {
        nd_syl_respond(false, (string) $courseCheck['error'], $returnTo, $isAjax, 422);
    }

    $courseMeta = $courseCheck['course'];
    $department = (string) $courseMeta['department'];
    $canonicalCourseId = (string) $courseMeta['course_id'];
    nd_require_permission('manage_syllabus', $department, $isAjax, $returnTo);

    // Collect target periods (supports single year_semester OR BCA multiple semesters[])
    $multiSemesters = [];
    if ($editId === '' && $department === 'BCA' && isset($_POST['semesters']) && is_array($_POST['semesters'])) {
        foreach ($_POST['semesters'] as $rawSem) {
            $sChk = validateAcademicYear($canonicalCourseId, trim((string) $rawSem), false);
            if (!$sChk['ok']) {
                nd_syl_respond(false, (string) $sChk['error'], $returnTo, $isAjax, 422);
            }
            $multiSemesters[$sChk['period_key']] = $sChk['period_label'];
        }
    }

    if ($periodInput === '' && !empty($multiSemesters)) {
        $periodKey = (string) array_key_first($multiSemesters);
        $periodLabel = (string) $multiSemesters[$periodKey];
    } else {
        $periodCheck = validateAcademicYear($canonicalCourseId, $periodInput, false);
        if (!$periodCheck['ok']) {
            nd_syl_respond(false, (string) $periodCheck['error'], $returnTo, $isAjax, 422);
        }
        $periodKey = (string) $periodCheck['period_key'];
        $periodLabel = (string) $periodCheck['period_label'];
    }

    // Parse optional multi-PDF batch metadata
    $rawBatchMeta = trim((string) ($_POST['batch_meta_json'] ?? ''));
    $batchMeta = [];
    if ($rawBatchMeta !== '') {
        $decodedBatch = json_decode($rawBatchMeta, true);
        if (is_array($decodedBatch)) {
            $batchMeta = $decodedBatch;
        }
    }

    // Collect uploaded PDFs cleanly (supports pdf_files[] multiple OR legacy single pdf_file)
    $multiUploadedList = nd_normalize_files_array($_FILES['pdf_files'] ?? null);
    if (empty($multiUploadedList) && isset($_FILES['pdf_file']) && (int) ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $multiUploadedList = [$_FILES['pdf_file']];
    }

    $isMultiFileBatch = ($editId === '' && count($multiUploadedList) > 1);

    if (!$isMultiFileBatch && ($title === '' || mb_strlen($title, 'UTF-8') > 160)) {
        nd_syl_respond(false, 'Please enter a valid syllabus title (max 160 characters).', $returnTo, $isAjax, 422);
    }
    $existingSavedSession = null;
    if ($editId !== '') {
        $existingDocForYear = nd_syllabus_find($editId);
        if ($existingDocForYear !== null) {
            $existingSavedSession = (string) ($existingDocForYear['academic_year'] ?? '');
        }
    }
    $yearCheck = nd_validate_academic_session($academicSession, $existingSavedSession);
    if (!$yearCheck['ok']) {
        nd_syl_respond(false, (string) ($yearCheck['error'] ?? 'Please select a valid Academic Year.'), $returnTo, $isAjax, 422);
    }
    $academicSession = (string) $yearCheck['academic_year'];
    if (mb_strlen($description, 'UTF-8') > 600) {
        nd_syl_respond(false, 'Description must be 600 characters or fewer.', $returnTo, $isAjax, 422);
    }

    $subjectName = '';
    $subjectCode = '';
    $specialization = '';
    if ($department === 'BCA') {
        $subjectName = trim((string) ($_POST['subject_name'] ?? ''));
        $subjectCode = trim((string) ($_POST['subject_code'] ?? ''));
        if (mb_strlen($subjectName, 'UTF-8') > 140 || mb_strlen($subjectCode, 'UTF-8') > 40) {
            nd_syl_respond(false, 'Subject name or code exceeds maximum length.', $returnTo, $isAjax, 422);
        }
    } else {
        $validSpecs = $courseMeta['specializations'] ?? [];
        if (!empty($validSpecs)) {
            $specialization = trim((string) ($_POST['specialization'] ?? ''));
            if ($specialization === '' || !array_key_exists($specialization, $validSpecs)) {
                $specialization = array_key_first($validSpecs) ?: '';
            }
        }
    }

    // Parse optional multi-subject / structured extraction payload cleanly
    $rawSubjectsJson = trim((string) ($_POST['subjects_json'] ?? ''));
    $rawMetaJson = trim((string) ($_POST['extraction_meta_json'] ?? ''));
    $extractionMeta = [];
    if ($rawMetaJson !== '') {
        $dm = json_decode($rawMetaJson, true);
        if (is_array($dm)) {
            $extractionMeta = $dm;
        }
    }

    $subjectsToSave = [];
    if ($rawSubjectsJson !== '') {
        $decodedSubs = json_decode($rawSubjectsJson, true);
        if (is_array($decodedSubs)) {
            foreach ($decodedSubs as $subItem) {
                if (!is_array($subItem) || (isset($subItem['selected']) && $subItem['selected'] === false)) {
                    continue;
                }
                $subjectsToSave[] = $subItem;
            }
        }
    }

    if (empty($subjectsToSave)) {
        $subjectsToSave[] = [
            'subject_name' => $subjectName,
            'subject_code' => $subjectCode,
        ];
    }

    // If editing an existing record, map back into that single record cleanly
    if ($editId !== '' && count($subjectsToSave) > 1) {
        $subjectsToSave = [$subjectsToSave[0]];
    }

    if ($editId === '' && empty($multiUploadedList)) {
        nd_syl_respond(false, 'Please upload a syllabus PDF file.', $returnTo, $isAjax, 422);
    }

    $uploadedBatchMetas = [];
    foreach ($multiUploadedList as $fItem) {
        $up = nd_upload_pdf($fItem, $department === 'Nursing' ? 'nursing' : 'bca');
        if (!$up['ok']) {
            foreach ($uploadedBatchMetas as $prevUp) {
                nd_upload_delete_relative($prevUp['relative_path']);
            }
            nd_syl_respond(false, (string) ($up['error'] ?? 'PDF upload failed.'), $returnTo, $isAjax, 422);
        }
        $uploadedBatchMetas[] = $up;
    }
    $uploadedMeta = $uploadedBatchMetas[0] ?? null;
    $isBatchOperation = ($editId === '' && (count($uploadedBatchMetas) > 1 || count($multiSemesters) > 1));

    // Pre-check duplicates cleanly unless admin resolved duplicate_mode
    $allowedCategories = nd_subject_categories();
    $allowedModes = nd_delivery_modes();
    $oldFileToDelete = null;
    $now = gmdate('c');

    $res = nd_storage_mutate('syllabus.json', static function (array &$store) use (
        $editId,
        $expectedUpdatedAt,
        $department,
        $canonicalCourseId,
        $courseMeta,
        $periodKey,
        $periodLabel,
        $multiSemesters,
        $batchMeta,
        $uploadedBatchMetas,
        $isBatchOperation,
        $specialization,
        $title,
        $academicSession,
        $description,
        $status,
        $subjectsToSave,
        $extractionMeta,
        $duplicateMode,
        $allowedCategories,
        $allowedModes,
        $uploadedMeta,
        $now,
        &$oldFileToDelete
    ): array {
        if (!isset($store['records']) || !is_array($store['records'])) {
            $store['records'] = [];
        }

        $baseTrusted = [
            'department' => $department,
            'course' => $department === 'BCA' ? 'BCA' : $canonicalCourseId,
            'course_id' => $canonicalCourseId,
            'course_code' => $courseMeta['course_code'],
            'course_name' => $courseMeta['course_name'],
            'course_display' => $courseMeta['display_name'],
            'duration' => $courseMeta['duration_label'],
            'authority_type' => $courseMeta['authority_type'],
            'authority_full' => $courseMeta['authority_full'],
            'authority_short' => $courseMeta['authority_short'],
            'authority_display' => $courseMeta['authority_display'],
            'semester' => $department === 'BCA' ? $periodKey : '',
            'year_semester' => $department === 'Nursing' ? $periodKey : '',
            'period_label' => $periodLabel,
            'specialization' => $specialization,
            'academic_year' => $academicSession,
            'description' => $description,
            'status' => $status,
            'updated_at' => $now,
        ];

        // Sanitizer helper for one subject payload
        $buildSubjectFields = static function (array $sub, bool $isMulti) use ($title, $allowedCategories, $allowedModes, $extractionMeta): array {
            $sCode = trim((string) ($sub['subject_code'] ?? ''));
            $sName = trim((string) ($sub['subject_name'] ?? ''));
            $sCat = trim((string) ($sub['subject_category'] ?? ''));
            if ($sCat !== '' && !isset($allowedCategories[$sCat])) {
                $sCat = 'Other';
            }
            $sMode = trim((string) ($sub['delivery_mode'] ?? ''));
            if ($sMode !== '' && !isset($allowedModes[$sMode])) {
                $sMode = 'Other';
            }

            $unitsOut = [];
            foreach ((array) ($sub['units'] ?? []) as $u) {
                if (!is_array($u)) {
                    continue;
                }
                $uTitle = trim((string) ($u['unit_title'] ?? ''));
                $uTopics = trim((string) ($u['topics'] ?? ''));
                if ($uTitle === '' && $uTopics === '') {
                    continue;
                }
                $unitsOut[] = [
                    'unit_number' => (string) ($u['unit_number'] ?? (count($unitsOut) + 1)),
                    'unit_title' => mb_substr($uTitle, 0, 140, 'UTF-8'),
                    'topics' => mb_substr($uTopics, 0, 1800, 'UTF-8'),
                    'teaching_hours' => mb_substr(trim((string) ($u['teaching_hours'] ?? '')), 0, 40, 'UTF-8'),
                    'weightage' => mb_substr(trim((string) ($u['weightage'] ?? '')), 0, 40, 'UTF-8'),
                    'page_number' => max(1, (int) ($u['page_number'] ?? 1)),
                ];
            }

            $outcomes = array_values(array_filter(array_map(static fn($x): string => trim((string) $x), (array) ($sub['learning_outcomes'] ?? []))));
            $refs = array_values(array_filter(array_map(static fn($x): string => trim((string) $x), (array) ($sub['reference_books'] ?? []))));

            $recTitle = $title;
            if ($isMulti && $sName !== '') {
                $recTitle = ($sCode !== '' ? ($sCode . ' — ') : '') . $sName;
            }

            return [
                'syllabus_title' => mb_substr($recTitle, 0, 160, 'UTF-8'),
                'subject_code' => mb_substr($sCode, 0, 50, 'UTF-8'),
                'subject_name' => mb_substr($sName, 0, 140, 'UTF-8'),
                'subject_category' => $sCat,
                'delivery_mode' => $sMode,
                'scheme' => mb_substr(trim((string) ($sub['scheme'] ?? ($extractionMeta['scheme'] ?? ''))), 0, 60, 'UTF-8'),
                'prerequisites' => mb_substr(trim((string) ($sub['prerequisites'] ?? '')), 0, 140, 'UTF-8'),
                'credits' => mb_substr(trim((string) ($sub['credits'] ?? '')), 0, 20, 'UTF-8'),
                'theory_credits' => mb_substr(trim((string) ($sub['theory_credits'] ?? '')), 0, 20, 'UTF-8'),
                'practical_credits' => mb_substr(trim((string) ($sub['practical_credits'] ?? '')), 0, 20, 'UTF-8'),
                'external_marks' => mb_substr(trim((string) ($sub['external_marks'] ?? '')), 0, 20, 'UTF-8'),
                'internal_marks' => mb_substr(trim((string) ($sub['internal_marks'] ?? '')), 0, 20, 'UTF-8'),
                'practical_marks' => mb_substr(trim((string) ($sub['practical_marks'] ?? '')), 0, 20, 'UTF-8'),
                'total_marks' => mb_substr(trim((string) ($sub['total_marks'] ?? '')), 0, 20, 'UTF-8'),
                'exam_duration' => mb_substr(trim((string) ($sub['exam_duration'] ?? '')), 0, 30, 'UTF-8'),
                'teaching_hours' => mb_substr(trim((string) ($sub['teaching_hours'] ?? '')), 0, 40, 'UTF-8'),
                'subject_description' => mb_substr(trim((string) ($sub['subject_description'] ?? '')), 0, 1200, 'UTF-8'),
                'description_is_generated_summary' => !empty($sub['description_is_generated_summary']),
                'learning_outcomes' => array_slice($outcomes, 0, 20),
                'units' => array_slice($unitsOut, 0, 20),
                'reference_books' => array_slice($refs, 0, 20),
                'page_start' => isset($sub['page_start']) ? max(1, (int) $sub['page_start']) : null,
                'page_end' => isset($sub['page_end']) ? max(1, (int) $sub['page_end']) : null,
                'curriculum_version' => mb_substr(trim((string) ($sub['curriculum_version'] ?? ($sub['scheme'] ?? ''))), 0, 40, 'UTF-8'),
                'extraction_meta' => [
                    'field_evidence' => is_array($sub['field_evidence'] ?? null) ? $sub['field_evidence'] : [],
                    'document_type' => (string) ($extractionMeta['document_type'] ?? ''),
                    'total_pages' => (int) ($extractionMeta['total_pages'] ?? 0),
                    'confirmed_by_admin' => true,
                ],
            ];
        };

        if ($editId !== '') {
            $foundIdx = null;
            foreach ($store['records'] as $idx => $rec) {
                if (($rec['id'] ?? '') === $editId) {
                    $foundIdx = $idx;
                    break;
                }
            }
            if ($foundIdx === null) {
                return ['ok' => false, 'error' => 'Syllabus record not found for update.'];
            }
            $existing = $store['records'][$foundIdx];
            if (
                $expectedUpdatedAt !== ''
                && !empty($existing['updated_at'])
                && strcmp((string) $existing['updated_at'], $expectedUpdatedAt) !== 0
            ) {
                return [
                    'ok' => false,
                    'status' => 409,
                    'error' => 'This syllabus was updated by another administrator while you were editing. Please reload and review the latest version before saving.',
                ];
            }
            $existingRel = (string) ($existing['relative_path'] ?? '');
            if ($uploadedMeta !== null && $existingRel !== '') {
                $refCount = 0;
                foreach ($store['records'] as $idx => $r) {
                    if ($idx !== $foundIdx && ($r['relative_path'] ?? '') === $existingRel) {
                        $refCount++;
                    }
                }
                if ($refCount === 0) {
                    $oldFileToDelete = $existingRel;
                }
            }
            $subjFields = $buildSubjectFields($subjectsToSave[0], false);
            $store['records'][$foundIdx] = array_merge($existing, $baseTrusted, $subjFields, [
                'original_filename' => $uploadedMeta ? $uploadedMeta['original_filename'] : ($existing['original_filename'] ?? ''),
                'stored_filename' => $uploadedMeta ? $uploadedMeta['stored_filename'] : ($existing['stored_filename'] ?? ''),
                'relative_path' => $uploadedMeta ? $uploadedMeta['relative_path'] : $existingRel,
                'file_size' => $uploadedMeta ? $uploadedMeta['file_size'] : ($existing['file_size'] ?? 0),
                'file_size_label' => $uploadedMeta ? $uploadedMeta['file_size_label'] : ($existing['file_size_label'] ?? ''),
            ]);
            return ['ok' => true, 'mode' => 'updated', 'count' => 1];
        }

        // Duplicate scan for newly saved subjects inside the atomic lock
        $findDupIdx = static function (array $recs, string $sCode, string $sName) use ($canonicalCourseId, $periodKey, $academicSession, $specialization): ?int {
            $normCode = strtoupper(preg_replace('/\s+/', ' ', trim($sCode)) ?? '');
            $normName = strtolower(preg_replace('/\s+/', ' ', trim($sName)) ?? '');
            if ($normCode === '' && $normName === '') {
                return null;
            }
            foreach ($recs as $idx => $r) {
                $rCourse = strtolower((string) ($r['course_id'] ?? $r['course'] ?? ''));
                $rPeriod = (string) (($r['department'] ?? '') === 'BCA' ? ($r['semester'] ?? '') : ($r['year_semester'] ?? ''));
                if ($rCourse !== strtolower($canonicalCourseId) || $rPeriod !== $periodKey) {
                    continue;
                }
                if (strtolower(trim((string) ($r['academic_year'] ?? ''))) !== strtolower($academicSession)) {
                    continue;
                }
                if ($specialization !== '' && strtolower(trim((string) ($r['specialization'] ?? ''))) !== strtolower($specialization)) {
                    continue;
                }
                $rCode = strtoupper(preg_replace('/\s+/', ' ', trim((string) ($r['subject_code'] ?? ''))) ?? '');
                $rName = strtolower(preg_replace('/\s+/', ' ', trim((string) ($r['subject_name'] ?? $r['syllabus_title'] ?? ''))) ?? '');
                if ($normCode !== '' && $rCode !== '' && $normCode === $rCode) {
                    return $idx;
                }
                if ($normCode === '' && $normName !== '' && $rName === $normName) {
                    return $idx;
                }
            }
            return null;
        };

        $isMulti = count($subjectsToSave) > 1;
        $savedCount = 0;

        // Batch Multi-PDF and/or Multi-Semester Upload Path
        if ($isBatchOperation) {
            foreach ($uploadedBatchMetas as $fIdx => $fileMeta) {
                $rowMeta = (isset($batchMeta[$fIdx]) && is_array($batchMeta[$fIdx])) ? $batchMeta[$fIdx] : [];
                $rowSemMode = trim((string) ($rowMeta['semester'] ?? ''));

                $targetPeriods = [];
                if ($rowSemMode === 'checked_multi' && !empty($multiSemesters)) {
                    $targetPeriods = $multiSemesters;
                } elseif ($rowSemMode !== '' && $rowSemMode !== 'checked_multi') {
                    $chk = validateAcademicYear($canonicalCourseId, $rowSemMode, false);
                    if ($chk['ok']) {
                        $targetPeriods[$chk['period_key']] = $chk['period_label'];
                    }
                }
                if (empty($targetPeriods)) {
                    $targetPeriods = !empty($multiSemesters) ? $multiSemesters : [$periodKey => $periodLabel];
                }

                $rowSubjName = mb_substr(trim((string) ($rowMeta['subject_name'] ?? '')), 0, 140, 'UTF-8');
                $rowSubjCode = mb_substr(trim((string) ($rowMeta['subject_code'] ?? '')), 0, 40, 'UTF-8');
                $rowBaseTitle = mb_substr(trim((string) ($rowMeta['syllabus_title'] ?? '')), 0, 160, 'UTF-8');

                foreach ($targetPeriods as $tKey => $tLabel) {
                    $computedTitle = $rowBaseTitle;
                    if ($computedTitle === '') {
                        if (count($uploadedBatchMetas) === 1 && $title !== '') {
                            $computedTitle = count($targetPeriods) > 1 ? ($title . ' (' . $tLabel . ')') : $title;
                        } else {
                            $baseFn = preg_replace('/[_\-]+/', ' ', pathinfo((string) $fileMeta['original_filename'], PATHINFO_FILENAME)) ?? '';
                            $cleanFn = trim(preg_replace('/\s+/', ' ', $baseFn) ?? '');
                            $computedTitle = $courseMeta['display_name'] . ' - ' . $tLabel . ($cleanFn !== '' ? (' (' . $cleanFn . ')') : '');
                        }
                    } elseif (count($targetPeriods) > 1 && stripos($computedTitle, $tLabel) === false) {
                        $computedTitle .= ' (' . $tLabel . ')';
                    }
                    $computedTitle = mb_substr($computedTitle, 0, 160, 'UTF-8');

                    $subSource = (!empty($subjectsToSave[0]) && count($uploadedBatchMetas) === 1) ? $subjectsToSave[0] : [];
                    $subjFields = $buildSubjectFields(array_merge($subSource, [
                        'subject_name' => $rowSubjName !== '' ? $rowSubjName : (string) ($subSource['subject_name'] ?? ''),
                        'subject_code' => $rowSubjCode !== '' ? $rowSubjCode : (string) ($subSource['subject_code'] ?? ''),
                    ]), false);
                    $subjFields['syllabus_title'] = $computedTitle;

                    $rowTrusted = array_merge($baseTrusted, [
                        'semester' => $department === 'BCA' ? $tKey : '',
                        'year_semester' => $department === 'Nursing' ? $tKey : '',
                        'period_label' => $tLabel,
                    ]);

                    $store['records'][] = array_merge([
                        'id' => nd_generate_id('syl'),
                        'uploaded_at' => $now,
                        'revision' => 1,
                    ], $rowTrusted, $subjFields, [
                        'original_filename' => $fileMeta['original_filename'],
                        'stored_filename' => $fileMeta['stored_filename'],
                        'relative_path' => $fileMeta['relative_path'],
                        'file_size' => $fileMeta['file_size'],
                        'file_size_label' => $fileMeta['file_size_label'],
                    ]);
                    $savedCount++;
                }
            }

            return ['ok' => true, 'mode' => 'created', 'count' => $savedCount];
        }

        foreach ($subjectsToSave as $subRaw) {
            $subjFields = $buildSubjectFields($subRaw, $isMulti);
            $dupIdx = $findDupIdx($store['records'], $subjFields['subject_code'], $subjFields['subject_name']);

            if ($dupIdx !== null) {
                if ($duplicateMode === 'ask') {
                    $dupTitle = (string) ($store['records'][$dupIdx]['syllabus_title'] ?? $subjFields['subject_name']);
                    return [
                        'ok' => false,
                        'status' => 409,
                        'error' => 'Duplicate syllabus detected for "' . $dupTitle . '" in ' . $courseMeta['display_name'] . ' (' . $periodLabel . ', ' . $academicSession . '). Use Edit, Save as New Revision, or Skip.',
                    ];
                }
                if ($duplicateMode === 'skip') {
                    continue;
                }
                if ($duplicateMode === 'update_existing') {
                    $prev = $store['records'][$dupIdx];
                    $store['records'][$dupIdx] = array_merge($prev, $baseTrusted, $subjFields, [
                        'original_filename' => $uploadedMeta['original_filename'],
                        'stored_filename' => $uploadedMeta['stored_filename'],
                        'relative_path' => $uploadedMeta['relative_path'],
                        'file_size' => $uploadedMeta['file_size'],
                        'file_size_label' => $uploadedMeta['file_size_label'],
                    ]);
                    $savedCount++;
                    continue;
                }
                if ($duplicateMode === 'save_revision') {
                    $rev = 2;
                    foreach ($store['records'] as $r) {
                        if (($r['subject_code'] ?? '') === $subjFields['subject_code'] && !empty($r['revision'])) {
                            $rev = max($rev, ((int) $r['revision']) + 1);
                        }
                    }
                    $subjFields['revision'] = $rev;
                    $subjFields['syllabus_title'] .= ' (Rev ' . $rev . ')';
                }
            }

            $store['records'][] = array_merge([
                'id' => nd_generate_id('syl'),
                'uploaded_at' => $now,
                'revision' => $subjFields['revision'] ?? 1,
            ], $baseTrusted, $subjFields, [
                'original_filename' => $uploadedMeta['original_filename'],
                'stored_filename' => $uploadedMeta['stored_filename'],
                'relative_path' => $uploadedMeta['relative_path'],
                'file_size' => $uploadedMeta['file_size'],
                'file_size_label' => $uploadedMeta['file_size_label'],
            ]);
            $savedCount++;
        }

        return ['ok' => true, 'mode' => 'created', 'count' => $savedCount];
    });

    if (!$res['ok']) {
        foreach ($uploadedBatchMetas as $uMeta) {
            nd_upload_delete_relative($uMeta['relative_path']);
        }
        nd_syl_respond(false, (string) ($res['error'] ?? 'Unable to save syllabus record.'), $returnTo, $isAjax, (int) ($res['status'] ?? 500));
    }

    if (($res['count'] ?? 0) === 0) {
        foreach ($uploadedBatchMetas as $uMeta) {
            nd_upload_delete_relative($uMeta['relative_path']);
        }
    }

    if ($oldFileToDelete !== null && $oldFileToDelete !== '') {
        nd_upload_delete_relative($oldFileToDelete);
    }

    $cnt = (int) ($res['count'] ?? 1);
    $msg = ($res['mode'] ?? '') === 'updated'
        ? 'Syllabus updated successfully (' . $courseMeta['display_name'] . ' — ' . $courseMeta['authority_short'] . ').'
        : ($cnt > 1
            ? $cnt . ' subjects saved & linked to PDF successfully (' . $courseMeta['display_name'] . ' — ' . $courseMeta['authority_short'] . ').'
            : ($cnt === 0
                ? 'Skipped duplicate syllabus subjects; no new records created.'
                : 'Syllabus saved successfully (' . $courseMeta['display_name'] . ' — ' . $courseMeta['authority_short'] . ').'));

    if ($department === 'BCA' && $returnTo === 'nursing-syllabus.php') {
        $returnTo = 'bca-syllabus.php';
    } elseif ($department === 'Nursing' && $returnTo === 'bca-syllabus.php') {
        $returnTo = 'nursing-syllabus.php';
    }

    nd_audit_log('syllabus_saved', 'syllabus', $courseMeta['display_name'] . ' — ' . $periodLabel, [
        'mode' => (string) ($res['mode'] ?? 'created'),
        'count' => $cnt,
        'department' => $department,
        'status' => $status,
    ]);
    $syncExtra = [];
    if ($department === 'BCA') {
        $syncOp = (($res['mode'] ?? '') === 'updated')
            ? ($uploadedMeta !== null ? 'REPLACE' : 'UPDATE')
            : ($uploadedMeta !== null ? 'UPLOAD' : 'CREATE');
        $syncInfo = nd_sync_on_module_change('bca', $syncOp, $editId, $title !== '' ? $title : ($courseMeta['display_name'] . ' — ' . $periodLabel));
        if (!empty($syncInfo['message'])) {
            $msg .= ' ' . $syncInfo['message'];
        }
        $syncExtra['sync'] = $syncInfo;
    } elseif ($department === 'Nursing') {
        $syncOp = (($res['mode'] ?? '') === 'updated')
            ? ($uploadedMeta !== null ? 'REPLACE' : 'UPDATE')
            : ($uploadedMeta !== null ? 'UPLOAD' : 'CREATE');
        $syncInfo = nd_sync_on_module_change('nursing', $syncOp, $editId, $title !== '' ? $title : ($courseMeta['display_name'] . ' — ' . $periodLabel));
        if (!empty($syncInfo['message'])) {
            $msg .= ' ' . $syncInfo['message'];
        }
        $syncExtra['sync'] = $syncInfo;
    }
    nd_syl_respond(true, $msg, $returnTo, $isAjax, 200, $syncExtra);
}

if ($action === 'toggle_publish') {
    $id = trim((string) ($_POST['id'] ?? ''));
    if ($id === '') {
        nd_syl_respond(false, 'Missing syllabus identifier.', $returnTo, $isAjax, 422);
    }
    $targetRec = nd_syllabus_find($id);
    if ($targetRec !== null) {
        nd_require_permission('manage_syllabus', (string) ($targetRec['department'] ?? ''), $isAjax, $returnTo);
    } else {
        nd_require_permission('manage_syllabus', null, $isAjax, $returnTo);
    }
    $newStatus = '';
    $res = nd_storage_mutate('syllabus.json', static function (array &$store) use ($id, &$newStatus): array {
        foreach ($store['records'] as &$rec) {
            if (($rec['id'] ?? '') === $id) {
                $newStatus = (($rec['status'] ?? '') === 'published') ? 'draft' : 'published';
                $rec['status'] = $newStatus;
                $rec['updated_at'] = gmdate('c');
                return ['ok' => true];
            }
        }
        return ['ok' => false, 'error' => 'Syllabus record not found.'];
    });
    if (!$res['ok']) {
        nd_syl_respond(false, (string) ($res['error'] ?? 'Failed to update publication status.'), $returnTo, $isAjax, 404);
    }
    nd_audit_log('syllabus_status_changed', 'syllabus', $id, ['status' => $newStatus]);
    $msg = $newStatus === 'published' ? 'Syllabus published successfully.' : 'Syllabus unpublished (hidden from public view).';
    $syncExtra = [];
    if ($targetRec !== null && ($targetRec['department'] ?? '') === 'BCA') {
        $syncInfo = nd_sync_on_module_change('bca', $newStatus === 'published' ? 'PUBLISH' : 'UNPUBLISH', $id, (string) ($targetRec['syllabus_title'] ?? $id));
        if (!empty($syncInfo['message'])) {
            $msg .= ' ' . $syncInfo['message'];
        }
        $syncExtra['sync'] = $syncInfo;
    } elseif ($targetRec !== null && ($targetRec['department'] ?? '') === 'Nursing') {
        $syncInfo = nd_sync_on_module_change('nursing', $newStatus === 'published' ? 'PUBLISH' : 'UNPUBLISH', $id, (string) ($targetRec['syllabus_title'] ?? $id));
        if (!empty($syncInfo['message'])) {
            $msg .= ' ' . $syncInfo['message'];
        }
        $syncExtra['sync'] = $syncInfo;
    }
    nd_syl_respond(true, $msg, $returnTo, $isAjax, 200, $syncExtra);
}

if ($action === 'delete') {
    $id = trim((string) ($_POST['id'] ?? ''));
    if ($id === '') {
        nd_syl_respond(false, 'Missing syllabus identifier.', $returnTo, $isAjax, 422);
    }
    $targetRec = nd_syllabus_find($id);
    if ($targetRec !== null) {
        nd_require_permission('manage_syllabus', (string) ($targetRec['department'] ?? ''), $isAjax, $returnTo);
    } else {
        nd_require_permission('manage_syllabus', null, $isAjax, $returnTo);
    }
    $removedFile = null;
    $res = nd_storage_mutate('syllabus.json', static function (array &$store) use ($id, &$removedFile): array {
        $kept = [];
        $found = false;
        $candidatePath = '';
        foreach ($store['records'] as $rec) {
            if (($rec['id'] ?? '') === $id) {
                $found = true;
                $candidatePath = (string) ($rec['relative_path'] ?? '');
                continue;
            }
            $kept[] = $rec;
        }
        if (!$found) {
            return ['ok' => false, 'error' => 'Syllabus record not found.'];
        }
        if ($candidatePath !== '') {
            $stillUsed = false;
            foreach ($kept as $other) {
                if (($other['relative_path'] ?? '') === $candidatePath) {
                    $stillUsed = true;
                    break;
                }
            }
            if (!$stillUsed) {
                $removedFile = $candidatePath;
            }
        }
        $store['records'] = $kept;
        return ['ok' => true];
    });
    if (!$res['ok']) {
        nd_syl_respond(false, (string) ($res['error'] ?? 'Unable to delete syllabus.'), $returnTo, $isAjax, 404);
    }
    if ($removedFile !== null && $removedFile !== '') {
        nd_upload_delete_relative($removedFile);
    }
    nd_audit_log('syllabus_deleted', 'syllabus', $id, ['status' => 'deleted']);
    $msg = 'Syllabus deleted permanently.';
    $syncExtra = [];
    if ($targetRec !== null && ($targetRec['department'] ?? '') === 'BCA') {
        $syncInfo = nd_sync_on_module_change('bca', 'DELETE', $id, (string) ($targetRec['syllabus_title'] ?? $id));
        if (!empty($syncInfo['message'])) {
            $msg .= ' ' . $syncInfo['message'];
        }
        $syncExtra['sync'] = $syncInfo;
    } elseif ($targetRec !== null && ($targetRec['department'] ?? '') === 'Nursing') {
        $syncInfo = nd_sync_on_module_change('nursing', 'DELETE', $id, (string) ($targetRec['syllabus_title'] ?? $id));
        if (!empty($syncInfo['message'])) {
            $msg .= ' ' . $syncInfo['message'];
        }
        $syncExtra['sync'] = $syncInfo;
    }
    nd_syl_respond(true, $msg, $returnTo, $isAjax, 200, $syncExtra);
}

nd_syl_respond(false, 'Unsupported syllabus operation.', $returnTo, $isAjax, 400);

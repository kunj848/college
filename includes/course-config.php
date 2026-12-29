<?php
declare(strict_types=1);

/**
 * N.D. Nakum Nursing & B.C.A. College
 * Centralized Course Master & Automatic Detection Engine
 * Single authoritative source of truth for Departments, Courses, Authorities,
 * Durations, Academic Years / Semesters, Validation & Published Syllabus Resolution.
 */

if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

/**
 * Returns the authoritative department list.
 */
function nd_course_departments(): array
{
    return [
        'BCA' => 'BCA',
        'Nursing' => 'Nursing',
    ];
}

/**
 * Canonical course master catalog indexed by canonical course_id / slug.
 */
function nd_course_master_catalog(): array
{
    return [
        'bca' => [
            'course_id' => 'bca',
            'course_code' => 'BCA',
            'department' => 'BCA',
            'course_name' => 'Bachelor of Computer Applications',
            'display_name' => 'BCA',
            'duration_label' => '3 Years',
            'duration_numeric' => 3,
            'authority_type' => 'University',
            'authority_full' => 'Maharaja Krishnakumarsinhji Bhavnagar University',
            'authority_short' => 'MKBU',
            'authority_display' => 'Maharaja Krishnakumarsinhji Bhavnagar University (MKBU)',
            'academic_structure' => 'Semester-wise',
            'period_field_label' => 'Semester',
            'periods' => [
                'sem-1' => 'Semester 1',
                'sem-2' => 'Semester 2',
                'sem-3' => 'Semester 3',
                'sem-4' => 'Semester 4',
                'sem-5' => 'Semester 5',
                'sem-6' => 'Semester 6',
            ],
            'legacy_periods' => [],
            'specializations' => [],
            'supports_subject_fields' => true,
            'frontend_route' => 'bca.php',
            'active' => true,
        ],
        'anm' => [
            'course_id' => 'anm',
            'course_code' => 'ANM',
            'department' => 'Nursing',
            'course_name' => 'Auxiliary Nurse Midwifery',
            'display_name' => 'ANM',
            'duration_label' => '2 Years',
            'duration_numeric' => 2,
            'authority_type' => 'Nursing Council',
            'authority_full' => 'Gujarat Nursing Council',
            'authority_short' => 'GNC',
            'authority_display' => 'Gujarat Nursing Council (GNC)',
            'academic_structure' => 'Year-wise',
            'period_field_label' => 'Academic Year',
            'periods' => [
                'First Year' => 'First Year',
                'Second Year' => 'Second Year',
            ],
            'legacy_periods' => [],
            'specializations' => [],
            'supports_subject_fields' => false,
            'frontend_route' => 'anm.php',
            'active' => true,
        ],
        'gnm' => [
            'course_id' => 'gnm',
            'course_code' => 'GNM',
            'department' => 'Nursing',
            'course_name' => 'General Nursing and Midwifery',
            'display_name' => 'GNM',
            'duration_label' => '3 Years',
            'duration_numeric' => 3,
            'authority_type' => 'Nursing Council',
            'authority_full' => 'Gujarat Nursing Council',
            'authority_short' => 'GNC',
            'authority_display' => 'Gujarat Nursing Council (GNC)',
            'academic_structure' => 'Year-wise',
            'period_field_label' => 'Academic Year',
            'periods' => [
                'First Year' => 'First Year',
                'Second Year' => 'Second Year',
                'Third Year' => 'Third Year',
            ],
            'legacy_periods' => [],
            'specializations' => [],
            'supports_subject_fields' => false,
            'frontend_route' => 'gnm.php',
            'active' => true,
        ],
        'pb-bsc-nursing' => [
            'course_id' => 'pb-bsc-nursing',
            'course_code' => 'PBBSC',
            'department' => 'Nursing',
            'course_name' => 'Post Basic Bachelor of Science in Nursing',
            'display_name' => 'P.B.B.Sc. Nursing',
            'duration_label' => '2 Years',
            'duration_numeric' => 2,
            'authority_type' => 'University',
            'authority_full' => 'Maharaja Krishnakumarsinhji Bhavnagar University',
            'authority_short' => 'MKBU',
            'authority_display' => 'Maharaja Krishnakumarsinhji Bhavnagar University (MKBU)',
            'academic_structure' => 'Year-wise',
            'period_field_label' => 'Academic Year',
            'periods' => [
                'First Year' => 'First Year',
                'Second Year' => 'Second Year',
            ],
            'legacy_periods' => [],
            'specializations' => [],
            'supports_subject_fields' => false,
            'frontend_route' => 'pb-bsc-nursing.php',
            'active' => true,
        ],
        'bsc-nursing' => [
            'course_id' => 'bsc-nursing',
            'course_code' => 'BSC',
            'department' => 'Nursing',
            'course_name' => 'Bachelor of Science in Nursing',
            'display_name' => 'B.Sc. Nursing',
            'duration_label' => '4 Years',
            'duration_numeric' => 4,
            'authority_type' => 'University',
            'authority_full' => 'Maharaja Krishnakumarsinhji Bhavnagar University',
            'authority_short' => 'MKBU',
            'authority_display' => 'Maharaja Krishnakumarsinhji Bhavnagar University (MKBU)',
            'academic_structure' => 'Year-wise',
            'period_field_label' => 'Academic Year',
            'periods' => [
                'First Year' => 'First Year',
                'Second Year' => 'Second Year',
                'Third Year' => 'Third Year',
                'Fourth Year' => 'Fourth Year',
            ],
            'legacy_periods' => [
                'Semester 1' => 'Semester 1',
                'Semester 2' => 'Semester 2',
                'Semester 3' => 'Semester 3',
                'Semester 4' => 'Semester 4',
                'Semester 5' => 'Semester 5',
                'Semester 6' => 'Semester 6',
                'Semester 7' => 'Semester 7',
                'Semester 8' => 'Semester 8',
            ],
            'specializations' => [],
            'supports_subject_fields' => false,
            'frontend_route' => 'bsc-nursing.php',
            'active' => true,
        ],
        'msc-nursing' => [
            'course_id' => 'msc-nursing',
            'course_code' => 'MSC',
            'department' => 'Nursing',
            'course_name' => 'Master of Science in Nursing',
            'display_name' => 'M.Sc. Nursing',
            'duration_label' => '2 Years',
            'duration_numeric' => 2,
            'authority_type' => 'University',
            'authority_full' => 'Maharaja Krishnakumarsinhji Bhavnagar University',
            'authority_short' => 'MKBU',
            'authority_display' => 'Maharaja Krishnakumarsinhji Bhavnagar University (MKBU)',
            'academic_structure' => 'Year-wise',
            'period_field_label' => 'Academic Year',
            'periods' => [
                'First Year' => 'First Year',
                'Second Year' => 'Second Year',
            ],
            'legacy_periods' => [],
            'specializations' => [
                'All / Core Postgraduate' => 'All / Core Postgraduate',
                'Medical-Surgical Nursing' => 'Medical-Surgical Nursing',
                'Child Health (Pediatric) Nursing' => 'Child Health (Pediatric) Nursing',
                'Mental Health (Psychiatric) Nursing' => 'Mental Health (Psychiatric) Nursing',
                'Community Health Nursing' => 'Community Health Nursing',
                'Obstetrics & Gynecological Nursing' => 'Obstetrics & Gynecological Nursing',
            ],
            'supports_subject_fields' => false,
            'frontend_route' => 'msc-nursing.php',
            'active' => true,
        ],
    ];
}

/**
 * Resolves a course key (course_id or course_code) to its canonical course_id.
 */
function nd_resolve_course_id(string $courseKey): ?string
{
    $clean = strtolower(trim($courseKey));
    if ($clean === '') {
        return null;
    }

    $catalog = nd_course_master_catalog();
    if (isset($catalog[$clean])) {
        return $clean;
    }

    $aliases = [
        'bca' => 'bca',
        'anm' => 'anm',
        'gnm' => 'gnm',
        'pbbsc' => 'pb-bsc-nursing',
        'pb-bsc' => 'pb-bsc-nursing',
        'p.b.b.sc. nursing' => 'pb-bsc-nursing',
        'pb-bsc-nursing' => 'pb-bsc-nursing',
        'bsc' => 'bsc-nursing',
        'b.sc. nursing' => 'bsc-nursing',
        'bsc-nursing' => 'bsc-nursing',
        'msc' => 'msc-nursing',
        'm.sc. nursing' => 'msc-nursing',
        'msc-nursing' => 'msc-nursing',
    ];

    if (isset($aliases[$clean]) && isset($catalog[$aliases[$clean]])) {
        return $aliases[$clean];
    }

    foreach ($catalog as $cid => $entry) {
        if (strtolower((string) ($entry['course_code'] ?? '')) === $clean) {
            return $cid;
        }
    }

    return null;
}

/**
 * Returns active courses belonging to a specific department (or all grouped).
 */
function getDepartmentCourses(?string $department = null): array
{
    $catalog = nd_course_master_catalog();
    $out = [];
    foreach ($catalog as $cid => $entry) {
        if (empty($entry['active'])) {
            continue;
        }
        if ($department !== null && $department !== '' && strcasecmp((string) ($entry['department'] ?? ''), $department) !== 0) {
            continue;
        }
        $out[$cid] = $entry;
    }
    return $out;
}

/**
 * Returns complete authoritative course metadata by course_id or course_code.
 */
function getCourseDetails(string $courseKey): ?array
{
    $cid = nd_resolve_course_id($courseKey);
    if ($cid === null) {
        return null;
    }
    $catalog = nd_course_master_catalog();
    return $catalog[$cid] ?? null;
}

/**
 * Returns duration label & numeric value for a course.
 */
function getCourseDuration(string $courseKey): ?array
{
    $course = getCourseDetails($courseKey);
    if ($course === null) {
        return null;
    }
    return [
        'label' => $course['duration_label'],
        'years' => (int) $course['duration_numeric'],
        'structure' => $course['academic_structure'],
    ];
}

/**
 * Returns university / nursing council authority mapping for a course.
 */
function getCourseAuthority(string $courseKey): ?array
{
    $course = getCourseDetails($courseKey);
    if ($course === null) {
        return null;
    }
    return [
        'type' => $course['authority_type'],
        'full_name' => $course['authority_full'],
        'short_name' => $course['authority_short'],
        'display' => $course['authority_display'],
    ];
}

/**
 * Returns selectable academic year options (for Year-wise Nursing courses) or period list.
 */
function getAcademicYears(string $courseKey): array
{
    $course = getCourseDetails($courseKey);
    if ($course === null || ($course['academic_structure'] ?? '') !== 'Year-wise') {
        return [];
    }
    return $course['periods'] ?? [];
}

/**
 * Returns semester options (for Semester-wise BCA program).
 */
function getAcademicSemesters(string $courseKey = 'bca'): array
{
    $course = getCourseDetails($courseKey);
    if ($course === null || ($course['academic_structure'] ?? '') !== 'Semester-wise') {
        return [];
    }
    return $course['periods'] ?? [];
}

/**
 * Detects current calendar year strictly using Asia/Kolkata server time.
 * Optional $overrideYear is used for automated date/rollover unit verification.
 */
function nd_current_academic_calendar_year(?int $overrideYear = null): int
{
    if ($overrideYear !== null && $overrideYear >= 2000 && $overrideYear <= 2100) {
        return $overrideYear;
    }
    $timezone = new DateTimeZone('Asia/Kolkata');
    return (int) (new DateTimeImmutable('now', $timezone))->format('Y');
}

/**
 * Generates exactly 3 consecutive academic years from the current calendar year (e.g. 2026-2027, 2027-2028, 2028-2029).
 */
function nd_dynamic_academic_years(?int $overrideYear = null): array
{
    $currentYear = nd_current_academic_calendar_year($overrideYear);
    $years = [];
    for ($i = 0; $i < 3; $i++) {
        $startYear = $currentYear + $i;
        $endYear = $startYear + 1;
        $val = $startYear . '-' . $endYear;
        $years[$val] = $val;
    }
    return $years;
}

/**
 * Returns the active Current Academic Year (admin-configured override when set to 'manual',
 * otherwise the first entry of the dynamic Asia/Kolkata 3-year range).
 */
function nd_current_academic_session(?int $overrideYear = null): string
{
    if ($overrideYear === null && function_exists('nd_app_settings')) {
        $settings = nd_app_settings();
        if (($settings['academic_year_mode'] ?? 'auto') === 'manual') {
            $cfgYear = trim((string) ($settings['configured_academic_year'] ?? ''));
            if (preg_match('/^\d{4}-\d{4}$/', $cfgYear)) {
                return $cfgYear;
            }
        }
    }
    $years = nd_dynamic_academic_years($overrideYear);
    return (string) (array_key_first($years) ?? '');
}

/**
 * Returns the 3 consecutive academic years for add/edit selects, preserving any historical
 * saved academic year or manual configured active year without duplicating options.
 */
function nd_academic_sessions(?string $includeSavedHistorical = null, ?int $overrideYear = null): array
{
    $sessions = nd_dynamic_academic_years($overrideYear);
    if ($overrideYear === null && function_exists('nd_app_settings')) {
        $settings = nd_app_settings();
        if (($settings['academic_year_mode'] ?? 'auto') === 'manual') {
            $cfgYear = trim((string) ($settings['configured_academic_year'] ?? ''));
            if (preg_match('/^\d{4}-\d{4}$/', $cfgYear) && !isset($sessions[$cfgYear])) {
                $sessions = [$cfgYear => $cfgYear] + $sessions;
            }
        }
    }
    if ($includeSavedHistorical !== null && trim($includeSavedHistorical) !== '') {
        $clean = trim($includeSavedHistorical);
        if (!isset($sessions[$clean])) {
            $sessions = [$clean => $clean] + $sessions;
        }
    }
    return $sessions;
}

/**
 * Builds combined academic year filter options (dynamic 3 years + historical years found in stored records).
 */
function nd_all_filter_academic_years(?int $overrideYear = null): array
{
    $years = nd_dynamic_academic_years($overrideYear);
    if (function_exists('nd_syllabus_records')) {
        foreach (nd_syllabus_records() as $rec) {
            $y = trim((string) ($rec['academic_year'] ?? ''));
            if ($y !== '' && !isset($years[$y])) {
                $years[$y] = $y;
            }
        }
    }
    if (function_exists('nd_activity_records')) {
        foreach (nd_activity_records() as $act) {
            $y = trim((string) ($act['academic_year'] ?? ''));
            if ($y !== '' && !isset($years[$y])) {
                $years[$y] = $y;
            }
        }
    }
    $keys = array_keys($years);
    rsort($keys, SORT_NATURAL);
    $out = [];
    foreach ($keys as $k) {
        $out[$k] = $k;
    }
    return $out;
}

/**
 * Validates academic year on server: accepts active 3 consecutive years (current + 2 upcoming),
 * or preserves the existing record's historical year when editing.
 */
function nd_validate_academic_session(string $submitted, ?string $existingSavedSession = null, ?int $overrideYear = null): array
{
    $clean = trim($submitted);
    if ($clean === '' || mb_strlen($clean, 'UTF-8') > 40) {
        return ['ok' => false, 'error' => 'Please select a valid Academic Year.'];
    }
    $allowed = nd_dynamic_academic_years($overrideYear);
    if (isset($allowed[$clean])) {
        return ['ok' => true, 'academic_year' => $clean];
    }
    if ($existingSavedSession !== null && trim($existingSavedSession) !== '' && strcmp($clean, trim($existingSavedSession)) === 0) {
        return ['ok' => true, 'academic_year' => $clean];
    }
    return [
        'ok' => false,
        'error' => 'Selected Academic Year (' . $clean . ') is outside the active window (' . implode(', ', array_keys($allowed)) . ').',
    ];
}

/**
 * Server-side validation: verifies department exists, course exists, belongs to department, and is active.
 */
function validateCourseSelection(string $department, string $courseKey): array
{
    $depts = nd_course_departments();
    $cleanDept = trim($department);
    if ($cleanDept === '' || !isset($depts[$cleanDept])) {
        return ['ok' => false, 'error' => 'Please select a valid department (BCA or Nursing).'];
    }

    $course = getCourseDetails($courseKey);
    if ($course === null) {
        return ['ok' => false, 'error' => 'Please select a valid course. Unknown course codes are not permitted.'];
    }

    if (empty($course['active'])) {
        return ['ok' => false, 'error' => 'The selected course is currently inactive.'];
    }

    if (($course['department'] ?? '') !== $cleanDept) {
        return ['ok' => false, 'error' => 'Selected course does not belong to the chosen department (' . $cleanDept . ').'];
    }

    return ['ok' => true, 'course' => $course];
}

/**
 * Server-side validation: verifies selected Academic Year or Semester belongs to the course's active options.
 */
function validateAcademicYear(string $courseKey, string $periodKey, bool $allowLegacy = false): array
{
    $course = getCourseDetails($courseKey);
    if ($course === null) {
        return ['ok' => false, 'error' => 'Course not found for period validation.'];
    }

    $cleanPeriod = trim($periodKey);
    $validPeriods = $course['periods'] ?? [];
    if ($allowLegacy && !empty($course['legacy_periods'])) {
        $validPeriods = $validPeriods + $course['legacy_periods'];
    }

    if ($cleanPeriod === '' || !array_key_exists($cleanPeriod, $validPeriods)) {
        $kind = ($course['department'] ?? '') === 'BCA' ? 'semester' : 'academic year';
        return [
            'ok' => false,
            'error' => 'Invalid ' . $kind . ' selection for ' . ($course['display_name'] ?? $courseKey) . '.',
        ];
    }

    return [
        'ok' => true,
        'period_key' => $cleanPeriod,
        'period_label' => $validPeriods[$cleanPeriod],
    ];
}

/**
 * Authoritative published syllabus lookup integrating course config with stored records.
 */
function getPublishedSyllabus(?string $department = null, ?string $courseKey = null, ?string $period = null, ?string $specialization = null): array
{
    $records = nd_syllabus_records($department, true);
    $canonicalCourseId = ($courseKey !== null && $courseKey !== '' && $courseKey !== 'all')
        ? nd_resolve_course_id($courseKey)
        : null;

    if ($courseKey !== null && $courseKey !== '' && $courseKey !== 'all' && $canonicalCourseId === null) {
        return [];
    }

    $filtered = array_values(array_filter($records, static function (array $rec) use ($canonicalCourseId, $period, $specialization): bool {
        if ($canonicalCourseId !== null) {
            $recCourseId = nd_resolve_course_id((string) ($rec['course'] ?? ''));
            if ($recCourseId !== $canonicalCourseId) {
                return false;
            }
        }

        if ($period !== null && $period !== '' && $period !== 'all') {
            $recPeriod = (string) (($rec['department'] ?? '') === 'BCA'
                ? ($rec['semester'] ?? '')
                : ($rec['year_semester'] ?? ''));
            if ($recPeriod !== $period) {
                return false;
            }
        }

        if ($specialization !== null && $specialization !== '' && $specialization !== 'all') {
            if (($rec['specialization'] ?? '') !== $specialization) {
                return false;
            }
        }

        return true;
    }));

    return array_map(static fn(array $rec): array => nd_enrich_syllabus_record($rec), $filtered);
}

/**
 * Hydrates derived authority & duration fields from the authoritative course master.
 * Prevents stale or tampered client authority/duration strings from reaching UI views.
 */
function nd_enrich_syllabus_record(array $rec): array
{
    $dept = (string) ($rec['department'] ?? '');
    $courseKey = $dept === 'BCA' ? 'bca' : (string) ($rec['course'] ?? '');
    $course = getCourseDetails($courseKey);
    if ($course !== null) {
        $rec['course_id'] = $course['course_id'];
        $rec['course_code'] = $course['course_code'];
        $rec['course_name'] = $course['course_name'];
        $rec['course_display'] = $course['display_name'];
        $rec['duration'] = $course['duration_label'];
        $rec['authority_type'] = $course['authority_type'];
        $rec['authority_full'] = $course['authority_full'];
        $rec['authority_short'] = $course['authority_short'];
        $rec['authority_display'] = $course['authority_display'];
    }
    return $rec;
}

/**
 * Exports clean deterministic JSON payload for the Admin Panel JavaScript engine.
 */
function nd_course_config_client_payload(): array
{
    $catalog = nd_course_master_catalog();
    $coursesForJs = [];
    foreach ($catalog as $cid => $entry) {
        if (empty($entry['active'])) {
            continue;
        }
        $coursesForJs[$cid] = [
            'course_id' => $entry['course_id'],
            'course_code' => $entry['course_code'],
            'department' => $entry['department'],
            'course_name' => $entry['course_name'],
            'display_name' => $entry['display_name'],
            'duration_label' => $entry['duration_label'],
            'duration_numeric' => (int) $entry['duration_numeric'],
            'authority_type' => $entry['authority_type'],
            'authority_full' => $entry['authority_full'],
            'authority_short' => $entry['authority_short'],
            'authority_display' => $entry['authority_display'],
            'academic_structure' => $entry['academic_structure'],
            'period_field_label' => $entry['period_field_label'],
            'periods' => $entry['periods'],
            'specializations' => $entry['specializations'],
            'supports_subject_fields' => (bool) $entry['supports_subject_fields'],
            'frontend_route' => $entry['frontend_route'],
        ];
    }

    return [
        'departments' => array_values(nd_course_departments()),
        'courses' => $coursesForJs,
    ];
}

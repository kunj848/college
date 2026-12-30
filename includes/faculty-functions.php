<?php
declare(strict_types=1);

/**
 * N. D. Nakum Institute of Nursing & B.C.A. College
 * Dynamic Faculty Management Domain Engine (Atomic JSON Storage + Privacy Filter)
 * Single source of truth for both Nakum Admin Pro and public faculty.php / faculty-details.php.
 */

if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

require_once __DIR__ . '/storage-helper.php';
require_once __DIR__ . '/course-config.php';

function nd_faculty_departments(): array
{
    return ['BCA', 'Nursing'];
}

function nd_faculty_designations(): array
{
    return [
        'Principal',
        'Vice Principal',
        'Head of Department',
        'Professor',
        'Associate Professor',
        'Assistant Professor',
        'Lecturer',
        'Clinical Instructor',
        'Nursing Tutor',
        'Lab Assistant',
        'Visiting Faculty',
        'Guest Faculty',
        'Other',
    ];
}

function nd_faculty_employment_types(): array
{
    return [
        'Full Time',
        'Part Time',
        'Visiting',
        'Contractual',
        'Guest Faculty',
    ];
}

function nd_faculty_experience_types(): array
{
    return [
        'Teaching Experience',
        'Industry Experience',
        'Clinical Experience',
        'Research Experience',
        'Administrative Experience',
        'Laboratory Experience',
        'Other',
    ];
}

function nd_faculty_proficiency_levels(): array
{
    return ['', 'Beginner', 'Intermediate', 'Advanced', 'Expert'];
}

function nd_faculty_qualification_levels(): array
{
    return ['Doctorate', 'Postgraduate', 'Undergraduate', 'Diploma', 'Certificate', 'NET / SET', 'Other'];
}

function nd_faculty_qualification_suggestions(string $dept = 'BCA'): array
{
    if (strcasecmp($dept, 'Nursing') === 0) {
        return [
            'ANM', 'GNM', 'B.Sc. Nursing', 'Post Basic B.Sc. Nursing',
            'M.Sc. Nursing', 'M.Phil.', 'Ph.D. Nursing',
            'Nursing Administration', 'Nursing Education', 'Other',
        ];
    }
    return [
        'BCA', 'MCA', 'B.Sc. IT', 'M.Sc. IT', 'B.Sc. Computer Science',
        'M.Sc. Computer Science', 'B.E. Computer Engineering',
        'B.Tech Computer Science', 'M.E.', 'M.Tech', 'M.Phil.',
        'Ph.D.', 'NET', 'SET', 'Other',
    ];
}

function nd_faculty_bca_skill_catalog(): array
{
    return [
        'programming_languages' => [
            'label' => 'Programming Languages',
            'items' => ['C', 'C++', 'Java', 'Advanced Java', 'Python', 'JavaScript', 'TypeScript', 'PHP', 'C#', 'VB.NET', 'Dart', 'Kotlin', 'R Programming', 'SQL'],
        ],
        'web_development' => [
            'label' => 'Web Development',
            'items' => ['HTML5', 'CSS3', 'JavaScript', 'Bootstrap', 'Tailwind CSS', 'jQuery', 'React.js', 'Next.js', 'Angular', 'Vue.js', 'Node.js', 'Express.js', 'Laravel', 'ASP.NET', 'ASP.NET Core', 'REST API', 'GraphQL'],
        ],
        'database_technologies' => [
            'label' => 'Database Technologies',
            'items' => ['MySQL', 'SQL Server', 'MongoDB', 'Oracle', 'PostgreSQL', 'SQLite', 'Firebase', 'MongoDB Atlas'],
        ],
        'mobile_development' => [
            'label' => 'Mobile Application Development',
            'items' => ['Android Development', 'Android Java', 'Kotlin', 'Flutter', 'React Native', 'Expo', 'iOS Development'],
        ],
        'domain_knowledge' => [
            'label' => 'Domain Knowledge',
            'items' => ['Software Engineering', 'Full Stack Development', 'MERN Stack Development', 'Web Development', 'Mobile Application Development', 'Artificial Intelligence', 'Machine Learning', 'Deep Learning', 'Generative AI', 'Large Language Models', 'Data Science', 'Data Analytics', 'Cloud Computing', 'Cyber Security', 'Computer Networks', 'Operating Systems', 'Data Structures', 'Database Management Systems', 'Internet of Things', 'Digital Marketing', 'UI/UX Design', 'Computer Graphics', 'Software Testing', 'DevOps'],
        ],
        'tools_technologies' => [
            'label' => 'Tools & Technologies',
            'items' => ['Visual Studio', 'Visual Studio Code', 'Android Studio', 'Apache NetBeans', 'Eclipse', 'Git', 'GitHub', 'Docker', 'Postman', 'Figma', 'XAMPP', 'Jupyter Notebook', 'Power BI', 'Microsoft Office', 'Linux', 'AWS', 'Microsoft Azure'],
        ],
    ];
}

function nd_faculty_nursing_catalog(): array
{
    $activeCourses = [];
    if (function_exists('getDepartmentCourses')) {
        foreach (getDepartmentCourses('Nursing') as $c) {
            $name = trim((string) ($c['display_name'] ?? $c['course_name'] ?? ''));
            if ($name !== '') {
                $activeCourses[] = $name;
            }
        }
    }
    if (empty($activeCourses)) {
        $activeCourses = ['ANM', 'GNM', 'B.Sc. Nursing', 'P.B.B.Sc. Nursing', 'M.Sc. Nursing'];
    }

    return [
        'specializations' => [
            'label' => 'Nursing Specialization',
            'items' => ['Medical Surgical Nursing', 'Community Health Nursing', 'Child Health Nursing', 'Pediatric Nursing', 'Mental Health Nursing', 'Psychiatric Nursing', 'Obstetrics and Gynecology Nursing', 'Critical Care Nursing', 'Emergency Nursing', 'Nursing Foundation', 'Nursing Administration', 'Nursing Education', 'Public Health Nursing', 'Geriatric Nursing'],
        ],
        'clinical_expertise' => [
            'label' => 'Clinical Expertise',
            'items' => ['ICU Experience', 'NICU Experience', 'PICU Experience', 'Emergency Department', 'Operation Theatre', 'Medical Ward', 'Surgical Ward', 'Pediatric Ward', 'Maternity Ward', 'Community Healthcare', 'Primary Health Centre', 'Rehabilitation Care', 'Hospital Administration'],
        ],
        'professional_skills' => [
            'label' => 'Professional Nursing Skills',
            'items' => ['Patient Care', 'Clinical Assessment', 'Nursing Documentation', 'Infection Prevention', 'Emergency Care', 'First Aid', 'Critical Care Management', 'Maternal Healthcare', 'Child Healthcare', 'Community Health Education', 'Clinical Supervision', 'Patient Communication', 'Hospital Management', 'Simulation Laboratory Guidance'],
        ],
        'course_allocation' => [
            'label' => 'Course Allocation',
            'items' => $activeCourses,
        ],
    ];
}

function nd_faculty_initials(string $name): string
{
    $clean = trim(preg_replace('/^(dr|prof|mr|mrs|ms|shri|smt)\.?\s+/i', '', trim($name)) ?? '');
    if ($clean === '') {
        return 'ND';
    }
    $parts = preg_split('/\s+/', $clean) ?: [];
    $ini = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) {
        $ini .= strtoupper(substr($parts[count($parts) - 1], 0, 1));
    } elseif (strlen($parts[0]) > 1) {
        $ini .= strtoupper(substr($parts[0], 1, 1));
    }
    return $ini;
}

function nd_faculty_media_url(string $id, string $storedFilename): string
{
    $safeFile = basename($storedFilename);
    $rel = 'api/media.php?type=faculty&id=' . rawurlencode($id) . '&file=' . rawurlencode($safeFile);
    return function_exists('page_url') ? page_url($rel) : $rel;
}

/**
 * Concurrency-safe unique code generator (call INSIDE nd_storage_mutate).
 * Format: BCA-FAC-YYYY-001 or NUR-FAC-YYYY-001
 */
function nd_faculty_next_code(string $dept, array $existingRecords): string
{
    $prefix = strcasecmp($dept, 'Nursing') === 0 ? 'NUR' : 'BCA';
    $year = function_exists('nd_current_academic_calendar_year')
        ? nd_current_academic_calendar_year()
        : (int) (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y');
    $pattern = '/^' . $prefix . '-FAC-' . $year . '-(\d{3,})$/';
    $maxSeq = 0;

    foreach ($existingRecords as $rec) {
        if (!is_array($rec)) {
            continue;
        }
        $code = (string) ($rec['faculty_code'] ?? '');
        if (preg_match($pattern, $code, $m)) {
            $n = (int) $m[1];
            if ($n > $maxSeq) {
                $maxSeq = $n;
            }
        }
    }

    return sprintf('%s-FAC-%d-%03d', $prefix, $year, $maxSeq + 1);
}

/**
 * Converts a YYYY-MM-DD or YYYY-MM date string into a UTC month-index integer for overlap-safe duration math.
 */
function nd_faculty_date_to_months(?string $dateStr): ?int
{
    $clean = trim((string) $dateStr);
    if ($clean === '') {
        return null;
    }
    if (preg_match('/^(\d{4})-(\d{2})(?:-(\d{2}))?$/', $clean, $m)) {
        $y = (int) $m[1];
        $mo = (int) $m[2];
        if ($y >= 1950 && $y <= 2100 && $mo >= 1 && $mo <= 12) {
            return ($y * 12) + ($mo - 1);
        }
    }
    return null;
}

/**
 * Merges overlapping [start, end] intervals and returns total unique months covered.
 */
function nd_faculty_merge_interval_months(array $intervals): int
{
    if (empty($intervals)) {
        return 0;
    }
    usort($intervals, static function (array $a, array $b): int {
        return $a[0] <=> $b[0];
    });
    $merged = [$intervals[0]];
    for ($i = 1; $i < count($intervals); $i++) {
        $cur = $intervals[$i];
        $lastIdx = count($merged) - 1;
        if ($cur[0] <= $merged[$lastIdx][1]) {
            if ($cur[1] > $merged[$lastIdx][1]) {
                $merged[$lastIdx][1] = $cur[1];
            }
        } else {
            $merged[] = $cur;
        }
    }
    $sum = 0;
    foreach ($merged as $iv) {
        $sum += max(0, $iv[1] - $iv[0]);
    }
    return $sum;
}

function nd_faculty_format_months(int $months): string
{
    if ($months <= 0) {
        return '0 Months';
    }
    $yrs = intdiv($months, 12);
    $mos = $months % 12;
    $parts = [];
    if ($yrs > 0) {
        $parts[] = $yrs . ($yrs === 1 ? ' Year' : ' Years');
    }
    if ($mos > 0) {
        $parts[] = $mos . ($mos === 1 ? ' Month' : ' Months');
    }
    return implode(' ', $parts);
}

/**
 * Calculates overlap-safe Total, Teaching, Industry, Clinical, Research, Administrative & Lab experience.
 */
function nd_faculty_calculate_experience(array $experiences): array
{
    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
    $nowIdx = ((int) $now->format('Y') * 12) + ((int) $now->format('n') - 1);

    $allIntervals = [];
    $byType = [
        'teaching' => [],
        'industry' => [],
        'clinical' => [],
        'research' => [],
        'administrative' => [],
        'laboratory' => [],
        'other' => [],
    ];

    foreach ($experiences as $exp) {
        if (!is_array($exp)) {
            continue;
        }
        $startIdx = nd_faculty_date_to_months($exp['start_date'] ?? '');
        if ($startIdx === null) {
            continue;
        }
        $isCurrent = !empty($exp['currently_working']);
        $endIdx = $isCurrent ? $nowIdx : nd_faculty_date_to_months($exp['end_date'] ?? '');
        if ($endIdx === null || $endIdx < $startIdx) {
            continue;
        }
        // Inclusive end month for clarity (e.g., Jan 2020 to Jan 2021 = 12 months)
        $iv = [$startIdx, $endIdx];
        $allIntervals[] = $iv;

        $tLow = strtolower((string) ($exp['experience_type'] ?? ''));
        if (strpos($tLow, 'teach') !== false) {
            $byType['teaching'][] = $iv;
        } elseif (strpos($tLow, 'industr') !== false) {
            $byType['industry'][] = $iv;
        } elseif (strpos($tLow, 'clinic') !== false) {
            $byType['clinical'][] = $iv;
        } elseif (strpos($tLow, 'research') !== false) {
            $byType['research'][] = $iv;
        } elseif (strpos($tLow, 'admin') !== false) {
            $byType['administrative'][] = $iv;
        } elseif (strpos($tLow, 'lab') !== false) {
            $byType['laboratory'][] = $iv;
        } else {
            $byType['other'][] = $iv;
        }
    }

    $totalMonths = nd_faculty_merge_interval_months($allIntervals);
    $result = [
        'total_months' => $totalMonths,
        'total_label' => nd_faculty_format_months($totalMonths),
        'breakdown' => [],
    ];

    foreach ($byType as $key => $ivs) {
        $m = nd_faculty_merge_interval_months($ivs);
        $result[$key . '_months'] = $m;
        $result[$key . '_label'] = nd_faculty_format_months($m);
        if ($m > 0) {
            $result['breakdown'][$key] = nd_faculty_format_months($m);
        }
    }

    return $result;
}

function nd_faculty_highest_qualification(array $education, string $fallback = ''): string
{
    $rank = [
        'doctorate' => 6,
        'postgraduate' => 5,
        'net / set' => 4,
        'undergraduate' => 3,
        'diploma' => 2,
        'certificate' => 1,
        'other' => 0,
    ];
    $best = null;
    $bestScore = -1;
    foreach ($education as $ed) {
        if (!is_array($ed)) {
            continue;
        }
        $deg = trim((string) ($ed['degree_name'] ?? ''));
        if ($deg === '') {
            continue;
        }
        $lvl = strtolower(trim((string) ($ed['qualification_level'] ?? 'other')));
        $score = $rank[$lvl] ?? 0;
        if (preg_match('/\b(ph\.?d|doctor)/i', $deg)) {
            $score = max($score, 6);
        } elseif (preg_match('/\b(m\.?c\.?a|m\.?sc|m\.?tech|m\.?e\.?|m\.?phil|post\s*grad)/i', $deg)) {
            $score = max($score, 5);
        }
        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $deg;
        }
    }
    return $best ?? $fallback;
}

function nd_faculty_all(array $filters = []): array
{
    $store = nd_storage_read_json('faculty.json');
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];

    $dept = isset($filters['dept']) ? trim((string) $filters['dept']) : '';
    $status = isset($filters['status']) ? trim((string) $filters['status']) : '';
    $active = $filters['active'] ?? null; // true, false, or null
    $deletedMode = (string) ($filters['deleted'] ?? 'exclude'); // exclude | only | all
    $designation = isset($filters['designation']) ? trim((string) $filters['designation']) : '';
    $search = strtolower(trim((string) ($filters['search'] ?? '')));
    $sort = (string) ($filters['sort'] ?? 'order_asc');

    $filtered = array_filter($records, static function ($rec) use ($dept, $status, $active, $deletedMode, $designation, $search): bool {
        if (!is_array($rec)) {
            return false;
        }
        $isDeleted = !empty($rec['deleted_at']);
        if ($deletedMode === 'exclude' && $isDeleted) {
            return false;
        }
        if ($deletedMode === 'only' && !$isDeleted) {
            return false;
        }
        if ($dept !== '' && strtolower($dept) !== 'all' && strcasecmp((string) ($rec['department'] ?? ''), $dept) !== 0) {
            return false;
        }
        if ($status !== '' && strtolower($status) !== 'all' && strcasecmp((string) ($rec['publication_status'] ?? ''), $status) !== 0) {
            return false;
        }
        if ($active !== null) {
            $recActive = !empty($rec['is_active']);
            if ($recActive !== (bool) $active) {
                return false;
            }
        }
        if ($designation !== '' && strtolower($designation) !== 'all' && strcasecmp((string) ($rec['designation'] ?? ''), $designation) !== 0) {
            return false;
        }
        if ($search !== '') {
            $haystackParts = [
                (string) ($rec['faculty_code'] ?? ''),
                (string) ($rec['display_name'] ?? ''),
                (string) ($rec['department'] ?? ''),
                (string) ($rec['designation'] ?? ''),
                (string) ($rec['qualification_summary'] ?? ''),
                (string) ($rec['areas_of_interest'] ?? ''),
                json_encode($rec['education'] ?? []),
                json_encode($rec['bca_data'] ?? []),
                json_encode($rec['nursing_data']['specializations'] ?? []),
                json_encode($rec['nursing_data']['clinical_expertise'] ?? []),
                json_encode($rec['nursing_data']['professional_skills'] ?? []),
            ];
            $haystack = strtolower(implode(' ', $haystackParts));
            if (strpos($haystack, $search) === false) {
                return false;
            }
        }
        return true;
    });

    $list = array_values($filtered);
    usort($list, static function (array $a, array $b) use ($sort): int {
        if ($sort === 'name_asc') {
            return strcasecmp((string) ($a['display_name'] ?? ''), (string) ($b['display_name'] ?? ''));
        }
        if ($sort === 'name_desc') {
            return strcasecmp((string) ($b['display_name'] ?? ''), (string) ($a['display_name'] ?? ''));
        }
        if ($sort === 'newest') {
            return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
        }
        if ($sort === 'updated') {
            return strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? ''));
        }
        if ($sort === 'code_asc') {
            return strcmp((string) ($a['faculty_code'] ?? ''), (string) ($b['faculty_code'] ?? ''));
        }
        // Default: display_order ASC, featured DESC, display_name ASC
        $oa = (int) ($a['display_order'] ?? 100);
        $ob = (int) ($b['display_order'] ?? 100);
        if ($oa !== $ob) {
            return $oa <=> $ob;
        }
        $fa = !empty($a['is_featured']) ? 1 : 0;
        $fb = !empty($b['is_featured']) ? 1 : 0;
        if ($fa !== $fb) {
            return $fb <=> $fa;
        }
        return strcasecmp((string) ($a['display_name'] ?? ''), (string) ($b['display_name'] ?? ''));
    });

    return $list;
}

function nd_faculty_find(string $idOrCode): ?array
{
    $clean = trim($idOrCode);
    if ($clean === '') {
        return null;
    }
    $store = nd_storage_read_json('faculty.json');
    $records = is_array($store['records'] ?? null) ? $store['records'] : [];
    foreach ($records as $rec) {
        if (!is_array($rec)) {
            continue;
        }
        if (($rec['id'] ?? '') === $clean || strcasecmp((string) ($rec['faculty_code'] ?? ''), $clean) === 0) {
            return $rec;
        }
    }
    return null;
}

function nd_faculty_stats(): array
{
    $all = nd_faculty_all(['deleted' => 'all']);
    $stats = [
        'total' => 0,
        'bca' => 0,
        'nursing' => 0,
        'published' => 0,
        'draft' => 0,
        'inactive' => 0,
        'trashed' => 0,
        'public_total' => 0,
        'public_bca' => 0,
        'public_nursing' => 0,
    ];
    foreach ($all as $rec) {
        if (!empty($rec['deleted_at'])) {
            $stats['trashed']++;
            continue;
        }
        $stats['total']++;
        $dept = strtoupper((string) ($rec['department'] ?? ''));
        if ($dept === 'BCA') {
            $stats['bca']++;
        } elseif ($dept === 'NURSING') {
            $stats['nursing']++;
        }
        $isPub = (($rec['publication_status'] ?? '') === 'published');
        $isAct = !empty($rec['is_active']);
        if ($isPub) {
            $stats['published']++;
        } else {
            $stats['draft']++;
        }
        if (!$isAct) {
            $stats['inactive']++;
        }
        if ($isPub && $isAct) {
            $stats['public_total']++;
            if ($dept === 'BCA') {
                $stats['public_bca']++;
            } elseif ($dept === 'NURSING') {
                $stats['public_nursing']++;
            }
        }
    }
    return $stats;
}

/**
 * Strips all private/confidential fields before public exposure on faculty.php or faculty-details.php.
 * Never returns mobile numbers, personal grades/CGPA, nursing registration numbers, or internal archives.
 */
function nd_faculty_public_record(array $rec): array
{
    $dept = (string) ($rec['department'] ?? 'BCA');
    $isBca = strcasecmp($dept, 'BCA') === 0;

    $publicEdu = [];
    foreach (($rec['education'] ?? []) as $ed) {
        if (!is_array($ed) || trim((string) ($ed['degree_name'] ?? '')) === '') {
            continue;
        }
        $publicEdu[] = [
            'qualification_level' => (string) ($ed['qualification_level'] ?? ''),
            'degree_name' => (string) ($ed['degree_name'] ?? ''),
            'specialization' => (string) ($ed['specialization'] ?? ''),
            'university_name' => (string) ($ed['university_name'] ?? ''),
            'college_name' => (string) ($ed['college_name'] ?? ''),
            'passing_year' => (string) ($ed['passing_year'] ?? ''),
            'additional_qualification' => (string) ($ed['additional_qualification'] ?? ''),
            'certification_name' => (string) ($ed['certification_name'] ?? ''),
        ];
    }

    $publicExp = [];
    foreach (($rec['experience'] ?? []) as $ex) {
        if (!is_array($ex) || trim((string) ($ex['organization_name'] ?? '')) === '') {
            continue;
        }
        $publicExp[] = [
            'organization_name' => (string) ($ex['organization_name'] ?? ''),
            'institution_name' => (string) ($ex['institution_name'] ?? ''),
            'previous_designation' => (string) ($ex['previous_designation'] ?? ''),
            'experience_type' => (string) ($ex['experience_type'] ?? ''),
            'department' => (string) ($ex['department'] ?? ''),
            'start_date' => (string) ($ex['start_date'] ?? ''),
            'end_date' => (string) ($ex['end_date'] ?? ''),
            'currently_working' => !empty($ex['currently_working']),
            'roles_responsibilities' => (string) ($ex['roles_responsibilities'] ?? ''),
            'experience_description' => (string) ($ex['experience_description'] ?? ''),
        ];
    }

    $expCalc = nd_faculty_calculate_experience($publicExp);
    $manualExp = trim((string) ($rec['manual_experience_summary'] ?? ''));
    $expLabel = $expCalc['total_months'] > 0 ? $expCalc['total_label'] : $manualExp;

    $photoUrl = '';
    if (is_array($rec['photo'] ?? null) && !empty($rec['photo']['stored_filename'])) {
        $photoUrl = nd_faculty_media_url((string) $rec['id'], (string) $rec['photo']['stored_filename']);
    }

    $out = [
        'id' => (string) ($rec['id'] ?? ''),
        'faculty_code' => (string) ($rec['faculty_code'] ?? ''),
        'department' => $dept,
        'department_slug' => $isBca ? 'bca' : 'nursing',
        'department_label' => $isBca ? 'B.C.A. Department' : 'Nursing Department',
        'display_name' => (string) ($rec['display_name'] ?? ''),
        'initials' => nd_faculty_initials((string) ($rec['display_name'] ?? '')),
        'designation' => (string) ($rec['designation'] ?? ''),
        'employment_type' => (string) ($rec['employment_type'] ?? ''),
        'highest_qualification' => nd_faculty_highest_qualification($publicEdu, (string) ($rec['qualification_summary'] ?? '')),
        'experience_label' => $expLabel,
        'experience_breakdown' => $expCalc['breakdown'],
        'joining_date' => (string) ($rec['joining_date'] ?? ''),
        'official_email' => (string) ($rec['official_email'] ?? ''),
        'photo_url' => $photoUrl,
        'short_intro' => (string) ($rec['short_intro'] ?? ''),
        'biography' => (string) ($rec['biography'] ?? ''),
        'teaching_philosophy' => (string) ($rec['teaching_philosophy'] ?? ''),
        'areas_of_interest' => (string) ($rec['areas_of_interest'] ?? ''),
        'languages_known' => (string) ($rec['languages_known'] ?? ''),
        'is_featured' => !empty($rec['is_featured']),
        'education' => $publicEdu,
        'experience' => $publicExp,
        'bca_data' => $isBca ? (is_array($rec['bca_data'] ?? null) ? $rec['bca_data'] : []) : [],
        'nursing_data' => [],
    ];

    // Public Nursing data strictly strips confidential registration details!
    if (!$isBca && is_array($rec['nursing_data'] ?? null)) {
        $nd = $rec['nursing_data'];
        unset($nd['registration']);
        $out['nursing_data'] = $nd;
    }

    // Build top-3 highlights & primary specialization for compact directory card
    $topTags = [];
    $primarySpec = '';
    if ($isBca) {
        $b = $out['bca_data'];
        $specList = $b['domain_knowledge'] ?? [];
        $primarySpec = is_array($specList) && !empty($specList[0]) ? (string) ($specList[0]['name'] ?? $specList[0]) : '';
        foreach (['programming_languages', 'web_development', 'database_technologies', 'domain_knowledge', 'mobile_development'] as $cat) {
            foreach (($b[$cat] ?? []) as $item) {
                $lbl = is_array($item) ? trim((string) ($item['name'] ?? '')) : trim((string) $item);
                if ($lbl !== '' && !in_array($lbl, $topTags, true)) {
                    $topTags[] = $lbl;
                    if (count($topTags) >= 3) {
                        break 2;
                    }
                }
            }
        }
    } else {
        $n = $out['nursing_data'];
        $specList = $n['specializations'] ?? [];
        $primarySpec = is_array($specList) && !empty($specList[0]) ? (string) $specList[0] : '';
        foreach (['specializations', 'clinical_expertise', 'professional_skills'] as $cat) {
            foreach (($n[$cat] ?? []) as $lbl) {
                $t = trim((string) $lbl);
                if ($t !== '' && !in_array($t, $topTags, true)) {
                    $topTags[] = $t;
                    if (count($topTags) >= 3) {
                        break 2;
                    }
                }
            }
        }
    }
    $out['primary_specialization'] = $primarySpec;
    $out['top_tags'] = $topTags;

    return $out;
}

function nd_faculty_public_records(?string $deptSlug = null): array
{
    $dept = null;
    if ($deptSlug !== null && strtolower($deptSlug) === 'bca') {
        $dept = 'BCA';
    } elseif ($deptSlug !== null && strtolower($deptSlug) === 'nursing') {
        $dept = 'Nursing';
    }
    $rows = nd_faculty_all([
        'dept' => $dept ?? '',
        'status' => 'published',
        'active' => true,
        'deleted' => 'exclude',
        'sort' => 'order_asc',
    ]);
    if (!empty($rows)) {
        return array_map(static fn(array $r): array => nd_faculty_public_record($r), $rows);
    }
    // Production fallback: serve privacy-sanitized snapshot when storage/faculty.json is absent/empty
    if (function_exists('nd_content_read_module')) {
        $mod = nd_content_read_module('faculty');
        $pub = is_array($mod['records'] ?? null) ? $mod['records'] : [];
        return array_values(array_filter($pub, static function ($rec) use ($dept): bool {
            if (!is_array($rec)) {
                return false;
            }
            if ($dept !== null && strcasecmp((string) ($rec['department'] ?? ''), $dept) !== 0) {
                return false;
            }
            return true;
        }));
    }
    return [];
}

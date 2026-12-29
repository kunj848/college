<?php
declare(strict_types=1);

/**
 * N.D. Nakum Nursing & B.C.A. College
 * Static PHP Configuration & JSON Content Loader (100% Database-Free)
 */

if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
}

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/admission-config.php';
require_once __DIR__ . '/dynamic-content.php';
nd_admission_ensure_session();
if (!headers_sent() && PHP_SAPI !== 'cli') {
    header('Cache-Control: no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (nd_is_production() && nd_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function load_json_data(string $filename): array
{
    $path = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . $filename;
    if (!is_file($path)) {
        return [];
    }
    $raw = file_get_contents($path);
    if ($raw === false) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function esc(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

    $scriptFile = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $baseReal = realpath(BASE_DIR);
    if ($scriptFile !== false && $baseReal !== false) {
        $scriptDir = str_replace('\\', '/', dirname($scriptFile));
        $baseNorm = rtrim(str_replace('\\', '/', $baseReal), '/');
        if (stripos($scriptDir, $baseNorm) === 0) {
            $rel = trim(substr($scriptDir, strlen($baseNorm)), '/');
            if ($rel !== '') {
                $depth = substr_count($rel, '/') + 1;
                for ($i = 0; $i < $depth; $i++) {
                    $pos = strrpos($dir, '/');
                    $dir = ($pos === false) ? '' : substr($dir, 0, $pos);
                }
            }
        }
    }
    return $dir === '' ? '' : $dir;
}

function asset(string $path): string
{
    $clean = ltrim($path, '/');
    $base = base_url();
    $url = ($base !== '' ? $base . '/' : '/') . $clean;
    if (preg_match('/\.(css|js|webp|avif|jpg|jpeg|png|glb)$/i', $clean)) {
        $fullPath = BASE_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
        if (is_file($fullPath)) {
            $url .= '?v=' . filemtime($fullPath);
        }
    }
    return $url;
}

function page_url(string $file): string
{
    $clean = ltrim($file, '/');
    $base = base_url();
    return ($base !== '' ? $base . '/' : '/') . $clean;
}

function asset_url(string $path): string
{
    return asset($path);
}

function admin_url(string $path = ''): string
{
    return page_url('admin/' . ltrim($path, '/'));
}

function upload_url(string $type, string $id, string $fileOrMode = 'preview'): string
{
    if ($type === 'activity') {
        return nd_activity_media_url($id, $fileOrMode);
    }
    return nd_syllabus_media_url($id, $fileOrMode);
}

function redirect_to(string $relativePath, int $statusCode = 302): void
{
    header('Location: ' . page_url($relativePath), true, $statusCode);
    exit;
}

function is_active_page(string $currentPage, string $target): string
{
    return $currentPage === $target ? 'is-active' : '';
}

$ndCourseFees = load_json_data('course-fees.json');
$collegeInfo = load_json_data('college-info.json');
$departmentsData = load_json_data('departments.json');
$bcaData = load_json_data('bca.json');
$noticesData = load_json_data('notices.json');
$eventsData = load_json_data('events.json');
$achievementsData = load_json_data('achievements.json');
$leadershipFacultyData = load_json_data('leadership-faculty.json');

function load_php_data(string $relativePath): array
{
    $path = BASE_DIR . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($relativePath, '/\\'));
    if (!is_file($path)) {
        return [];
    }
    $data = require $path;
    return is_array($data) ? $data : [];
}

$nursingCoursesData = load_php_data('data/nursing/courses.php');
$nursingEligibilityData = load_php_data('data/nursing/eligibility.php');
$nursingCurriculumData = load_php_data('data/nursing/curriculum.php');
$nursingVerificationData = load_php_data('data/nursing/verification.php');
$nursingEn = load_php_data('data/nursing/content-en.php');

$siteName = $collegeInfo['institution']['name'] ?? 'N.D. Nakum Nursing & B.C.A. College';
$shortName = $collegeInfo['institution']['short_name'] ?? 'N.D. Nakum College';
$contactInfo = $collegeInfo['contact'] ?? [];

/**
 * Navigation Definition
 * All dropdown items route to dedicated static PHP pages.
 */
$primaryNav = [
    [
        'id' => 'home',
        'label' => 'Home',
        'href' => 'index.php',
        'children' => []
    ],
    [
        'id' => 'about',
        'label' => 'Institution',
        'href' => 'about.php',
        'match_ids' => ['about', 'vision-mission', 'management', 'principal'],
        'children' => [
            ['id' => 'about', 'label' => 'About College', 'meta' => 'Heritage, identity & campus overview', 'href' => 'about.php', 'live' => true],
            ['id' => 'vision-mission', 'label' => 'Vision & Mission', 'meta' => 'Core values & educational ethos', 'href' => 'vision-mission.php', 'live' => true],
            ['id' => 'management', 'label' => 'Management & Trust', 'meta' => 'Institutional governance & trustees', 'href' => 'management.php', 'live' => true],
            ['id' => 'principal', 'label' => "Principal's Desk", 'meta' => 'Message from the Principal', 'href' => 'principal.php', 'live' => true],
        ]
    ],
    [
        'id' => 'academics',
        'label' => 'Academics',
        'href' => 'academics.php',
        'match_ids' => ['academics', 'faculty'],
        'children' => [
            ['id' => 'academics', 'label' => 'Academics Overview', 'meta' => 'Dual-discipline learning architecture', 'href' => 'academics.php', 'live' => true],
            ['id' => 'bca', 'label' => 'B.C.A. Department', 'meta' => 'Computer Applications & Software Labs', 'href' => 'bca.php', 'live' => true],
            ['id' => 'nursing', 'label' => 'Nursing Department', 'meta' => 'Healthcare Education & Skills Training', 'href' => 'nursing.php', 'live' => true],
            ['id' => 'faculty', 'label' => 'Faculty Directory', 'meta' => 'Educators & department mentors', 'href' => 'faculty.php', 'live' => true],
        ]
    ],
    [
        'id' => 'bca',
        'label' => 'B.C.A.',
        'href' => 'bca.php',
        'children' => []
    ],
    [
        'id' => 'nursing',
        'label' => 'Nursing',
        'href' => 'nursing.php',
        'is_megamenu' => true,
        'match_ids' => ['nursing', 'anm', 'gnm', 'pb-bsc-nursing', 'bsc-nursing', 'msc-nursing'],
        'children' => [],
        'mega_columns' => [
            'programs' => [
                ['id' => 'nursing', 'label' => 'Nursing Overview', 'duration' => 'Department Hub', 'meta' => 'Department vision, pathways, labs & verification', 'href' => 'nursing.php', 'icon' => 'overview'],
                ['id' => 'anm', 'label' => 'ANM', 'duration' => '2 Years • GNC', 'meta' => 'Auxiliary Nurse Midwifery', 'href' => 'anm.php', 'icon' => 'diploma'],
                ['id' => 'gnm', 'label' => 'GNM', 'duration' => '3 Years • GNC', 'meta' => 'General Nursing and Midwifery', 'href' => 'gnm.php', 'icon' => 'diploma'],
                ['id' => 'pb-bsc-nursing', 'label' => 'P.B.B.Sc. Nursing', 'duration' => '2 Years Degree', 'meta' => 'Post Basic B.Sc. Nursing for RNRM nurses', 'href' => 'pb-bsc-nursing.php', 'icon' => 'upgrade'],
                ['id' => 'bsc-nursing', 'label' => 'B.Sc. Nursing', 'duration' => '4 Years Degree', 'meta' => 'Bachelor of Science in Nursing', 'href' => 'bsc-nursing.php', 'icon' => 'degree'],
                ['id' => 'msc-nursing', 'label' => 'M.Sc. Nursing', 'duration' => '2 Years PG', 'meta' => 'Master of Science in Nursing (Specialty/PG)', 'href' => 'msc-nursing.php', 'icon' => 'research']
            ],
            'campus' => [
                ['id' => 'faculty', 'label' => 'Nursing Faculty', 'meta' => 'Department educators & clinical mentors', 'href' => 'faculty.php?dept=nursing'],
                ['id' => 'clinical-training', 'label' => 'Clinical Training', 'meta' => 'Core nursing care & safety domains', 'href' => 'nursing.php#clinical-training'],
                ['id' => 'nursing-labs', 'label' => 'Nursing Laboratories', 'meta' => 'Skills, anatomy & simulation units', 'href' => 'nursing.php#nursing-labs'],
                ['id' => 'recognition-affiliation', 'label' => 'Recognition and Affiliation', 'meta' => 'INC/GNC source ledger & verification status', 'href' => 'nursing.php#recognition-affiliation'],
                ['id' => 'nursing-admissions', 'label' => 'Nursing Admissions', 'meta' => 'Eligibility reference & enquiry desk', 'href' => 'nursing.php#nursing-admissions'],
                ['id' => 'nursing-gallery', 'label' => 'Nursing Gallery', 'meta' => 'Representative nursing visuals', 'href' => 'nursing.php#nursing-gallery']
            ]
        ]
    ],
    [
        'id' => 'activities',
        'label' => 'Activities',
        'href' => 'events.php',
        'match_ids' => ['events', 'student-activities', 'achievements', 'gallery', 'notices'],
        'children' => [
            ['id' => 'events', 'label' => 'Events & Calendar', 'meta' => 'Workshops, seminars & annual campus events', 'href' => 'events.php', 'live' => true],
            ['id' => 'student-activities', 'label' => 'Student Activities', 'meta' => 'Coding clubs, outreach cells & societies', 'href' => 'student-activities.php', 'live' => true],
            ['id' => 'achievements', 'label' => 'Achievements', 'meta' => 'Institutional honors & outreach milestones', 'href' => 'achievements.php', 'live' => true],
            ['id' => 'gallery', 'label' => 'Campus Gallery', 'meta' => 'Campus views, labs & learning spaces', 'href' => 'gallery.php', 'live' => true],
            ['id' => 'notices', 'label' => 'Notices & Circulars', 'meta' => 'Admissions schedules & academic bulletins', 'href' => 'notices.php', 'live' => true],
        ]
    ],
];

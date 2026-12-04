<?php
declare(strict_types=1);

/**
 * N.D. Nakum Nursing & B.C.A. College
 * Static PHP Configuration & JSON Content Loader (100% Database-Free)
 */

if (!defined('BASE_DIR')) {
    define('BASE_DIR', dirname(__DIR__));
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
    $dir = rtrim(dirname($scriptName), '/');
    return $dir === '' ? '' : $dir;
}

function asset(string $path): string
{
    $clean = ltrim($path, '/');
    $base = base_url();
    return ($base !== '' ? $base . '/' : '') . $clean;
}

function page_url(string $file): string
{
    $clean = ltrim($file, '/');
    $base = base_url();
    return ($base !== '' ? $base . '/' : '') . $clean;
}

function is_active_page(string $currentPage, string $target): string
{
    return $currentPage === $target ? 'is-active' : '';
}

$collegeInfo = load_json_data('college-info.json');
$departmentsData = load_json_data('departments.json');
$noticesData = load_json_data('notices.json');
$eventsData = load_json_data('events.json');
$achievementsData = load_json_data('achievements.json');

$siteName = $collegeInfo['institution']['name'] ?? 'N.D. Nakum Nursing & B.C.A. College';
$shortName = $collegeInfo['institution']['short_name'] ?? 'N.D. Nakum College';
$gujaratiName = $collegeInfo['institution']['gujarati_name'] ?? '';
$contactInfo = $collegeInfo['contact'] ?? [];

/**
 * Navigation Definition
 * Priority Phase 2 Pages are fully live; Phase 4 pages are listed cleanly
 * for structural completeness and clearly tagged as upcoming modules until Phase 4.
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
        'children' => [
            ['id' => 'about', 'label' => 'About College', 'meta' => 'Heritage, identity & campus overview', 'href' => 'about.php', 'live' => true],
            ['id' => 'vision-mission', 'label' => 'Vision & Mission', 'meta' => 'Core values & educational ethos', 'href' => 'about.php#vision-mission', 'live' => true],
            ['id' => 'management', 'label' => 'Management & Trust', 'meta' => 'Scheduled in Phase 4', 'href' => 'about.php#governance', 'live' => false],
            ['id' => 'principal', 'label' => "Principal's Desk", 'meta' => 'Scheduled in Phase 4', 'href' => 'about.php#leadership', 'live' => false],
        ]
    ],
    [
        'id' => 'academics',
        'label' => 'Academics',
        'href' => 'academics.php',
        'children' => [
            ['id' => 'academics', 'label' => 'Academics Overview', 'meta' => 'Dual-discipline learning architecture', 'href' => 'academics.php', 'live' => true],
            ['id' => 'bca', 'label' => 'B.C.A. Department', 'meta' => 'Computer Applications & Software Labs', 'href' => 'bca.php', 'live' => true],
            ['id' => 'nursing', 'label' => 'Nursing Department', 'meta' => 'Healthcare Education & Skills Training', 'href' => 'nursing.php', 'live' => true],
            ['id' => 'faculty', 'label' => 'Faculty Directory', 'meta' => 'Scheduled in Phase 4', 'href' => 'academics.php#mentorship', 'live' => false],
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
        'children' => []
    ],
];

<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Authoritative Public Website Deployment Allowlist & Denylist
 * Target: /ndnakuminstitute.ct.ws/htdocs/ (old rf.gd domain is untouched)
 */

function nd_deploy_public_root_files(): array
{
    return [
        '.htaccess',
        'robots.txt',
        'sitemap.xml',
        '403.php',
        '404.php',
        '500.php',
        'index.php',
        'about.php',
        'vision-mission.php',
        'management.php',
        'principal.php',
        'academics.php',
        'bca.php',
        'nursing.php',
        'anm.php',
        'gnm.php',
        'pb-bsc-nursing.php',
        'bsc-nursing.php',
        'msc-nursing.php',
        'faculty.php',
        'faculty-details.php',
        'events.php',
        'student-activities.php',
        'achievements.php',
        'gallery.php',
        'notices.php',
    ];
}

function nd_deploy_public_dirs(): array
{
    return [
        'api',
        'includes',
        'assets',
        'data',
    ];
}

function nd_deploy_public_guard_files(): array
{
    return [
        'storage/.htaccess',
        'storage/index.php',
        'storage/logs/.htaccess',
        'storage/logs/index.php',
        'uploads/.htaccess',
        'uploads/index.php',
        'uploads/faculty/.htaccess',
    ];
}

function nd_deploy_excluded_exact_files(): array
{
    return [
        'api/admin-sync.php',
        'api/syllabus-extract.php',
        'assets/images/campus/Collage Building Elivation Photo_page-0001.jpg.jpeg',
        'assets/BCA    Major1   Office automation    sem - 1     2023-24.pdf',
    ];
}

function nd_deploy_excluded_prefixes(): array
{
    return [
        '.git/',
        '.github/',
        'admin/',
        'sync/',
        'realtime/',
        'database/',
        'scripts/',
        'tests/',
        'docs/',
        'backups/',
        'tools/',
        'desktop-app/',
        'ai-service/',
        'Release/',
        'deployment/',
        'node_modules/',
    ];
}

function nd_deploy_is_forbidden_path(string $relPath): bool
{
    $norm = ltrim(str_replace('\\', '/', $relPath), '/');
    if ($norm === '' || strpos($norm, '..') !== false) {
        return true;
    }
    foreach (nd_deploy_excluded_exact_files() as $ex) {
        if (strcasecmp($norm, $ex) === 0) {
            return true;
        }
    }
    foreach (nd_deploy_excluded_prefixes() as $pref) {
        if (stripos($norm, $pref) === 0) {
            return true;
        }
    }
    // Block secrets, logs, backups, SQL dumps, keys, env files
    if (preg_match('#(^|/)\.env(\.|$)#i', $norm)) {
        return true;
    }
    if (preg_match('#\.(sql|sql\.gz|log|bak|zip|key|pem|ps1|sh|md|exe)$#i', $norm)) {
        return true;
    }
    if (preg_match('#^storage/.*\.(json|lock|log)$#i', $norm)) {
        return true;
    }
    return false;
}

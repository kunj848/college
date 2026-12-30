<?php
declare(strict_types=1);

/**
 * CI & Local Project Integrity Verification Script (Database-Free)
 * Validates JSON files, required structure, secret exclusion, localhost URL hygiene,
 * Linux case-sensitivity on paths, environment defaults, and Course Master integrity.
 */

$root = realpath(dirname(__DIR__));
if ($root === false) {
    fwrite(STDERR, "Unable to locate project root.\n");
    exit(1);
}

$failures = [];

// 1. Verify required application files exist
$requiredFiles = [
    'index.php',
    'anm.php',
    'gnm.php',
    'pb-bsc-nursing.php',
    'bsc-nursing.php',
    'msc-nursing.php',
    'bca.php',
    '403.php',
    '404.php',
    '500.php',
    'admin/login.php',
    'admin/dashboard.php',
    'admin/bca-syllabus.php',
    'admin/nursing-syllabus.php',
    'admin/documents.php',
    'admin/actions/syllabus-actions.php',
    'api/media.php',
    'api/send-admission-inquiry.php',
    'includes/env.php',
    'includes/config.php',
    'includes/course-config.php',
    'includes/dynamic-content.php',
    'includes/storage-helper.php',
    'includes/upload-helper.php',
    'includes/admission-config.php',
    '.htaccess',
    '.env.example',
    '.gitignore',
];

foreach ($requiredFiles as $rel) {
    if (!is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
        $failures[] = "Missing required file: {$rel}";
    }
}

// 2. Validate static JSON configuration & published snapshot files
$jsonGlobs = array_merge(
    glob($root . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . '*.json') ?: [],
    glob($root . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'bca' . DIRECTORY_SEPARATOR . '*.json') ?: [],
    glob($root . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'releases' . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR . '*.json') ?: []
);
foreach ($jsonGlobs as $jsonFile) {
    $raw = file_get_contents($jsonFile);
    json_decode((string) $raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $relJson = str_replace('\\', '/', substr($jsonFile, strlen($root) + 1));
        $failures[] = "Invalid JSON syntax in {$relJson}: " . json_last_error_msg();
    }
}

// 3. Ensure no private .env or key/backup files are tracked by Git (when git exists)
if (is_dir($root . DIRECTORY_SEPARATOR . '.git')) {
    $trackedOut = [];
    @exec('git -C ' . escapeshellarg($root) . ' ls-files 2>&1', $trackedOut, $gitRc);
    if ($gitRc === 0) {
        foreach ($trackedOut as $tracked) {
            $norm = trim(str_replace('\\', '/', $tracked));
            if ($norm === '') {
                continue;
            }
            if (preg_match('#^(storage/.*\.json|backups/|\.env(\..*)?$)#', $norm) && !in_array($norm, ['.env.example', '.env.sync.example'], true)) {
                $failures[] = "Private/runtime file tracked in Git: {$norm}";
            }
            if (preg_match('#\.(key|pem|sql|sql\.gz|log)$#i', $norm) && strpos($norm, 'database/migrations/') !== 0) {
                $failures[] = "Sensitive/log file tracked in Git: {$norm}";
            }
        }
    }
}

// 4. Scan runtime code for hardcoded localhost URLs or Windows XAMPP paths
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
$diskMap = [];
$codePaths = [];

foreach ($it as $file) {
    if (!$file->isFile()) {
        continue;
    }
    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if (
        strpos($rel, '.git/') === 0
        || strpos($rel, 'backups/') === 0
        || strpos($rel, 'storage/') === 0
        || strpos($rel, 'uploads/') === 0
        || strpos($rel, 'Release/') === 0
        || strpos($rel, 'desktop-app/dist/') === 0
        || strpos($rel, 'desktop-app/Installer/Output/') === 0
        || strpos($rel, 'desktop-app/NakumCampusAdmin/bin/') === 0
        || strpos($rel, 'desktop-app/NakumCampusAdmin/obj/') === 0
        || strpos($rel, 'desktop-app/NakumCampusAdmin.Tests/bin/') === 0
        || strpos($rel, 'desktop-app/NakumCampusAdmin.Tests/obj/') === 0
    ) {
        continue;
    }
    $diskMap[strtolower($rel)] = $rel;
    if (preg_match('/\.(php|js|css|json)$/i', $rel)) {
        $codePaths[] = $rel;
    }
}

foreach ($codePaths as $rel) {
    if (strpos($rel, 'scripts/') === 0 || $rel === 'desktop-app/NakumCampusAdmin/Configuration/appsettings.Development.json') {
        continue;
    }
    $content = (string) file_get_contents($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel));
    if (preg_match('#https?://(?:localhost|127\.0\.0\.1)(?::\d+)?#i', $content, $mUrl)) {
        $failures[] = "Hardcoded local URL '{$mUrl[0]}' in {$rel}";
    }
    if (preg_match('#[CD]:[/\\\\]xampp[/\\\\]htdocs#i', $content, $mPath)) {
        $failures[] = "Hardcoded Windows XAMPP path '{$mPath[0]}' in {$rel}";
    }

    // 5. Linux path case-sensitivity verification on asset() and page_url()
    if (preg_match_all('/\b(?:asset|asset_url|page_url)\(\s*[\'"]([^\'"\$\?#]+)[\'"]/', $content, $matches)) {
        foreach ($matches[1] as $ref) {
            $cleanRef = ltrim($ref, '/');
            if ($cleanRef === '' || strpos($cleanRef, 'api/') === 0 || substr($cleanRef, -1) === '/') {
                continue;
            }
            $candidate = $cleanRef;
            if (strpos($rel, 'admin/') === 0 && strpos($cleanRef, 'admin/') !== 0 && isset($diskMap[strtolower('admin/' . $cleanRef)])) {
                $candidate = 'admin/' . $cleanRef;
            }
            $low = strtolower($candidate);
            if (!isset($diskMap[$low])) {
                if (strpos($candidate, '.') !== false) {
                    $failures[] = "Broken file reference in {$rel}: {$candidate}";
                }
            } elseif ($diskMap[$low] !== $candidate) {
                $failures[] = "Case mismatch in {$rel}: '{$candidate}' vs disk '{$diskMap[$low]}'";
            }
        }
    }
}

// 6. Validate Course Config & Deterministic Validation Rules
require_once $root . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'env.php';
require_once $root . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'course-config.php';

$expectedMatrix = [
    'bca' => ['MKBU', '3 Years', 6],
    'anm' => ['GNC', '2 Years', 2],
    'gnm' => ['GNC', '3 Years', 3],
    'pb-bsc-nursing' => ['MKBU', '2 Years', 2],
    'bsc-nursing' => ['MKBU', '4 Years', 4],
    'msc-nursing' => ['MKBU', '2 Years', 2],
];

foreach ($expectedMatrix as $cid => [$authShort, $durLabel, $yrCount]) {
    $c = getCourseDetails($cid);
    if (!$c || ($c['authority_short'] ?? '') !== $authShort || ($c['duration_label'] ?? '') !== $durLabel || count($c['periods'] ?? []) !== $yrCount) {
        $failures[] = "Course Master mismatch for {$cid}";
    }
}

if (validateCourseSelection('Nursing', 'bca')['ok'] || validateCourseSelection('BCA', 'gnm')['ok']) {
    $failures[] = 'Cross-department course mismatch was not rejected.';
}
if (validateAcademicYear('anm', 'Third Year')['ok'] || validateAcademicYear('bca', 'sem-7')['ok']) {
    $failures[] = 'Invalid period combination was not rejected.';
}

// 7. InfinityFree 10 MB single-file limit check for deployable web files
$ignoredOversized = [
    'assets/images/campus/Collage Building Elivation Photo_page-0001.jpg.jpeg',
    'assets/BCA    Major1   Office automation    sem - 1     2023-24.pdf',
];
$maxDeployBytes = 10 * 1024 * 1024;
foreach ($it as $file) {
    if (!$file->isFile()) {
        continue;
    }
    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if (
        in_array($rel, $ignoredOversized, true)
        || strpos($rel, '.git/') === 0
        || strpos($rel, '.github/') === 0
        || strpos($rel, 'backups/') === 0
        || strpos($rel, 'storage/') === 0
        || strpos($rel, 'uploads/') === 0
        || strpos($rel, 'desktop-app/') === 0
        || strpos($rel, 'ai-service/') === 0
        || strpos($rel, 'tests/') === 0
        || strpos($rel, 'Release/') === 0
        || strpos($rel, 'docs/') === 0
        || strpos($rel, 'scripts/') === 0
        || strpos($rel, 'tools/') === 0
        || strpos($rel, 'deployment/') === 0
        || strpos($rel, 'node_modules/') === 0
    ) {
        continue;
    }
    if ($file->getSize() > $maxDeployBytes) {
        $mb = round($file->getSize() / (1024 * 1024), 2);
        $failures[] = "Deployable file exceeds InfinityFree 10 MB limit ({$mb} MB): {$rel}";
    }
}

// 8. Validate Production Desktop Config (must use HTTPS & zero localhost)
$prodDesktopCfgPath = $root . DIRECTORY_SEPARATOR . 'desktop-app' . DIRECTORY_SEPARATOR . 'NakumCampusAdmin' . DIRECTORY_SEPARATOR . 'Configuration' . DIRECTORY_SEPARATOR . 'appsettings.Production.json';
if (is_file($prodDesktopCfgPath)) {
    $prodCfg = json_decode((string) file_get_contents($prodDesktopCfgPath), true);
    if (!is_array($prodCfg)) {
        $failures[] = 'Invalid JSON in appsettings.Production.json';
    } else {
        $pBase = (string) ($prodCfg['BaseUrl'] ?? '');
        if ($pBase !== '' && (stripos($pBase, 'https://') !== 0 || preg_match('#localhost|127\.0\.0\.1#i', $pBase))) {
            $failures[] = "Production desktop BaseUrl must be public HTTPS with no localhost: {$pBase}";
        }
        if (!empty($prodCfg['EnableDeveloperTools'])) {
            $failures[] = 'Production desktop EnableDeveloperTools must be false.';
        }
    }
}

if (!empty($failures)) {
    fwrite(STDERR, "CI VERIFICATION FAILED (" . count($failures) . " issue(s)):\n");
    foreach ($failures as $f) {
        fwrite(STDERR, " - {$f}\n");
    }
    exit(1);
}

echo "CI_VERIFICATION_OK: files=" . count($requiredFiles) . " code_scanned=" . count($codePaths) . " case_sensitive=clean course_master=valid\n";

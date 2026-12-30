<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Public Production Package Builder & Security Scanner
 * Builds clean public-only staging tree + secret-free ZIP for /ndnakuminstitute.ct.ws/htdocs/
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = realpath(dirname(__DIR__));
if ($root === false) {
    fwrite(STDERR, "Project root not found.\n");
    exit(1);
}
if (!defined('BASE_DIR')) {
    define('BASE_DIR', $root);
}

require_once __DIR__ . '/deployment-allowlist.php';
require_once $root . '/sync/exporter.php';

$isDelta = in_array('--delta', $argv ?? [], true);
$buildBase = $root . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'deploy-builds';
$stagingDir = $buildBase . DIRECTORY_SEPARATOR . ($isDelta ? 'staging-delta' : 'staging-public');
$zipName = $isDelta ? 'ndnakuminstitute-content-delta.zip' : 'ndnakuminstitute-public-latest.zip';
$zipPath = $buildBase . DIRECTORY_SEPARATOR . $zipName;

function nd_build_rmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $item) {
        if ($item->isDir()) {
            @rmdir($item->getPathname());
        } else {
            @unlink($item->getPathname());
        }
    }
    @rmdir($dir);
}

function nd_build_copy_file(string $src, string $dst): void
{
    $dir = dirname($dst);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!@copy($src, $dst)) {
        throw new RuntimeException("Failed copying {$src} -> {$dst}");
    }
}

// 1. Export fresh multi-module public release snapshots (reuse unpublished local version to avoid inflating vN)
$keepVersion = in_array('--keep-version', $argv ?? [], true);
$forcedVersion = null;
$siteManPath = $root . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'manifest.json';
$bcaManPath = $root . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'bca' . DIRECTORY_SEPARATOR . 'manifest.json';
if (@is_file($siteManPath) && @is_file($bcaManPath)) {
    $sm = json_decode((string) @file_get_contents($siteManPath), true);
    $bm = json_decode((string) @file_get_contents($bcaManPath), true);
    $st = nd_storage_read_json('sync_state.json');
    $currVer = (int) ($sm['version'] ?? 0);
    $bcaVer = (int) ($bm['version'] ?? 0);
    $pubVer = (int) ($st['published_version'] ?? 0);
    $locVer = (int) ($st['local_version'] ?? 0);
    if ($currVer > 0 && $bcaVer === $currVer && ($keepVersion || ($locVer === $currVer && $pubVer < $locVer))) {
        $forcedVersion = $currVer;
    }
}
$export = nd_sync_export_release($forcedVersion);
if (empty($export['ok'])) {
    fwrite(STDERR, 'BUILD FAILED (export validation): ' . (string) ($export['error'] ?? 'Unknown error') . "\n");
    exit(1);
}

// 2. Clean staging output directory
nd_build_rmdir($stagingDir);
@mkdir($stagingDir, 0755, true);

$filesCopied = [];
$skippedOversized = [];
$maxBytes = 10 * 1024 * 1024; // InfinityFree 10 MB cap

$addFile = static function (string $rel) use ($root, $stagingDir, $maxBytes, &$filesCopied, &$skippedOversized): void {
    $norm = ltrim(str_replace('\\', '/', $rel), '/');
    if (nd_deploy_is_forbidden_path($norm)) {
        return;
    }
    $src = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $norm);
    if (!@is_file($src)) {
        return;
    }
    $size = (int) @filesize($src);
    if ($size > $maxBytes) {
        $skippedOversized[] = $norm . ' (' . round($size / 1048576, 2) . ' MB)';
        return;
    }
    nd_build_copy_file($src, $stagingDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $norm));
    $filesCopied[$norm] = $size;
};

if ($isDelta) {
    // Lightweight content + standalone production fix delta package (avoids filemanager.ai 429 limits)
    $deltaFixed = [
        'api/media.php',
        'faculty-details.php',
        'principal.php',
        'includes/bca/curriculum.php',
        'includes/repository-reader.php',
        'includes/repository-renderer.php',
        'includes/content-reader.php',
        'includes/content-renderer.php',
        'includes/dynamic-content.php',
        'includes/faculty-functions.php',
        'includes/env.php',
        'includes/environment.php',
        'includes/url-helper.php',
        'includes/header.php',
        'includes/page-loader.php',
        'includes/scripts.php',
        'assets/js/repository-refresh.js',
        'data/manifest.json',
        'data/bca/.htaccess',
        'data/bca/manifest.json',
    ];
    foreach ($deltaFixed as $df) {
        $addFile($df);
    }
    $ver = (int) ($export['version'] ?? 0);
    if ($ver > 0) {
        $addFile('data/bca/repository-v' . $ver . '.json');
        foreach (($export['release_json_files'] ?? []) as $jf) {
            if (!empty($jf['relative_path'])) {
                $addFile((string) $jf['relative_path']);
            }
        }
    }
    foreach (($export['referenced_files'] ?? []) as $uf) {
        if (!empty($uf['relative_path'])) {
            $addFile((string) $uf['relative_path']);
        }
    }
} else {
    // Root public files
    foreach (nd_deploy_public_root_files() as $rf) {
        $addFile($rf);
    }
    // Protected directory guards
    foreach (nd_deploy_public_guard_files() as $gf) {
        $addFile($gf);
    }
    // Public directories
    foreach (nd_deploy_public_dirs() as $dirName) {
        $absDir = $root . DIRECTORY_SEPARATOR . $dirName;
        if (!@is_dir($absDir)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($absDir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $item) {
            if (!$item->isFile()) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($item->getPathname(), strlen($root) + 1));
            $addFile($rel);
        }
    }
    // Approved public upload files referenced by current release
    foreach (($export['referenced_files'] ?? []) as $uf) {
        if (!empty($uf['relative_path'])) {
            $addFile((string) $uf['relative_path']);
        }
    }
}

// 3. Scan staged build for forbidden secrets, localhost URLs, and old rf.gd domain
$scanErrors = [];
$forbiddenRegexes = [
    '#https?://(?:localhost|127\.0\.0\.1)(?::\d+)?#i' => 'Hardcoded localhost URL',
    '#[CD]:[/\\\\]xampp[/\\\\]htdocs#i' => 'Hardcoded XAMPP path',
    '#ndnakumcollege\.rf\.gd#i' => 'Old rf.gd production domain reference',
    '#SYNC_FTPS_PASSWORD\s*=\s*\S+#i' => 'Populated FTPS password',
    '#SYNC_WEBHOOK_SECRET\s*=\s*\S+#i' => 'Populated webhook secret',
];

foreach (array_keys($filesCopied) as $rel) {
    if (!preg_match('/\.(php|js|css|json|xml|txt|htaccess)$/i', $rel)) {
        continue;
    }
    // Skip checking forbidden-token regex inside server-side env/allowlist validators if any
    $content = (string) @file_get_contents($stagingDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel));
    foreach ($forbiddenRegexes as $rx => $label) {
        if (preg_match($rx, $content, $m)) {
            $scanErrors[] = "{$label} ('{$m[0]}') in {$rel}";
        }
    }
}

// Ensure no admin/sync/realtime/env files sneaked into staging
foreach (array_keys($filesCopied) as $rel) {
    if (preg_match('#^(admin|sync|realtime|database|scripts|tests|docs|backups)/#i', $rel)) {
        $scanErrors[] = "Private file leaked into public build: {$rel}";
    }
}

if (!empty($scanErrors)) {
    fwrite(STDERR, "BUILD SECURITY SCAN FAILED:\n");
    foreach ($scanErrors as $e) {
        fwrite(STDERR, " - {$e}\n");
    }
    exit(1);
}

// 4. Create clean ZIP archive (no secrets)
if (class_exists('ZipArchive')) {
    if (@is_file($zipPath)) {
        @unlink($zipPath);
    }
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        fwrite(STDERR, "Unable to create ZIP archive: {$zipPath}\n");
        exit(1);
    }
    foreach (array_keys($filesCopied) as $rel) {
        $abs = $stagingDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        $zip->addFile($abs, $rel);
    }
    // Ensure empty expected upload subdirectories exist in ZIP
    foreach (['uploads/syllabus/bca', 'uploads/syllabus/nursing', 'uploads/faculty', 'uploads/principal', 'uploads/activities'] as $ud) {
        $zip->addEmptyDir($ud);
    }
    $zip->close();
} else {
    fwrite(STDERR, "ZipArchive extension missing.\n");
    exit(1);
}

$zipSizeMb = round(((int) @filesize($zipPath)) / 1048576, 2);
$maxFileMb = round((empty($filesCopied) ? 0 : max($filesCopied)) / 1048576, 2);

echo json_encode([
    'ok' => true,
    'mode' => $isDelta ? 'delta' : 'full',
    'release_version' => (int) ($export['version'] ?? 0),
    'files_packaged' => count($filesCopied),
    'zip_path' => 'backups/deploy-builds/' . $zipName,
    'zip_size_mb' => $zipSizeMb,
    'largest_file_mb' => $maxFileMb,
    'skipped_oversized' => $skippedOversized,
    'security_scan' => 'CLEAN',
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit(0);

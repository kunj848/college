<?php
declare(strict_types=1);

/**
 * Nakum Admin Pro — CLI Storage & Uploads Backup Utility
 * Usage:
 *   php scripts/backup-storage.php
 *   php scripts/backup-storage.php --verify <path-to-zip>
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI access only.\n");
}

$root = dirname(__DIR__);
$storageDir = $root . DIRECTORY_SEPARATOR . 'storage';
$uploadsDir = $root . DIRECTORY_SEPARATOR . 'uploads';
$backupDir = $root . DIRECTORY_SEPARATOR . 'backups';

$args = array_slice($argv, 1);

if (($args[0] ?? '') === '--verify') {
    $zipPath = (string) ($args[1] ?? '');
    if ($zipPath === '' || !is_file($zipPath)) {
        fwrite(STDERR, "ERROR: Backup zip file not found.\n");
        exit(1);
    }
    if (!class_exists('ZipArchive')) {
        fwrite(STDERR, "ERROR: PHP ZipArchive extension is required.\n");
        exit(1);
    }
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        fwrite(STDERR, "ERROR: Unable to open backup archive.\n");
        exit(1);
    }
    $manifestRaw = $zip->getFromName('manifest.json');
    if ($manifestRaw === false) {
        $zip->close();
        fwrite(STDERR, "ERROR: Missing manifest.json inside backup.\n");
        exit(1);
    }
    $manifest = json_decode($manifestRaw, true);
    if (!is_array($manifest) || !is_array($manifest['files'] ?? null)) {
        $zip->close();
        fwrite(STDERR, "ERROR: Corrupt manifest.json.\n");
        exit(1);
    }
    $checked = 0;
    $failed = 0;
    foreach ($manifest['files'] as $entry) {
        $rel = (string) ($entry['path'] ?? '');
        $expected = (string) ($entry['sha256'] ?? '');
        $data = $zip->getFromName($rel);
        if ($data === false || !hash_equals($expected, hash('sha256', $data))) {
            fwrite(STDERR, "MISMATCH: {$rel}\n");
            $failed++;
        } else {
            $checked++;
        }
    }
    $zip->close();
    echo "VERIFY_COMPLETE checked={$checked} failed={$failed}\n";
    exit($failed === 0 ? 0 : 1);
}

if (!class_exists('ZipArchive')) {
    fwrite(STDERR, "ERROR: PHP ZipArchive extension is required to create backups.\n");
    exit(1);
}

if (!is_dir($backupDir)) {
    mkdir($backupDir, 0750, true);
}

$timestamp = gmdate('Ymd_His');
$zipFile = $backupDir . DIRECTORY_SEPARATOR . 'nakum_backup_' . $timestamp . '.zip';
$zip = new ZipArchive();
if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "ERROR: Failed to create archive at {$zipFile}\n");
    exit(1);
}

$manifest = [
    'created_at' => gmdate('c'),
    'app' => 'Nakum Admin Pro',
    'files' => [],
];

$addTree = static function (string $baseDir, string $prefix) use ($zip, &$manifest): void {
    if (!is_dir($baseDir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($baseDir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $abs = $file->getPathname();
        $rel = $prefix . '/' . str_replace('\\', '/', substr($abs, strlen($baseDir) + 1));
        $zip->addFile($abs, $rel);
        $manifest['files'][] = [
            'path' => $rel,
            'bytes' => $file->getSize(),
            'sha256' => hash_file('sha256', $abs),
        ];
    }
};

$addTree($storageDir, 'storage');
$addTree($uploadsDir, 'uploads');
$zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
$zip->close();

echo "BACKUP_CREATED path={$zipFile} files=" . count($manifest['files']) . " bytes=" . filesize($zipFile) . "\n";

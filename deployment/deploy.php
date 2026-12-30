<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Explicit FTPS Production Deployer (CLI-only)
 * Uploads allowlisted staging-public/ contents directly into /ndnakuminstitute.ct.ws/htdocs/
 * Supports --dry-run (preview only, zero modifications).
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

require_once $root . '/sync/sync-config.php';
require_once $root . '/sync/ftps-client.php';
require_once $root . '/sync/webhook-client.php';
require_once $root . '/sync/sync-queue.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$cfg = nd_sync_config(true);

$rootCheck = nd_sync_verify_target_domain_root($cfg);
if (empty($rootCheck['ok'])) {
    fwrite(STDERR, $rootCheck['message'] . "\n");
    exit(1);
}

$stagingDir = $root . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'deploy-builds' . DIRECTORY_SEPARATOR . 'staging-public';
if (!@is_dir($stagingDir)) {
    fwrite(STDERR, "Staging build missing. Run deployment/build-public.php first.\n");
    exit(1);
}

$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($stagingDir, FilesystemIterator::SKIP_DOTS));
foreach ($it as $item) {
    if (!$item->isFile()) {
        continue;
    }
    $rel = str_replace('\\', '/', substr($item->getPathname(), strlen($stagingDir) + 1));
    $files[] = ['rel' => $rel, 'abs' => $item->getPathname(), 'size' => (int) $item->getSize()];
}

// Defer data/manifest.json until very last for atomic activation
usort($files, static function (array $a, array $b): int {
    $am = ($a['rel'] === 'data/manifest.json') ? 1 : 0;
    $bm = ($b['rel'] === 'data/manifest.json') ? 1 : 0;
    return $am <=> $bm;
});

if ($dryRun) {
    echo json_encode([
        'ok' => true,
        'dry_run' => true,
        'target_root' => $cfg['remote_root'],
        'mode' => $cfg['mode'],
        'files_to_upload' => count($files),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}

if (empty($cfg['enabled']) || ($cfg['mode'] !== 'local_staging' && ($cfg['host'] === '' || $cfg['username'] === '' || $cfg['password'] === ''))) {
    fwrite(STDERR, "FTPS deployment blocked: credentials not configured or SYNC_ENABLED=false.\n");
    fwrite(STDERR, "Run scripts/configure-sync-secrets.ps1 locally first (never paste passwords into chat).\n");
    exit(2);
}

$uploaded = 0;
foreach ($files as $f) {
    $res = nd_sync_ftps_upload_file($cfg, $f['abs'], $f['rel']);
    if (empty($res['ok'])) {
        fwrite(STDERR, "UPLOAD FAILED for {$f['rel']}: " . (string) ($res['error'] ?? 'Unknown error') . "\n");
        exit(1);
    }
    $uploaded++;
}

$manPath = $stagingDir . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'manifest.json';
if (@is_file($manPath)) {
    $man = json_decode((string) @file_get_contents($manPath), true);
    if (is_array($man)) {
        $wh = nd_sync_send_publish_webhook(
            $cfg,
            (int) ($man['version'] ?? 1),
            is_array($man['changed_modules'] ?? null) ? $man['changed_modules'] : ['home'],
            (string) ($man['published_at'] ?? gmdate('c')),
            nd_sync_uuid_v4()
        );
        echo "WEBHOOK: " . json_encode($wh, JSON_UNESCAPED_SLASHES) . PHP_EOL;
    }
}

echo json_encode([
    'ok' => true,
    'target_root' => $cfg['remote_root'],
    'files_uploaded' => $uploaded,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit(0);

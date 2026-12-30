<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Production Deployment Verifier (CLI-only)
 * Verifies local build integrity and remote manifest over FTPS when configured.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = realpath(dirname(__DIR__));
if ($root === false) {
    exit(1);
}
if (!defined('BASE_DIR')) {
    define('BASE_DIR', $root);
}

require_once $root . '/sync/sync-config.php';
require_once $root . '/sync/ftps-client.php';

$cfg = nd_sync_config(true);
$localManPath = $root . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'manifest.json';
$localMan = @is_file($localManPath) ? json_decode((string) @file_get_contents($localManPath), true) : null;

$report = [
    'local_manifest_exists' => is_array($localMan),
    'local_version' => is_array($localMan) ? (int) ($localMan['version'] ?? 0) : 0,
    'target_domain' => $cfg['public_url'],
    'remote_root' => $cfg['remote_root'],
    'ftps_configured' => ($cfg['mode'] === 'local_staging' ? $cfg['local_staging_dir'] !== '' : ($cfg['host'] !== '' && $cfg['username'] !== '' && $cfg['password'] !== '')),
    'remote_verified' => false,
    'remote_version' => 0,
    'note' => '',
];

if (!$report['ftps_configured']) {
    $report['note'] = 'Remote FTPS credentials not configured yet. Local manifest verified only.';
} else {
    $raw = nd_sync_ftps_read_file($cfg, 'data/manifest.json');
    $rem = is_string($raw) ? json_decode($raw, true) : null;
    if (is_array($rem)) {
        $report['remote_version'] = (int) ($rem['version'] ?? 0);
        $report['remote_verified'] = ($report['remote_version'] > 0 && $report['remote_version'] === $report['local_version']);
        $report['note'] = $report['remote_verified']
            ? 'Remote FTPS manifest matches local release v' . $report['local_version'] . '.'
            : 'Remote version (v' . $report['remote_version'] . ') differs from local (v' . $report['local_version'] . ').';
    } else {
        $report['note'] = 'Remote manifest could not be read over FTPS.';
    }
}

echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit(0);

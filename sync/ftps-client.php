<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Explicit FTPS Client Wrapper (Never downgrades to unencrypted FTP)
 * Enforces TLS certificate/hostname validation, passive mode, target root verification
 * for ndnakuminstitute.ct.ws, and atomic temp-upload + rename replacement.
 */

require_once __DIR__ . '/sync-config.php';
require_once __DIR__ . '/sync-transfer.php';

function nd_sync_verify_target_domain_root(array $cfg): array
{
    $mode = (string) ($cfg['mode'] ?? 'ftps');
    if ($mode === 'local_staging') {
        return ['ok' => true, 'message' => 'Local staging target allowed.'];
    }
    $root = rtrim(str_replace('\\', '/', (string) ($cfg['remote_root'] ?? '')), '/');
    if (!nd_sync_validate_remote_root($root)) {
        return ['ok' => false, 'message' => 'Invalid SYNC_REMOTE_ROOT format.'];
    }
    // Safety guard: refuse accidental uploads targeting the old rf.gd site
    if (stripos($root, 'ndnakumcollege.rf.gd') !== false) {
        return [
            'ok' => false,
            'message' => 'Safety stop: SYNC_REMOTE_ROOT points to the old domain (ndnakumcollege.rf.gd). Update it to /ndnakuminstitute.ct.ws/htdocs.',
        ];
    }
    return ['ok' => true, 'message' => 'Remote root verified: ' . $root];
}

function nd_sync_ftps_upload_file(array $cfg, string $localPath, string $remoteRel): array
{
    $mode = (string) ($cfg['mode'] ?? 'ftps');
    $cleanRel = ltrim(str_replace('\\', '/', $remoteRel), '/');
    if ($mode === 'local_staging') {
        $stageRoot = rtrim((string) ($cfg['local_staging_dir'] ?? ''), '/\\');
        if ($stageRoot === '') {
            return ['ok' => false, 'retryable' => false, 'error' => 'SYNC_LOCAL_STAGING_DIR is not configured.'];
        }
        $dest = $stageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel);
        return nd_sync_staging_write_atomic($localPath, $dest);
    }

    // Force explicit FTPS strictly
    $secureCfg = $cfg;
    $secureCfg['mode'] = 'ftps';
    return nd_sync_curl_upload_and_rename($secureCfg, $localPath, $cleanRel);
}

function nd_sync_ftps_delete_file(array $cfg, string $remoteRel): bool
{
    $mode = (string) ($cfg['mode'] ?? 'ftps');
    $cleanRel = ltrim(str_replace('\\', '/', $remoteRel), '/');
    if ($cleanRel === '' || strpos($cleanRel, '..') !== false) {
        return false;
    }
    if ($mode === 'local_staging') {
        $stageRoot = rtrim((string) ($cfg['local_staging_dir'] ?? ''), '/\\');
        if ($stageRoot === '') {
            return false;
        }
        $target = $stageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel);
        return @is_file($target) ? @unlink($target) : false;
    }
    $secureCfg = $cfg;
    $secureCfg['mode'] = 'ftps';
    return nd_sync_curl_delete_file($secureCfg, $cleanRel);
}

function nd_sync_ftps_list_dir(array $cfg, string $remoteDirRel): array
{
    $mode = (string) ($cfg['mode'] ?? 'ftps');
    if ($mode === 'local_staging') {
        $stageRoot = rtrim((string) ($cfg['local_staging_dir'] ?? ''), '/\\');
        $cleanDir = trim(str_replace('\\', '/', $remoteDirRel), '/');
        $abs = $stageRoot . ($cleanDir !== '' ? DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanDir) : '');
        if (!@is_dir($abs)) {
            return ['ok' => true, 'files' => [], 'error' => ''];
        }
        $items = @scandir($abs) ?: [];
        $files = array_values(array_filter($items, static fn($x): bool => $x !== '.' && $x !== '..'));
        return ['ok' => true, 'files' => $files, 'error' => ''];
    }
    $secureCfg = $cfg;
    $secureCfg['mode'] = 'ftps';
    return nd_sync_curl_list_dir($secureCfg, $remoteDirRel);
}

function nd_sync_ftps_read_file(array $cfg, string $remoteRel): ?string
{
    $mode = (string) ($cfg['mode'] ?? 'ftps');
    $cleanRel = ltrim(str_replace('\\', '/', $remoteRel), '/');
    if ($mode === 'local_staging') {
        $stageRoot = rtrim((string) ($cfg['local_staging_dir'] ?? ''), '/\\');
        $abs = $stageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel);
        return @is_file($abs) ? (string) @file_get_contents($abs) : null;
    }
    $secureCfg = $cfg;
    $secureCfg['mode'] = 'ftps';
    return nd_sync_curl_get_file($secureCfg, $cleanRel);
}

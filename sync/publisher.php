<?php
declare(strict_types=1);

/**
 * N.D. Nakum Institute of Nursing & B.C.A.
 * Unified Multi-Module Atomic Release Publisher & Rollback Engine
 * Uploads changed assets -> versioned release JSON -> atomic data/manifest.json swap
 * -> verifies release -> triggers signed HMAC-SHA256 webhook independently.
 */

require_once __DIR__ . '/sync-config.php';
require_once __DIR__ . '/sync-logger.php';
require_once __DIR__ . '/sync-retry.php';
require_once __DIR__ . '/sync-queue.php';
require_once __DIR__ . '/exporter.php';
require_once __DIR__ . '/ftps-client.php';
require_once __DIR__ . '/webhook-client.php';

function nd_sync_publish_site_release(bool $forceFull = false, array $testHooks = []): array
{
    $cfg = nd_sync_config(true);
    if (empty($cfg['enabled'])) {
        return ['ok' => false, 'status' => 'DISABLED', 'message' => 'Auto-sync is disabled.'];
    }

    $rootCheck = nd_sync_verify_target_domain_root($cfg);
    if (empty($rootCheck['ok'])) {
        return ['ok' => false, 'status' => 'FAILED', 'retryable' => false, 'error' => (string) $rootCheck['message'], 'message' => (string) $rootCheck['message']];
    }

    $net = nd_sync_check_network($cfg);
    if (empty($net['reachable'])) {
        nd_storage_mutate('sync_state.json', static function (array &$state) use ($net): array {
            $state['last_attempt_at'] = gmdate('c');
            $state['last_status'] = 'OFFLINE';
            $state['last_message'] = 'Internet unavailable. Changes saved locally.';
            $state['last_error'] = (string) ($net['message'] ?? '');
            $state['updated_at'] = gmdate('c');
            return ['ok' => true];
        });
        return ['ok' => false, 'status' => 'OFFLINE', 'retryable' => true, 'message' => 'Internet unavailable. Changes saved locally.', 'error' => (string) ($net['message'] ?? '')];
    }

    $state = nd_storage_read_json('sync_state.json');
    $targetVer = max(nd_sync_next_release_version(), ((int) ($state['published_version'] ?? 0)) + 1);
    $export = nd_sync_export_release($targetVer);
    if (empty($export['ok'])) {
        return [
            'ok' => false,
            'status' => 'FAILED',
            'retryable' => false,
            'error' => (string) ($export['error'] ?? 'Release validation failed.'),
            'message' => 'Validation failed. Release not published.',
        ];
    }

    if (!empty($testHooks['simulate_auth_failure'])) {
        $errMsg = nd_sync_redact_secrets('FTPS authentication failed (simulated). Password was ' . $cfg['password']);
        return ['ok' => false, 'status' => 'FAILED', 'retryable' => false, 'error' => $errMsg, 'message' => 'Authentication failed.'];
    }

    $version = (int) $export['version'];
    $prevFiles = is_array($state['remote_files'] ?? null) ? $state['remote_files'] : [];
    $newFiles = [];
    $uploaded = 0;
    $skipped = 0;
    $deleted = 0;
    $lastDoc = (string) ($state['last_uploaded_doc'] ?? '');

    // 1. Upload changed or new public assets (PDFs & approved photos)
    foreach ($export['referenced_files'] as $f) {
        $rel = (string) ($f['relative_path'] ?? '');
        $sha = (string) ($f['sha256'] ?? '');
        $size = (int) ($f['size'] ?? 0);
        $localPath = (string) ($f['local_path'] ?? '');

        $unchanged = !$forceFull
            && isset($prevFiles[$rel])
            && is_array($prevFiles[$rel])
            && (string) ($prevFiles[$rel]['sha256'] ?? '') === $sha
            && (int) ($prevFiles[$rel]['size'] ?? -1) === $size;

        if ($unchanged) {
            $skipped++;
            $newFiles[$rel] = $prevFiles[$rel];
            continue;
        }

        $up = nd_sync_ftps_upload_file($cfg, $localPath, $rel);
        if (empty($up['ok'])) {
            return [
                'ok' => false,
                'status' => 'RETRYING',
                'retryable' => !empty($up['retryable']),
                'error' => (string) ($up['error'] ?? 'Asset upload failed: ' . basename($rel)),
                'message' => 'Synchronization failed. Automatic retry scheduled.',
                'files_uploaded' => $uploaded,
                'files_skipped' => $skipped,
            ];
        }
        $uploaded++;
        $lastDoc = basename($rel);
        $newFiles[$rel] = ['sha256' => $sha, 'size' => $size, 'stored_filename' => basename($rel)];
    }

    if (!empty($testHooks['interrupt_after_assets'])) {
        return [
            'ok' => false,
            'status' => 'RETRYING',
            'retryable' => true,
            'error' => 'Simulated interruption before manifest swap.',
            'message' => 'Upload interrupted. Previous live release preserved.',
            'files_uploaded' => $uploaded,
            'files_skipped' => $skipped,
        ];
    }

    // 2. Upload versioned module JSON snapshots
    foreach ($export['release_json_files'] as $jf) {
        $up = nd_sync_ftps_upload_file($cfg, (string) $jf['local_path'], (string) $jf['relative_path']);
        if (empty($up['ok'])) {
            return [
                'ok' => false,
                'status' => 'RETRYING',
                'retryable' => !empty($up['retryable']),
                'error' => (string) ($up['error'] ?? 'Snapshot upload failed.'),
                'message' => 'Synchronization failed. Previous live release preserved.',
                'files_uploaded' => $uploaded,
                'files_skipped' => $skipped,
            ];
        }
        $uploaded++;
    }

    // 3. Upload legacy data/bca/repository-v<N>.json for backwards compatibility
    if (!empty($export['bca_legacy_export']) && is_array($export['bca_legacy_export'])) {
        $legacy = $export['bca_legacy_export'];
        nd_sync_ftps_upload_file($cfg, (string) $legacy['repository_path'], 'data/bca/' . (string) $legacy['repository_file']);
    }

    // 3b. Remote version conflict guard: refuse to silently overwrite a newer remote release
    if (!$forceFull) {
        $existingRemoteManRaw = nd_sync_ftps_read_file($cfg, 'data/manifest.json');
        if (is_string($existingRemoteManRaw) && $existingRemoteManRaw !== '') {
            $existingRemoteMan = json_decode($existingRemoteManRaw, true);
            $remoteVer = is_array($existingRemoteMan) ? (int) ($existingRemoteMan['version'] ?? 0) : 0;
            if ($remoteVer > $version) {
                return [
                    'ok' => false,
                    'status' => 'FAILED',
                    'retryable' => false,
                    'error' => "Conflict detected: remote release v{$remoteVer} is newer than local v{$version}. Run Full Sync only after reviewing remote data.",
                    'message' => 'Conflict detected. Newer remote release preserved.',
                    'files_uploaded' => $uploaded,
                    'files_skipped' => $skipped,
                ];
            }
        }
    }

    // 4. Atomically publish data/manifest.json LAST
    $manUp = nd_sync_ftps_upload_file($cfg, (string) $export['manifest_path'], 'data/manifest.json');
    if (empty($manUp['ok'])) {
        return [
            'ok' => false,
            'status' => 'RETRYING',
            'retryable' => !empty($manUp['retryable']),
            'error' => (string) ($manUp['error'] ?? 'Failed to publish site manifest.'),
            'message' => 'Manifest publish failed. Previous release remains active.',
        ];
    }
    $uploaded++;

    if (!empty($export['bca_legacy_export']) && is_array($export['bca_legacy_export'])) {
        nd_sync_ftps_upload_file($cfg, (string) $export['bca_legacy_export']['manifest_path'], 'data/bca/manifest.json');
    }

    // 5. Remove obsolete remote files ONLY after manifest is live
    // On production FTPS, permanent remote deletion requires explicit SYNC_ALLOW_REMOTE_DELETE=true.
    if (($cfg['mode'] ?? '') === 'local_staging' || !empty($cfg['allow_remote_delete'])) {
        foreach (array_keys($prevFiles) as $oldRel) {
            if (!isset($newFiles[$oldRel]) && preg_match('#^uploads/(?:syllabus/bca|syllabus/nursing|faculty|principal|activities)/[A-Za-z0-9._\-]+$#i', $oldRel)) {
                if (nd_sync_ftps_delete_file($cfg, $oldRel)) {
                    $deleted++;
                }
            }
        }
    }

    // 6. Verify published manifest over FTPS read-back
    $remoteManRaw = nd_sync_ftps_read_file($cfg, 'data/manifest.json');
    $remoteMan = is_string($remoteManRaw) ? json_decode($remoteManRaw, true) : null;
    $ftpsVerified = (is_array($remoteMan) && (int) ($remoteMan['version'] ?? 0) === $version);

    // 7. Trigger signed HMAC-SHA256 webhook to Cloudflare Worker independently
    $changedModules = is_array($export['changed_modules'] ?? null) ? $export['changed_modules'] : nd_sync_all_module_names();
    $eventUuid = nd_sync_uuid_v4();
    $whRes = nd_sync_send_publish_webhook(
        $cfg,
        $version,
        $changedModules,
        (string) ($export['manifest']['published_at'] ?? gmdate('c')),
        $eventUuid,
        $testHooks
    );

    $webhookStatus = (string) ($whRes['status'] ?? 'UNCONFIGURED');
    $browserVerified = false;
    $verifyNote = 'Published via FTPS. Production browser verification pending.';
    if ($cfg['mode'] === 'local_staging' && $ftpsVerified) {
        $browserVerified = true;
        $verifyNote = 'Staged release v' . $version . ' verified.';
    }

    $overallStatus = !$ftpsVerified
        ? 'FAILED'
        : ($webhookStatus === 'NOTIFY_PENDING' ? 'NOTIFY_PENDING' : 'SUCCESS');

    $msg = !$ftpsVerified
        ? 'Published manifest read-back verification failed.'
        : ($webhookStatus === 'NOTIFY_PENDING'
            ? 'Published. Real-time notification pending.'
            : ($browserVerified ? 'Website published successfully.' : 'Website published. Production browser verification pending.'));

    $now = gmdate('c');
    nd_storage_mutate('sync_state.json', static function (array &$st) use (
        $version, $newFiles, $lastDoc, $browserVerified, $verifyNote,
        $webhookStatus, $changedModules, $eventUuid, $whRes, $overallStatus, $msg, $now
    ): array {
        if ($version >= (int) ($st['published_version'] ?? 0)) {
            $st['published_version'] = $version;
            $st['local_version'] = max((int) ($st['local_version'] ?? 0), $version);
            $st['remote_files'] = $newFiles;
        }
        $st['last_success_at'] = $now;
        $st['last_attempt_at'] = $now;
        $st['last_status'] = $overallStatus;
        $st['last_message'] = $msg;
        $st['last_error'] = ($webhookStatus === 'NOTIFY_PENDING') ? (string) ($whRes['error'] ?? '') : '';
        $st['live_verified'] = $browserVerified;
        $st['live_verify_note'] = $verifyNote;
        $st['webhook_status'] = $webhookStatus;
        $st['pending_webhook'] = ($webhookStatus === 'NOTIFY_PENDING') ? [
            'version' => $version,
            'modules' => $changedModules,
            'event_uuid' => $eventUuid,
            'published_at' => $now,
        ] : null;
        if ($lastDoc !== '') {
            $st['last_uploaded_doc'] = $lastDoc;
        }
        $st['updated_at'] = $now;
        return ['ok' => true];
    });

    nd_sync_append_history([
        'event_uuid' => $eventUuid,
        'module_name' => implode(',', array_slice($changedModules, 0, 4)),
        'operation_type' => $forceFull ? 'FULL_SYNC' : 'PUBLISH',
        'content_version' => $version,
        'status' => $overallStatus === 'NOTIFY_PENDING' ? 'SUCCESS' : ($ftpsVerified ? 'SUCCESS' : 'FAILED'),
        'files_uploaded' => $uploaded,
        'files_skipped' => $skipped,
        'files_deleted' => $deleted,
        'live_verified' => $browserVerified,
        'webhook_delivered' => !empty($whRes['ok']),
        'message' => $msg,
        'error_detail' => (string) ($whRes['error'] ?? ''),
    ]);

    return [
        'ok' => $ftpsVerified,
        'status' => $overallStatus,
        'version' => $version,
        'changed_modules' => $changedModules,
        'files_uploaded' => $uploaded,
        'files_skipped' => $skipped,
        'files_deleted' => $deleted,
        'webhook_status' => $webhookStatus,
        'live_verified' => $browserVerified,
        'message' => $msg,
    ];
}

function nd_sync_retry_pending_webhook(array $testHooks = []): array
{
    $cfg = nd_sync_config(true);
    $state = nd_storage_read_json('sync_state.json');
    $pw = is_array($state['pending_webhook'] ?? null) ? $state['pending_webhook'] : null;
    if ($pw === null) {
        return ['ok' => true, 'status' => 'NONE', 'message' => 'No pending webhook notification.'];
    }

    $whRes = nd_sync_send_publish_webhook(
        $cfg,
        (int) ($pw['version'] ?? 0),
        is_array($pw['modules'] ?? null) ? $pw['modules'] : ['home'],
        (string) ($pw['published_at'] ?? gmdate('c')),
        (string) ($pw['event_uuid'] ?? ''),
        $testHooks
    );

    if (!empty($whRes['ok'])) {
        nd_storage_mutate('sync_state.json', static function (array &$st): array {
            $st['webhook_status'] = 'SUCCESS';
            $st['pending_webhook'] = null;
            $st['last_status'] = 'SUCCESS';
            $st['last_error'] = '';
            $st['last_message'] = 'Website published and real-time notification delivered.';
            $st['updated_at'] = gmdate('c');
            return ['ok' => true];
        });
    }

    return $whRes;
}

function nd_sync_rollback_release(?int $targetVersion = null): array
{
    $relRoot = nd_sync_releases_dir();
    $dirs = glob($relRoot . DIRECTORY_SEPARATOR . 'v*', GLOB_ONLYDIR) ?: [];
    if (empty($dirs)) {
        return ['ok' => false, 'message' => 'No local release backups available for rollback.'];
    }

    $versions = [];
    foreach ($dirs as $d) {
        if (preg_match('/^v(\d+)$/', basename($d), $m)) {
            $versions[] = (int) $m[1];
        }
    }
    rsort($versions);

    $currentManPath = BASE_DIR . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'manifest.json';
    $currVer = 0;
    if (@is_file($currentManPath)) {
        $cm = json_decode((string) @file_get_contents($currentManPath), true);
        if (is_array($cm)) {
            $currVer = (int) ($cm['version'] ?? 0);
        }
    }

    $chosen = null;
    if ($targetVersion !== null && in_array($targetVersion, $versions, true)) {
        $chosen = $targetVersion;
    } else {
        foreach ($versions as $v) {
            if ($v < $currVer) {
                $chosen = $v;
                break;
            }
        }
    }

    if ($chosen === null) {
        return ['ok' => false, 'message' => 'No earlier release version available to restore.'];
    }

    $chosenDir = $relRoot . DIRECTORY_SEPARATOR . 'v' . $chosen;
    $modules = [];
    $hashes = [];
    foreach (nd_sync_all_module_names() as $mName) {
        $mf = $chosenDir . DIRECTORY_SEPARATOR . $mName . '.json';
        if (!@is_file($mf)) {
            continue;
        }
        $hash = substr((string) @hash_file('sha256', $mf), 0, 16);
        $hashes[$mName] = $hash;
        $modules[$mName] = [
            'version' => $chosen,
            'hash' => $hash,
            'file' => 'releases/v' . $chosen . '/' . $mName . '.json',
        ];
    }

    if (empty($modules)) {
        return ['ok' => false, 'message' => "Release v{$chosen} snapshot directory is empty."];
    }

    $cfg = nd_sync_config(true);
    $newManifest = [
        'version' => $chosen,
        'published_at' => gmdate('c'),
        'release_dir' => 'releases/v' . $chosen,
        'content_hash' => substr(hash('sha256', (string) json_encode($hashes)), 0, 16),
        'changed_modules' => array_keys($modules),
        'modules' => $modules,
        'rolled_back_from' => $currVer,
        'websocket_url' => (string) ($cfg['websocket_url'] ?? ''),
        'poll_interval' => max(10, min(300, (int) ($cfg['poll_interval'] ?? 30))),
    ];

    if (!nd_storage_write_atomic($currentManPath, $newManifest)) {
        return ['ok' => false, 'message' => 'Failed to update local data/manifest.json.'];
    }

    // Push rolled-back manifest remotely when sync is enabled
    $remoteNote = '';
    if (!empty($cfg['enabled'])) {
        $up = nd_sync_ftps_upload_file($cfg, $currentManPath, 'data/manifest.json');
        if (!empty($up['ok'])) {
            nd_sync_send_publish_webhook($cfg, $chosen, array_keys($modules), $newManifest['published_at'], nd_sync_uuid_v4());
            $remoteNote = ' Remote manifest updated.';
        } else {
            $remoteNote = ' Local manifest rolled back; remote update failed: ' . (string) ($up['error'] ?? '');
        }
    }

    nd_sync_append_history([
        'event_uuid' => nd_sync_uuid_v4(),
        'module_name' => 'all',
        'operation_type' => 'ROLLBACK',
        'content_version' => $chosen,
        'status' => 'SUCCESS',
        'files_uploaded' => 0,
        'files_skipped' => 0,
        'files_deleted' => 0,
        'live_verified' => false,
        'message' => "Rolled back from v{$currVer} to v{$chosen}.{$remoteNote}",
        'error_detail' => '',
    ]);

    return [
        'ok' => true,
        'restored_version' => $chosen,
        'previous_version' => $currVer,
        'message' => "Restored release v{$chosen} (previous: v{$currVer}).{$remoteNote}",
    ];
}

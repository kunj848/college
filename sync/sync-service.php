<?php
declare(strict_types=1);

/**
 * N.D. Nakum College — High-Level BCA Repository Synchronization Service
 * Coordinates local snapshot exports, transactional queueing, background CLI
 * worker launching, locked execution, initial migration preview, and status reporting.
 */

require_once __DIR__ . '/sync-config.php';
require_once __DIR__ . '/sync-logger.php';
require_once __DIR__ . '/sync-validator.php';
require_once __DIR__ . '/sync-export.php';
require_once __DIR__ . '/sync-retry.php';
require_once __DIR__ . '/sync-queue.php';
require_once __DIR__ . '/sync-transfer.php';
require_once __DIR__ . '/exporter.php';
require_once __DIR__ . '/publisher.php';

function nd_sync_enqueue_bca_event(string $operationType, string $recordId = ''): array
{
    $cfg = nd_sync_config();
    $export = nd_sync_export_bca_snapshot();
    $exportedVer = !empty($export['ok']) ? (int) ($export['version'] ?? 0) : null;

    if (empty($export['ok'])) {
        nd_sync_log('ERROR', 'export_failed', 'Snapshot export validation failed after CRUD event.', [
            'op' => $operationType,
            'record_id' => $recordId,
            'error' => (string) ($export['error'] ?? ''),
        ]);
    }

    $enq = nd_sync_enqueue_job($operationType, $recordId, 'bca_repository', $exportedVer);
    if (empty($enq['ok'])) {
        return [
            'ok' => false,
            'queued' => false,
            'enabled' => (bool) $cfg['enabled'],
            'error' => (string) ($enq['error'] ?? 'Failed to enqueue sync event.'),
            'status_message' => 'Saved locally. Sync queue error — retry from BCA Repository.',
        ];
    }

    $job = $enq['job'];
    nd_sync_log('INFO', 'enqueued', 'BCA sync event queued.', [
        'op' => (string) ($job['operation_type'] ?? ''),
        'record_id' => $recordId,
        'version' => (int) ($job['content_version'] ?? 0),
        'coalesced' => !empty($enq['coalesced']),
    ]);

    return [
        'ok' => true,
        'queued' => true,
        'enabled' => (bool) $cfg['enabled'],
        'version' => (int) ($job['content_version'] ?? 0),
        'event_uuid' => (string) ($job['event_uuid'] ?? ''),
        'status_message' => !empty($cfg['enabled'])
            ? 'Saved locally. Synchronization queued.'
            : 'Saved locally. Auto-sync is disabled.',
    ];
}

function nd_sync_trigger_background(): array
{
    $cfg = nd_sync_config();
    if (empty($cfg['enabled'])) {
        return ['triggered' => false, 'reason' => 'disabled'];
    }

    $phpBin = nd_sync_resolve_php_binary();
    $workerPath = __DIR__ . DIRECTORY_SEPARATOR . 'sync-worker.php';
    if (!@is_file($workerPath)) {
        return ['triggered' => false, 'reason' => 'worker_missing'];
    }

    // Never pass secrets in CLI command arguments
    if (stripos(PHP_OS_FAMILY, 'Windows') === 0) {
        $cmd = 'start "" /B ' . escapeshellarg($phpBin) . ' -f ' . escapeshellarg($workerPath) . ' > NUL 2>&1';
        $handle = @popen($cmd, 'r');
        if ($handle !== false) {
            @pclose($handle);
            return ['triggered' => true, 'method' => 'windows_popen'];
        }
        return ['triggered' => false, 'reason' => 'spawn_failed'];
    }

    $cmd = escapeshellarg($phpBin) . ' -f ' . escapeshellarg($workerPath) . ' > /dev/null 2>&1 &';
    @exec($cmd);
    return ['triggered' => true, 'method' => 'unix_bg'];
}

function nd_sync_run_worker_once(bool $forceFull = false, int $maxJobs = 5, array $testHooks = []): array
{
    $cfg = nd_sync_config(true);
    if (empty($cfg['enabled'])) {
        return [
            'ok' => false,
            'status' => 'DISABLED',
            'processed' => 0,
            'message' => 'Auto-sync is disabled. Enable it in your protected sync.env configuration.',
        ];
    }

    nd_storage_ensure_dir();
    $lockPath = nd_storage_path('sync_worker.lock');
    $lockFp = @fopen($lockPath, 'c+b');
    if ($lockFp === false) {
        return ['ok' => false, 'status' => 'LOCK_ERROR', 'processed' => 0, 'message' => 'Unable to open worker lock file.'];
    }

    if (!@flock($lockFp, LOCK_EX | LOCK_NB)) {
        @fclose($lockFp);
        return ['ok' => true, 'status' => 'BUSY', 'processed' => 0, 'message' => 'Another sync worker is already running.'];
    }

    try {
        nd_sync_recover_stale_jobs(300);

        $net = nd_sync_check_network($cfg);
        if (empty($net['reachable'])) {
            nd_storage_mutate('sync_state.json', static function (array &$state) use ($net): array {
                $state['last_attempt_at'] = gmdate('c');
                $state['last_status'] = 'OFFLINE';
                $state['last_message'] = 'Internet unavailable. Changes are queued.';
                $state['last_error'] = (string) ($net['message'] ?? '');
                $state['updated_at'] = gmdate('c');
                return ['ok' => true];
            });
            nd_sync_log('WARN', 'offline', 'Sync worker paused; remote host unreachable.', ['detail' => (string) ($net['message'] ?? '')]);
            return [
                'ok' => false,
                'status' => 'OFFLINE',
                'processed' => 0,
                'message' => 'Internet unavailable. Changes are queued.',
                'error' => (string) ($net['message'] ?? ''),
            ];
        }

        $processed = 0;
        $lastResult = null;

        while ($processed < max(1, $maxJobs)) {
            $job = nd_sync_claim_next_job();
            if ($job === null) {
                break;
            }
            $processed++;
            $eventUuid = (string) ($job['event_uuid'] ?? '');
            $jobModule = strtolower(trim((string) ($job['module_name'] ?? 'bca_repository')));
            $jobVer = (int) ($job['content_version'] ?? 0);
            $jobIsFull = $forceFull || (($job['operation_type'] ?? '') === 'FULL_SYNC');

            // Multi-module live site release path (bca, nursing, faculty, principal, activities, notices, home, settings)
            if ($jobModule !== 'bca_repository') {
                $pubRes = nd_sync_publish_site_release($jobIsFull, $testHooks);
                if (empty($pubRes['ok'])) {
                    $err = (string) ($pubRes['error'] ?? $pubRes['message'] ?? 'Multi-module release publish failed.');
                    $retryable = array_key_exists('retryable', $pubRes) ? (bool) $pubRes['retryable'] : true;
                    $failRes = nd_sync_fail_job($eventUuid, $err, $retryable);
                    nd_sync_log('ERROR', 'release_failed', $err, ['event_uuid' => $eventUuid, 'module' => $jobModule, 'retryable' => $retryable]);
                    $lastResult = ['ok' => false, 'status' => $failRes['status'], 'message' => $failRes['message'], 'error' => $failRes['error']];
                    break;
                }
                nd_sync_complete_job($eventUuid, $pubRes);
                nd_sync_log('INFO', 'release_published', (string) ($pubRes['message'] ?? 'Website release published.'), [
                    'event_uuid' => $eventUuid,
                    'module' => $jobModule,
                    'version' => (int) ($pubRes['version'] ?? 0),
                    'uploaded' => (int) ($pubRes['files_uploaded'] ?? 0),
                    'skipped' => (int) ($pubRes['files_skipped'] ?? 0),
                    'deleted' => (int) ($pubRes['files_deleted'] ?? 0),
                    'webhook_status' => (string) ($pubRes['webhook_status'] ?? ''),
                ]);
                $lastResult = $pubRes;
                continue;
            }

            // Legacy BCA-only snapshot path (preserves full compatibility with scripts/test-sync.php)
            $state = nd_storage_read_json('sync_state.json');
            $targetVer = max($jobVer, (int) ($state['local_version'] ?? 0), (int) ($state['published_version'] ?? 0) + ($processed === 1 ? 0 : 1));
            $export = nd_sync_export_bca_snapshot($targetVer > 0 ? $targetVer : null);

            if (empty($export['ok'])) {
                $err = (string) ($export['error'] ?? 'Snapshot validation failed.');
                $failRes = nd_sync_fail_job($eventUuid, $err, false);
                nd_sync_log('ERROR', 'validation_failed', $err, ['event_uuid' => $eventUuid]);
                $lastResult = ['ok' => false, 'status' => $failRes['status'], 'message' => $failRes['message'], 'error' => $failRes['error']];
                break;
            }

            $transferRes = nd_sync_transfer_publish($cfg, $export, $state, $jobIsFull, $testHooks);
            if (empty($transferRes['ok'])) {
                $err = (string) ($transferRes['error'] ?? 'Transfer failed.');
                $retryable = array_key_exists('retryable', $transferRes) ? (bool) $transferRes['retryable'] : true;
                $failRes = nd_sync_fail_job($eventUuid, $err, $retryable);
                nd_sync_log('ERROR', 'transfer_failed', $err, ['event_uuid' => $eventUuid, 'retryable' => $retryable]);
                $lastResult = ['ok' => false, 'status' => $failRes['status'], 'message' => $failRes['message'], 'error' => $failRes['error']];
                break;
            }

            nd_sync_complete_job($eventUuid, $transferRes);
            nd_sync_log('INFO', 'published', (string) ($transferRes['message'] ?? 'Published'), [
                'event_uuid' => $eventUuid,
                'version' => (int) ($transferRes['version'] ?? 0),
                'uploaded' => (int) ($transferRes['files_uploaded'] ?? 0),
                'skipped' => (int) ($transferRes['files_skipped'] ?? 0),
                'deleted' => (int) ($transferRes['files_deleted'] ?? 0),
                'live_verified' => !empty($transferRes['live_verified']),
            ]);
            $lastResult = $transferRes;
        }

        if ($processed === 0) {
            return ['ok' => true, 'status' => 'IDLE', 'processed' => 0, 'message' => 'No pending sync jobs.'];
        }

        return array_merge(
            ['ok' => !empty($lastResult['ok']), 'processed' => $processed],
            is_array($lastResult) ? $lastResult : []
        );
    } finally {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
    }
}

function nd_sync_trigger_sync_now(bool $forceFull = false): array
{
    $cfg = nd_sync_config(true);
    if (empty($cfg['enabled'])) {
        return [
            'ok' => false,
            'status' => 'DISABLED',
            'message' => 'Auto-sync is disabled. Configure ../ndnakum-secrets/sync.env with SYNC_ENABLED=true first.',
        ];
    }

    $counts = nd_sync_queue_counts();
    $state = nd_storage_read_json('sync_state.json');
    $needsJob = $forceFull
        || ($counts['pending'] === 0 && $counts['retrying'] === 0)
        || ((int) ($state['local_version'] ?? 0) > (int) ($state['published_version'] ?? 0));

    if ($needsJob) {
        nd_sync_enqueue_bca_event($forceFull ? 'FULL_SYNC' : 'UPDATE', 'manual');
    }

    return nd_sync_run_worker_once($forceFull, 3);
}

function nd_sync_test_connection(): array
{
    $cfg = nd_sync_config(true);
    return nd_sync_transfer_test_connection($cfg);
}

function nd_sync_get_history(int $limit = 50): array
{
    return nd_sync_get_history_entries($limit);
}

function nd_sync_preview_initial_migration(): array
{
    $cfg = nd_sync_config(true);
    $built = nd_bca_build_public_snapshot(nd_bca_next_version_number());
    $val = nd_sync_validate_snapshot($built['snapshot'], $built['referenced_files']);
    $preview = nd_sync_transfer_preview_remote($cfg, $built['snapshot'], $built['referenced_files']);
    $preview['validation_ok'] = !empty($val['ok']);
    $preview['validation_errors'] = $val['errors'];
    $preview['validation_warnings'] = $val['warnings'];
    return $preview;
}

function nd_sync_format_ist(?string $iso): string
{
    $raw = trim((string) $iso);
    if ($raw === '') {
        return '—';
    }
    try {
        $dt = new DateTimeImmutable($raw);
        return $dt->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M Y, h:i:s A') . ' IST';
    } catch (Throwable $e) {
        return substr($raw, 0, 19);
    }
}

/**
 * Convenience CRUD hook wrapper called after successful local BCA syllabus mutations.
 * Immediately refreshes local snapshot, queues sync event, and triggers background worker.
 */
function nd_sync_on_bca_change(string $operationType, string $recordId = '', string $label = ''): array
{
    try {
        $res = nd_sync_enqueue_bca_event($operationType, $recordId);
        if (!empty($res['enabled']) && !empty($res['queued'])) {
            $bg = nd_sync_trigger_background();
            $res['background'] = $bg;
        }
        $res['label'] = $label;
        $res['message'] = (string) ($res['status_message'] ?? 'Saved locally. Synchronization pending.');
        return $res;
    } catch (Throwable $e) {
        nd_sync_log('ERROR', 'crud_hook_error', 'Failed to enqueue BCA sync event: ' . $e->getMessage(), [
            'op' => $operationType,
            'record_id' => $recordId,
        ]);
        return [
            'ok' => false,
            'queued' => false,
            'enabled' => false,
            'message' => 'Saved locally. Synchronization pending.',
        ];
    }
}

function nd_sync_on_module_change(string $moduleName, string $operationType, string $recordId = '', string $label = ''): array
{
    try {
        $cfg = nd_sync_config();
        $cleanMod = preg_replace('/[^a-z0-9_\-]/i', '', strtolower($moduleName)) ?: 'home';
        $exp = nd_sync_export_release(null, [$cleanMod]);
        $ver = !empty($exp['ok']) ? (int) ($exp['version'] ?? 0) : null;
        if (empty($exp['ok'])) {
            nd_sync_log('ERROR', 'export_failed', "Module '{$cleanMod}' export validation failed.", [
                'op' => $operationType,
                'record_id' => $recordId,
                'error' => (string) ($exp['error'] ?? ''),
            ]);
        }

        $enq = nd_sync_enqueue_job($operationType, $recordId, $cleanMod, $ver);
        if (empty($enq['ok'])) {
            return [
                'ok' => false,
                'queued' => false,
                'enabled' => (bool) $cfg['enabled'],
                'message' => 'Saved locally. Sync queue error — retry from Dashboard.',
            ];
        }

        $bg = null;
        if (!empty($cfg['enabled'])) {
            $bg = nd_sync_trigger_background();
        }

        nd_sync_log('INFO', 'module_enqueued', "Module '{$cleanMod}' sync event queued.", [
            'op' => $operationType,
            'record_id' => $recordId,
            'label' => $label,
            'version' => (int) ($enq['job']['content_version'] ?? 0),
        ]);

        return [
            'ok' => true,
            'queued' => true,
            'enabled' => (bool) $cfg['enabled'],
            'module' => $cleanMod,
            'version' => (int) ($enq['job']['content_version'] ?? 0),
            'event_uuid' => (string) ($enq['job']['event_uuid'] ?? ''),
            'background' => $bg,
            'message' => !empty($cfg['enabled'])
                ? 'Saved locally. Publishing queued.'
                : 'Saved locally. Auto-sync is disabled.',
        ];
    } catch (Throwable $e) {
        nd_sync_log('ERROR', 'crud_hook_error', 'Module sync hook failed: ' . $e->getMessage(), [
            'module' => $moduleName,
            'op' => $operationType,
            'record_id' => $recordId,
        ]);
        return [
            'ok' => false,
            'queued' => false,
            'enabled' => false,
            'message' => 'Saved locally. Publishing queued.',
        ];
    }
}

function nd_sync_validate_all_files(): array
{
    $exp = nd_sync_export_release();
    if (empty($exp['ok'])) {
        return [
            'ok' => false,
            'errors' => is_array($exp['errors'] ?? null) ? $exp['errors'] : [(string) ($exp['error'] ?? 'Validation failed.')],
            'warnings' => is_array($exp['warnings'] ?? null) ? $exp['warnings'] : [],
            'message' => (string) ($exp['error'] ?? 'Validation failed.'),
        ];
    }
    return [
        'ok' => true,
        'version' => (int) ($exp['version'] ?? 0),
        'files_count' => count($exp['referenced_files'] ?? []),
        'warnings' => $exp['warnings'] ?? [],
        'message' => 'All ' . count($exp['referenced_files'] ?? []) . ' public asset(s) and 8 module snapshots validated cleanly (under 10 MB limit).',
    ];
}

function nd_sync_rollback_previous_release(?int $targetVersion = null): array
{
    return nd_sync_rollback_release($targetVersion);
}

function nd_sync_get_status_summary(): array
{
    $pubCfg = nd_sync_public_config();
    $state = nd_storage_read_json('sync_state.json');
    $counts = nd_sync_queue_counts();

    $localVer = max((int) ($state['local_version'] ?? 0), (int) ($counts['latest_version'] ?? 0));
    $pubVer = (int) ($state['published_version'] ?? 0);
    $lastStatus = (string) ($state['last_status'] ?? 'IDLE');
    $liveVerified = !empty($state['live_verified']);
    $webhookStatus = (string) ($state['webhook_status'] ?? ($pubCfg['webhook_configured'] ? 'READY' : 'UNCONFIGURED'));
    $wsStatus = $pubCfg['websocket_configured'] ? 'Configured' : 'Polling Only';
    $pidFile = nd_storage_path('sync_worker.pid');
    $workerStatus = @is_file($pidFile) ? 'Running (Daemon)' : 'Scheduled / On-Demand';

    $color = 'grey';
    $label = 'Disabled';
    $publishingStatus = 'Disabled';

    if (!$pubCfg['enabled']) {
        $color = 'grey';
        $label = 'Disabled';
        $publishingStatus = $pubCfg['credentials_configured'] ? 'Auto-sync disabled' : 'Not configured';
    } elseif ($counts['processing'] > 0) {
        $color = 'blue';
        $label = 'Processing';
        $publishingStatus = 'Uploading changed website content.';
    } elseif ($lastStatus === 'OFFLINE') {
        $color = 'grey';
        $label = 'Offline';
        $publishingStatus = 'Internet unavailable. Changes saved locally.';
    } elseif ($counts['failed'] > 0) {
        $color = 'red';
        $label = 'Failed';
        $publishingStatus = 'Synchronization failed. Automatic retry scheduled.';
    } elseif ($counts['retrying'] > 0) {
        $color = 'red';
        $label = 'Retrying';
        $publishingStatus = 'Synchronization failed. Automatic retry scheduled.';
    } elseif ($lastStatus === 'NOTIFY_PENDING' || !empty($state['pending_webhook'])) {
        $color = 'orange';
        $label = 'Notify Pending';
        $publishingStatus = 'Published. Real-time notification pending.';
    } elseif ($counts['pending'] > 0 || $localVer > $pubVer) {
        $color = 'orange';
        $label = 'Pending';
        $publishingStatus = 'Saved locally. Publishing queued.';
    } elseif ($pubVer > 0 && !$liveVerified) {
        $color = 'orange';
        $label = 'Published (Unverified)';
        $publishingStatus = (string) ($state['live_verify_note'] ?: 'Production browser verification pending.');
    } elseif ($pubVer > 0 && $liveVerified) {
        $color = 'green';
        $label = 'Published';
        $publishingStatus = 'Website published successfully.';
    } else {
        $color = 'orange';
        $label = 'Ready';
        $publishingStatus = 'Ready for initial synchronization.';
    }

    $networkStatus = !$pubCfg['enabled']
        ? 'Disabled'
        : ($lastStatus === 'OFFLINE' ? 'Offline' : ($pubCfg['credentials_configured'] ? 'Configured (' . strtoupper($pubCfg['mode']) . ')' : 'Credentials Missing'));

    return [
        'enabled' => $pubCfg['enabled'],
        'config_status' => $pubCfg['credentials_configured'] ? 'Configured' : 'Not configured',
        'mode' => $pubCfg['mode'],
        'credentials_configured' => $pubCfg['credentials_configured'],
        'secrets_file_exists' => $pubCfg['secrets_file_exists'],
        'secrets_location' => $pubCfg['secrets_location'],
        'production_domain' => $pubCfg['public_url'],
        'public_url' => $pubCfg['public_url'],
        'public_bca_url' => $pubCfg['public_bca_url'],
        'remote_root' => $pubCfg['remote_root'],
        'host' => $pubCfg['host'],
        'port' => $pubCfg['port'],
        'local_store_status' => @is_dir(ND_STORAGE_DIR) ? 'Healthy (Atomic JSON)' : 'Unavailable',
        'worker_status' => $workerStatus,
        'webhook_status' => $webhookStatus,
        'webhook_configured' => $pubCfg['webhook_configured'],
        'websocket_status' => $wsStatus,
        'websocket_configured' => $pubCfg['websocket_configured'],
        'color' => $color,
        'label' => $label,
        'publishing_status' => $publishingStatus,
        'network_status' => $networkStatus,
        'last_success_at' => $state['last_success_at'] ?? null,
        'last_success_ist' => nd_sync_format_ist($state['last_success_at'] ?? null),
        'last_browser_verify_ist' => $liveVerified ? nd_sync_format_ist($state['last_success_at'] ?? null) : 'Pending',
        'last_attempt_at' => $state['last_attempt_at'] ?? null,
        'last_attempt_ist' => nd_sync_format_ist($state['last_attempt_at'] ?? null),
        'local_version' => $localVer,
        'published_version' => $pubVer,
        'pending_changes' => $counts['pending'],
        'retrying_changes' => $counts['retrying'],
        'processing_changes' => $counts['processing'],
        'failed_changes' => $counts['failed'],
        'retry_available' => ($counts['failed'] > 0 || $counts['retrying'] > 0),
        'last_error' => nd_sync_redact_secrets((string) ($state['last_error'] ?? '')),
        'last_uploaded_doc' => (string) ($state['last_uploaded_doc'] ?? ''),
        'live_verified' => $liveVerified,
        'live_verify_note' => (string) ($state['live_verify_note'] ?? ''),
        'next_retry_at' => $counts['next_retry_at'],
        'next_retry_ist' => nd_sync_format_ist($counts['next_retry_at']),
    ];
}
